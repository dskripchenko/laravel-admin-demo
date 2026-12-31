<?php

namespace App\Processes\Effects;

use Dskripchenko\ProcessEngine\Attributes\Idempotent;
use Dskripchenko\ProcessEngine\Effect\Effect;
use Dskripchenko\ProcessEngine\Effect\EffectFailed;

/**
 * Holds the items of an order at the warehouse. Holding them twice is
 * harmless, so the engine may repeat the call.
 */
#[Idempotent]
final class ReserveStock
{
    /** @param array<string, mixed> $context */
    public function __invoke(array $context, Effect $fx): string
    {
        if (($context['backordered'] ?? false) === true) {
            throw new EffectFailed('out_of_stock');
        }

        return 'hold-'.substr($fx->key, 0, 8);
    }
}
