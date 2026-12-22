<?php

declare(strict_types=1);

namespace Alianet\WellKnownCli\Tests;

use Alianet\WellKnown\Document\Configuration;
use Alianet\WellKnown\StaticPublishing\PublicationPlan;
use Alianet\WellKnownCli\Inspection\CurlTransport;
use Alianet\WellKnownCli\Inspection\Inspector;
use Alianet\WellKnownCli\Inspection\Response;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use ReflectionClass;

final class InspectorTest extends TestCase
{
    /** @param list<string> $addresses */
    #[DataProvider('blockedAddresses')]
    public function testDnsFailsClosed(array $addresses, string $result): void
    {
        $inspector = new Inspector(
            static fn(): array => $addresses,
            static fn(): never => self::fail('Unsafe DNS result was passed to the HTTP transport.'),
        );

        self::assertSame($result, $inspector->inspect(self::plan(), [])[0]['result']);
    }

    /** @return iterable<string, array{list<string>, string}> */
    public static function blockedAddresses(): iterable
    {
        yield 'empty DNS' => [[], 'dns_failure'];
        yield 'mixed records' => [['93.184.216.34', '127.0.0.1'], 'unsafe_address'];
        yield 'metadata' => [['169.254.169.254'], 'unsafe_address'];
        yield 'platform address' => [['168.63.129.16'], 'unsafe_address'];
        yield 'shared address' => [['100.100.100.200'], 'unsafe_address'];
        yield 'multicast' => [['224.0.0.1'], 'unsafe_address'];
        yield 'mapped IPv4' => [['::ffff:127.0.0.1'], 'unsafe_address'];
        yield 'link local' => [['fe80::1'], 'unsafe_address'];
        yield '6to4' => [['2002:7f00:1::1'], 'unsafe_address'];
    }

    public function testRedirectRevalidatesDnsAndPinsTheFirstRequest(): void
    {
        $lookups = 0;
        $fetches = 0;
        $inspector = new Inspector(
            static function (string $host, int $milliseconds) use (&$lookups): array {
                self::assertSame('example.com', $host);
                self::assertGreaterThan(0, $milliseconds);
                self::assertLessThanOrEqual(2000, $milliseconds);

                return ++$lookups === 1 ? ['93.184.216.34'] : ['10.0.0.1'];
            },
            static function (string $url, string $host, string $ip, int $milliseconds) use (&$fetches): Response {
                ++$fetches;
                self::assertSame('https://example.com/.well-known/gpc.json', $url);
                self::assertSame('example.com', $host);
                self::assertSame('93.184.216.34', $ip);
                self::assertLessThanOrEqual(10000, $milliseconds);

                return new Response(302, ['location' => ['https://example.com/next']], '');
            },
        );

        self::assertSame('unsafe_address', $inspector->inspect(self::plan(), [])[0]['result']);
        self::assertSame(2, $lookups);
        self::assertSame(1, $fetches);
    }

    /** @param list<string> $location */
    #[DataProvider('redirects')]
    public function testRedirectPolicy(array $location, string $expected, int $requests): void
    {
        $calls = 0;
        $inspector = new Inspector(
            static fn(): array => ['93.184.216.34'],
            static function () use ($location, &$calls): Response {
                ++$calls;

                return new Response(302, ['location' => $location], '');
            },
        );

        self::assertSame($expected, $inspector->inspect(self::plan(), [])[0]['result']);
        self::assertSame($requests, $calls);
    }

    /** @return iterable<string, array{list<string>, string, int}> */
    public static function redirects(): iterable
    {
        yield 'other host' => [['https://other.example/next'], 'unsafe_redirect', 1];
        yield 'downgrade' => [['http://example.com/next'], 'unsafe_redirect', 1];
        yield 'scheme relative' => [['//example.com/next'], 'unsafe_redirect', 1];
        yield 'backslash' => [['/\\example.com/next'], 'unsafe_redirect', 1];
        yield 'encoded separator' => [['/%2fexample.com/next'], 'unsafe_redirect', 1];
        yield 'duplicate header' => [['/next', '/otherwise'], 'unsafe_redirect', 1];
        yield 'loop' => [['/next'], 'redirect_limit', 4];
    }

    public function testSafeRedirectUsesSameOrigin(): void
    {
        $plan = self::plan();
        $published = $plan->files['.well-known/gpc.json'];
        $urls = [];
        $inspector = new Inspector(
            static fn(): array => ['93.184.216.34'],
            static function (string $url) use (&$urls, $published): Response {
                $urls[] = $url;

                return \count($urls) === 1
                    ? new Response(308, ['location' => ['/canonical']], '')
                    : new Response(200, ['cache-control' => ['no-store'], 'content-type' => [$published->mediaType]], $published->body);
            },
        );

        self::assertSame('ok', $inspector->inspect($plan, [])[0]['result']);
        self::assertSame(['https://example.com/.well-known/gpc.json', 'https://example.com/canonical'], $urls);
    }

    public function testResponseLimitAndPublicationComparison(): void
    {
        $plan = self::plan();
        $published = $plan->files['.well-known/gpc.json'];
        $cases = [
            'ok' => new Response(200, ['cache-control' => ['no-store'], 'content-type' => [$published->mediaType]], $published->body),
            'mime_mismatch' => new Response(200, [], $published->body),
            'content_mismatch' => new Response(200, ['cache-control' => ['no-store'], 'content-type' => [$published->mediaType]], 'different'),
            'response_limit' => new Response(200, [], str_repeat('x', CurlTransport::MAX_BODY + 1)),
        ];

        foreach ($cases as $result => $response) {
            $inspector = new Inspector(
                static fn(): array => ['93.184.216.34'],
                static fn(): Response => $response,
            );
            self::assertSame($result, $inspector->inspect($plan, [])[0]['result']);
        }
    }

