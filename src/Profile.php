<?php

declare(strict_types=1);

namespace Alianet\WellKnownCli;

use Alianet\WellKnown\Document\Standard;

enum Profile: string
{
    case Website = 'website';
    case Security = 'security';
    case Mobile = 'mobile';
    case Mail = 'mail';
    case Api = 'api';
    case Ai = 'ai';
    case Federation = 'federation';
    case Ecommerce = 'ecommerce';
    case OpenSource = 'open-source';

    private const array ENDPOINT_IDS = [
        self::Website->value => ['security.txt', 'gpc.json'],
        self::Security->value => ['security.txt'],
        self::Mobile->value => ['apple-app-site-association', 'assetlinks.json'],
        self::Mail->value => ['mta-sts.txt'],
        self::Api->value => [
            'api-catalog',
            'oauth-authorization-server',
            'oauth-protected-resource',
            'openid-configuration',
        ],
        self::Ai->value => ['agent-card.json'],
        self::Federation->value => ['atproto-did', 'nodeinfo'],
        self::Ecommerce->value => [
            'apple-developer-merchantid-domain-association',
            'apple-developer-merchantid-domain-association.txt',
        ],
        self::OpenSource->value => ['funding-manifest-urls', 'security.txt'],
    ];

    /** @return list<Standard> */
    public function definitions(): array
    {
        $ids = self::ENDPOINT_IDS[$this->value];

        return array_values(array_filter(
            Standard::cases(),
            static fn(Standard $definition): bool => \in_array($definition->id(), $ids, true),
        ));
    }
}
