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
    private const array SERVICES = [
        'coap-eap' => [CoapEap::class, 'CoAP-EAP'],
        'dots' => [Dots::class, 'DOTS'],
        'edhoc' => [Edhoc::class, 'EDHOC'],
        'rd' => [Rd::class, 'CoRE simple registration'],
    ];

    public static function notice(string $id): ?string
    {
        if (!isset(self::SERVICES[$id])) {
            return null;
        }
        [$service, $name] = self::SERVICES[$id];

        // Older Core releases can reserve a suffix without describing the protocol.
        return class_exists($service) ? $service::NOTICE : $name . ' cannot use an HTTP proxy.';
    }
}
