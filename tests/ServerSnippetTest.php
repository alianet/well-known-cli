<?php

declare(strict_types=1);

namespace Alianet\WellKnownCli\Tests;

use Alianet\WellKnown\Document\Configuration;
use Alianet\WellKnown\Document\InvalidDocument;
use Alianet\WellKnown\Document\ValidationProfile;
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
