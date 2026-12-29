<?php

declare(strict_types=1);

namespace Alianet\WellKnownCli;

use Alianet\WellKnown\Document\Standard;
use Alianet\WellKnown\Http\Route;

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

    case Identity = 'identity';
    case Matrix = 'matrix';
    case Publishing = 'publishing';
    case Redirects = 'redirects';

    private const array ENDPOINT_IDS = [
        self::Identity->value => ['did-configuration.json', 'did.json', 'jwks.json', 'jwt-vc-issuer', 'microsoft-identity-association.json', 'nostr.json', 'openid-federation', 'private-token-issuer-directory', 'webauthn'],
        self::Matrix->value => ['matrix/client', 'matrix/server'],
        self::Publishing->value => ['tdmrep.json', 'trust.txt', 'probing.txt', 'repute-template', 'csvm', 'ic-domains', 'terraform.json', 'traffic-advice', 'open-resource-discovery'],
        self::Website->value => ['security.txt', 'gpc.json', 'dnt-policy.txt'],
        self::Security->value => ['security.txt', 'http-opportunistic', 'mud', 'privacy-sandbox-attestations.json', 'related-website-set.json', 'tpcd/grace-period.json', 'tor-relay/rsa-fingerprint.txt', 'tor-relay/ed25519-master-pubkey.txt'],
        self::Mobile->value => ['apple-app-site-association', 'assetlinks.json'],
        self::Mail->value => ['mta-sts.txt'],
        self::Api->value => [
            'api-catalog',
            'gnap-as-rs',
            'oauth-authorization-server',
            'oauth-protected-resource',
            'openid-configuration',
            'ssf-configuration',
            'nfv-oauth-server-configuration',
            'uma2-configuration',
        ],
        self::Ai->value => ['agent-card.json'],
        self::Federation->value => ['atproto-did', 'nodeinfo'],
        self::Ecommerce->value => [
            'apple-developer-merchantid-domain-association',
            'apple-developer-merchantid-domain-association.txt',
        ],
        self::OpenSource->value => ['funding-manifest-urls', 'security.txt'],
    ];

    /** @return list<Standard|Route> */
    public function definitions(): array
    {
        if ($this === self::Redirects) {
            return array_values(array_filter(Route::cases(), static fn(Route $route): bool => $route->isRedirect()));
        }

        $ids = self::ENDPOINT_IDS[$this->value];

        return array_values(array_filter(
            Standard::cases(),
            static fn(Standard $definition): bool => \in_array($definition->id(), $ids, true),
        ));
    }
}
