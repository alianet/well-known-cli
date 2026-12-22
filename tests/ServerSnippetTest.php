<?php

declare(strict_types=1);

namespace Alianet\WellKnownCli\Tests;

use Alianet\WellKnown\Document\Configuration;
use Alianet\WellKnown\Document\InvalidDocument;
use Alianet\WellKnown\Document\ValidationProfile;
use Alianet\WellKnown\Http\ServicePath;
use Alianet\WellKnown\StaticPublishing\PublicationPlan;
use Alianet\WellKnownCli\ServerCommand;
use Alianet\WellKnownCli\ServerSnippet;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Tester\CommandTester;

final class ServerSnippetTest extends TestCase
{
    public function testRendersExactStaticLocationsWithCoreMediaType(): void
    {
        $plan = PublicationPlan::fromConfiguration(Configuration::fromArray([
            'endpoints' => ['gpc.json' => ['enabled' => true, 'gpc' => true, 'lastUpdate' => '2026-01-01']],
        ]), 'https://example.com');

        $snippet = new ServerSnippet();
        $apache = $snippet->render('apache', $plan);
        self::assertStringContainsString('<LocationMatch "^/\.well\-known/gpc\.json$">', $apache);
        self::assertStringContainsString('ForceType "application/json"', $apache);
        self::assertStringContainsString('SetHandler default-handler', $apache);
        self::assertStringContainsString('RewriteCond %{REQUEST_METHOD} !^(GET|HEAD)$', $apache);
        self::assertStringNotContainsString('[R=302', $apache);

        $nginx = $snippet->render('nginx', $plan);
        self::assertStringContainsString('location = /.well-known/gpc.json {', $nginx);
        self::assertStringContainsString('default_type "application/json";', $nginx);
        self::assertStringContainsString('try_files $uri =404;', $nginx);
        self::assertStringNotContainsString('return 302', $nginx);
    }

    public function testPreviewSnippetPreservesTheExactIpv6CatalogAnchor(): void
    {
        $origin = 'http://[2001:db8::1]:8080';
        $anchor = 'HTTP://[2001:0DB8:0:0:0:0:0:1]:8080/.well-known/api-catalog';
        $configuration = self::catalog($anchor);
        $plan = PublicationPlan::fromConfiguration($configuration, $origin, profile: ValidationProfile::Development);

        foreach (['apache', 'nginx'] as $server) {
            $snippet = (new ServerSnippet())->render($server, $plan);
            self::assertStringContainsString('<' . $anchor . '>; rel=\\"api-catalog\\"', $snippet);
        }

        $this->expectException(InvalidDocument::class);
        PublicationPlan::fromConfiguration($configuration, $origin);
    }

    /** @return iterable<string, array{string}> */
    public static function unsafeCatalogAnchors(): iterable
    {
        yield 'control characters' => ["https://example.com\r\nLink: injected/.well-known/api-catalog"];
        yield 'quotes and directives' => ['https://example.com"; return 200; #/.well-known/api-catalog'];
        yield 'Nginx variable' => ['https://$host/.well-known/api-catalog'];
        yield 'Apache variable' => ['https://${SERVER_NAME}/.well-known/api-catalog'];
        yield 'encoded separator' => ['https://example.com/.well-known%2fapi-catalog'];
        yield 'path traversal' => ['https://example.com/.well-known/../.well-known/api-catalog'];
        yield 'different origin' => ['https://other.example.com/.well-known/api-catalog'];
    }

    #[DataProvider('unsafeCatalogAnchors')]
    public function testRejectsUnsafeCatalogAnchors(string $anchor): void
    {
        $this->expectException(InvalidArgumentException::class);
        PublicationPlan::fromConfiguration(
            self::catalog($anchor),
            'https://example.com',
            profile: ValidationProfile::Development,
        );
    }

    public function testServiceTargetsAreFixedAndScoped(): void
    {
        $config = sys_get_temp_dir() . '/server-' . bin2hex(random_bytes(6)) . '.json';
        $services = $config . '.json';
        try {
            file_put_contents($config, '{}');
            file_put_contents($services, '{"est":"https://backend:8080"}');
            foreach (['nginx', 'apache'] as $server) {
                $tester = new CommandTester(new ServerCommand());
                self::assertSame(0, $tester->execute([
                    'server' => $server,
                    '--config' => $config,
                    '--services' => $services,
                    '--origin' => 'https://example.com',
                ]));
                $snippet = $tester->getDisplay();
                self::assertStringContainsString('https://backend:8080', $snippet);
                self::assertStringContainsString('/est/cacerts$', $snippet);
                self::assertStringNotContainsString('$http_host', $snippet);
                self::assertStringContainsString('acme-challenge|pki-validation', $snippet);
                self::assertStringNotContainsString('mercure', $snippet);
            }
        } finally {
            unlink($config);
            unlink($services);
        }
    }

