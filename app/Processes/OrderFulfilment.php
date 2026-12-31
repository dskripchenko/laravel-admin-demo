<?php

namespace App\Processes;

use App\Processes\Effects\CapturePayment;
use App\Processes\Effects\ReserveStock;
use Dskripchenko\ProcessEngine\Attributes\ProcessName;
use Dskripchenko\ProcessEngine\Builder\Builder;
use Dskripchenko\ProcessEngine\Process;

/**
 * The path of a shop order from the warehouse to the door. It is the process
 * the Processes sections of the panel show: a diagram with the position of each
 * instance, the things an instance waits for, and the incidents an operator has
 * to settle.
 *
 * The context carries the order number, the customer and two switches the
 * seeder uses to make the stand interesting: `backordered` fails the stock
 * reservation (an incident) and `card` set to "declined" fails the payment.
 */
#[ProcessName('order-fulfilment')]
final class OrderFulfilment extends Process
{
    public const VERSION = 1;

    public function define(Builder $p): void
    {
        $p->state('reserving', fn (Builder $s) => $s
            ->meta(label: 'Reserving the stock', description: 'The warehouse holds the items of the order.')
            ->invoke(ReserveStock::class, onDone: 'paying'));

        $p->state('paying', fn (Builder $s) => $s
            ->meta(label: 'Taking the payment', description: 'The card is charged once; a refused card ends the order.')
            ->invoke(CapturePayment::class, into: 'paymentId', onDone: 'packing', onError: 'payment_failed'));

        $p->state('packing', fn (Builder $s) => $s
            ->meta(label: 'Packing', description: 'Waits for the warehouse to pack the parcel.')
            ->on('packed', to: 'shipping', label: 'Parcel packed')
            ->on('cancelled', to: 'cancelled', label: 'Cancel the order'));

        $p->state('shipping', fn (Builder $s) => $s
            ->meta(label: 'On the way', description: 'Waits for the courier; a parcel not delivered in three days counts as lost.')
            ->on('delivered', to: 'delivered', label: 'Delivered')
            ->after('3 days', to: 'lost'));

        $p->final('delivered');
        $p->final('cancelled');
        $p->final('payment_failed');
        $p->final('lost');
    }
}
