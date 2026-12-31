<?php

namespace App\Processes\Effects;

use Dskripchenko\ProcessEngine\Attributes\AtMostOnce;
use Dskripchenko\ProcessEngine\Effect\Effect;
use Dskripchenko\ProcessEngine\Effect\EffectFailed;

/**
 * Charges the card. A charge must never repeat blindly, so the call is
 * at-most-once: a worker that dies halfway leaves an effect of unknown outcome
 * for an operator instead of a second charge.
 */
#[AtMostOnce]
final class CapturePayment
{
    /** @param array<string, mixed> $context */
    public function __invoke(array $context, Effect $fx): string
    {
        if (($context['card'] ?? 'ok') === 'declined') {
            throw new EffectFailed('card_declined');
        }

        return 'pay-'.substr($fx->key, 0, 8);
    }
}