    public function testHttpServiceNamespacesCanBeDelegated(): void
    {
        $plan = PublicationPlan::fromConfiguration(Configuration::fromArray([]), 'https://example.com');
        self::assertCount(23, ServicePath::SUFFIXES);
        $services = array_fill_keys(array_diff(ServicePath::SUFFIXES, ['coap-eap', 'dots', 'edhoc', 'rd']), 'https://backend.example');
        $services['appspecific'] = ['com.example' => 'https://backend.example'];
        $snippet = new ServerSnippet(services: $services);
        foreach (['nginx', 'apache'] as $server) {
            $output = $snippet->render($server, $plan);
            self::assertStringContainsString(implode('|', array_diff(ServicePath::SUFFIXES, ['appspecific', 'ashrae', 'brski', 'cmp', 'coap', 'coap-eap', 'cyclic-trigger', 'dots', 'edhoc', 'est', 'genid', 'hoba', 'idp-proxy', 'looking-glass', 'masque', 'mercure', 'ni', 'ohttp-gateway', 'rd', 'stun-key', 'thread'])), $output);
            self::assertStringNotContainsString('coap-eap', $output);
            self::assertStringNotContainsString('/dots', $output);
            self::assertStringNotContainsString('/edhoc', $output);
            self::assertStringNotContainsString('/rd', $output);
            self::assertStringContainsString($server === 'apache' ? 'Require ssl-verify-client' : '$ssl_client_verify != SUCCESS', $output);
            self::assertSame(56, substr_count($output, 'https://backend.example'));
        }
    }

    public function testRejectsUntrustedProxyDirectives(): void
    {
        $plan = PublicationPlan::fromConfiguration(Configuration::fromArray([]), 'https://example.com');
        foreach ([
            ['unknown' => 'http://backend'],
            ['est' => 'http://$host'],
            ['est' => 'http://backend/$1'],
            ['est' => "http://backend\nreturn 200"],
            ['est' => 'https://EXAMPLE.COM:443'],
            ['est' => 'https://user:pass@example.com'],
        ] as $services) {
            try {
                (new ServerSnippet(services: $services))->render('apache', $plan);
                self::fail('Accepted unsafe proxy configuration.');
            } catch (InvalidArgumentException $exception) {
                self::assertStringNotContainsString('pass@', $exception->getMessage());
            }
        }
    }

    public function testEmptyPlanEmitsOnlyComment(): void
    {
        $plan = PublicationPlan::fromConfiguration(Configuration::fromArray([]), 'https://example.com');
        self::assertSame("# No static endpoints are enabled.\n", (new ServerSnippet())->render('apache', $plan));
    }

    public function testRejectsRedirectWithoutPublishedTarget(): void
    {
        $plan = PublicationPlan::fromConfiguration(Configuration::fromArray([]), 'https://example.com');
        $this->expectException(InvalidArgumentException::class);
        (new ServerSnippet())->render('nginx', $plan, true);
    }

    public function testInvalidOriginProducesNoSnippet(): void
    {
        $config = tempnam(sys_get_temp_dir(), 'well-known-');
        self::assertIsString($config);
        $json = $config . '.json';
        try {
            self::assertTrue(rename($config, $json));
            file_put_contents($json, '{}');
            $tester = new CommandTester(new ServerCommand());
            self::assertSame(2, $tester->execute([
                'server' => 'nginx',
                '--config' => $json,
                '--origin' => "https://example.com\r\nreturn 200",
            ], ['capture_stderr_separately' => true]));
            self::assertSame('', $tester->getDisplay());
            self::assertStringContainsString('Expected an HTTP or HTTPS origin', $tester->getErrorOutput());
        } finally {
            unlink($json);
        }
    }

    private static function catalog(string $anchor): Configuration
    {
        return Configuration::fromArray(['endpoints' => ['api-catalog' => [
            'enabled' => true,
            'anchor' => $anchor,
            'urls' => ['https://example.com/api'],
        ]]]);
    }
}