    #[DataProvider('mediaTypes')]
    public function testMediaTypeComparison(string $contentType, string $result): void
    {
        $plan = PublicationPlan::fromConfiguration(
            Configuration::fromArray(['endpoints' => [
                'security.txt' => [
                    'enabled' => true,
                    'contact' => ['mailto:security@example.com'],
                    'expires' => '2099-01-01T00:00:00Z',
                ],
            ]]),
            'https://example.com',
        );
        $published = $plan->files['.well-known/security.txt'];
        $inspector = new Inspector(
            static fn(): array => ['93.184.216.34'],
            static fn(): Response => new Response(200, ['cache-control' => ['no-store'], 'content-type' => [$contentType]], $published->body),
        );

        self::assertSame($result, $inspector->inspect($plan, [])[0]['result']);
    }

    /** @return iterable<string, array{string, string}> */
    public static function mediaTypes(): iterable
    {
        yield 'trailing semicolon' => ['text/plain; charset=utf-8;', 'ok'];
        yield 'empty parameter slots' => ["text/plain; ;charset=utf-8; \t;", 'ok'];
        yield 'compact' => ['text/plain;charset=utf-8', 'ok'];
        yield 'case and whitespace' => ['Text/Plain ; CHARSET = UTF-8', 'ok'];
        yield 'quoted charset' => ['text/plain; charset="utf-8"', 'ok'];
        yield 'wrong charset' => ['text/plain; charset=iso-8859-1', 'mime_mismatch'];
        yield 'missing charset' => ['text/plain', 'mime_mismatch'];
        yield 'wrong type' => ['application/json; charset=utf-8', 'mime_mismatch'];
        yield 'duplicate charset' => ['text/plain;charset=utf-8;charset=utf-8', 'mime_mismatch'];
        yield 'malformed parameter' => ['text/plain;charset', 'mime_mismatch'];
    }

    public function testBatchesKeepOrderAndRecheckDnsAcrossBoundary(): void
    {
        $base = self::plan();
        $paths = array_map(static fn(int $id): string => '.well-known/test-' . $id, range(1, 65));
        $document = $base->files['.well-known/gpc.json'];
        // The current catalog is smaller than one batch. Build a future-sized immutable plan.
        $reflection = new ReflectionClass(PublicationPlan::class);
        $plan = $reflection->newInstanceWithoutConstructor();
        $constructor = $reflection->getConstructor();
        self::assertNotNull($constructor);
        $constructor->invoke(
            $plan,
            $base->origin,
            array_fill_keys($paths, $document),
            array_fill_keys($paths, $base->responsePolicies['.well-known/gpc.json']),
        );
        $calls = 0;
        $inspector = new Inspector(
            static function () use (&$calls): array {
                return ++$calls === 33 ? ['127.0.0.1'] : ['93.184.216.34'];
            },
            static fn(): Response => new Response(200, [
                'content-type' => [$document->mediaType], 'cache-control' => ['no-store'],
            ], $document->body),
        );
        $rows = $inspector->inspect($plan, []);
        self::assertSame(65, $calls);
        self::assertSame('unsafe_address', $rows[32]['result']);
        self::assertSame('ok', $rows[64]['result']);
        self::assertSame('/.well-known/test-65', $rows[64]['path']);
    }

    public function testChecksCoreHeadersIncludingDuplicates(): void
    {
        $plan = PublicationPlan::fromConfiguration(Configuration::fromArray(['endpoints' => [
            'api-catalog' => [
                'enabled' => true,
                'anchor' => 'https://example.com/.well-known/api-catalog',
                'urls' => ['https://example.com/api'],
            ],
            'matrix/client' => ['enabled' => true, 'homeserver' => 'https://matrix.example.com'],
        ]]), 'https://example.com');
        foreach ([
            ['api-catalog', 'link', [], 'link_mismatch'],
            ['api-catalog', 'cache-control', ['no-store', 'no-store'], 'cache_control_mismatch'],
            ['api-catalog', 'access-control-allow-origin', ['*'], 'cors_mismatch'],
            ['matrix/client', 'access-control-allow-methods', ['GET'], 'cors_mismatch'],
            ['matrix/client', 'access-control-allow-origin', [], 'cors_mismatch'],
            ['matrix/client', 'cache-control', ['public, max-age=300'], 'ok'],
        ] as [$id, $name, $values, $result]) {
            $inspector = new Inspector(
                static fn(): array => ['93.184.216.34'],
                static function (string $url) use ($plan, $id, $name, $values): Response {
                    $path = substr($url, \strlen($plan->origin) + 1);
                    $document = $plan->files[$path];
                    $headers = ['content-type' => [$document->mediaType]];
                    foreach ($plan->responsePolicies[$path]->successHeaders() as $key => $value) {
                        $headers[strtolower($key)] = [$value];
                    }

                    if ($path === '.well-known/' . $id) {
                        $headers[$name] = $values;
                    }

                    return new Response(200, $headers, $document->body);
                },
            );
            $results = array_column($inspector->inspect($plan, []), 'result', 'path');
            self::assertSame($result, $results['/.well-known/' . $id]);
        }
    }

    private static function plan(): PublicationPlan
    {
        return PublicationPlan::fromConfiguration(
            Configuration::fromArray(['endpoints' => [
                'gpc.json' => ['enabled' => true, 'gpc' => true, 'lastUpdate' => '2026-01-01'],
            ]]),
            'https://example.com',
        );
    }
}
