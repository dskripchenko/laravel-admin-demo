<?php

namespace Database\Seeders;

use App\Models\Shop\Order;
use App\Processes\OrderFulfilment;
use Dskripchenko\LaravelProcessEngine\Facades\Processes;
use Illuminate\Database\Seeder;

/**
 * Order-fulfilment processes for the latest orders of the shop, left in
 * different places on purpose: some wait for the warehouse, some are on the
 * way, some are done, one was refused by the bank, one was cancelled and two
 * stand on an incident that an operator has to settle.
 */
class ProcessSeeder extends Seeder
{
    /** What happens to each order, in the order of the list: the events to send and the context switches. */
    private const SCENARIOS = [
        ['events' => []],
        ['events' => []],
        ['events' => []],
        ['events' => []],
        ['events' => ['packed']],
        ['events' => ['packed']],
        ['events' => ['packed', 'delivered']],
        ['events' => ['packed', 'delivered']],
        ['events' => ['packed', 'delivered']],
        ['events' => [], 'card' => 'declined'],
        ['events' => ['cancelled']],
        ['events' => [], 'backordered' => true],
        ['events' => [], 'backordered' => true],
    ];

    public function run(): void
    {
        $orders = Order::query()->with('customer')->orderByDesc('placed_at')->orderByDesc('id')
            ->limit(count(self::SCENARIOS))->get();

        // The stand drives the engine in place: a worker would take the same steps a moment later,
        // but the seeded instances should already stand where the scenario leaves them.
        $queue = config('queue.default');
        config(['queue.default' => 'sync']);

        try {
            foreach ($orders->values() as $i => $order) {
                $scenario = self::SCENARIOS[$i];
                $instance = Processes::start(OrderFulfilment::class, [
                    'order' => $order->number,
                    'customer' => $order->customer_name,
                    'total' => (string) $order->total,
                    'card' => $scenario['card'] ?? 'ok',
                    'backordered' => $scenario['backordered'] ?? false,
                ], key: 'order-'.$order->number);

                foreach ($scenario['events'] as $event) {
                    Processes::send($instance->id(), $event, key: $event.'-'.$order->number);
                }
            }
        } finally {
            config(['queue.default' => $queue]);
        }
    }
}
