<?php

declare(strict_types=1);

use Alianet\WellKnown\Wire\ParseContext;

// Only supply signatures to PHPStan when the installed Core predates Wire.
return class_exists(ParseContext::class) ? [] : [
    'parameters' => ['scanFiles' => [__DIR__ . '/wire.stub']],
];
