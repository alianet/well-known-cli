<?php

declare(strict_types=1);

namespace Alianet\WellKnownCli;

use Alianet\WellKnown\Http\CoapEap;
use Alianet\WellKnown\Http\Dots;
use Alianet\WellKnown\Http\Edhoc;
use Alianet\WellKnown\Http\Rd;

/** @internal */
final class CoapOnly
{
    private const array NOTICES = [
        'coap-eap' => CoapEap::NOTICE,
        'dots' => Dots::NOTICE,
        'edhoc' => Edhoc::NOTICE,
        'rd' => Rd::NOTICE,
    ];

    public static function notice(string $id): ?string
    {
        return self::NOTICES[$id] ?? null;
    }
}
