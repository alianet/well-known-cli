<?php

declare(strict_types=1);

namespace Alianet\WellKnownCli\Tests;

use Alianet\WellKnown\Capability\ResourceCatalog;
use Composer\InstalledVersions;
use PHPUnit\Framework\TestCase;

final class StandardGuidesTest extends TestCase
{
    public function testDocumentationMatchesInstalledCore(): void
    {
        $core = InstalledVersions::getInstallPath('alianet/well-known');
        self::assertIsString($core);
        $root = \dirname(__DIR__);
        $index = 'docs/standards/README.md';
        $expectedIndex = self::markdown("$core/$index");
        if (ResourceCatalog::get('jwt-vc-issuer') === null) {
            // Core 0.2.0 predates the issuer guide.
            $anchor = '- [`jwks.json`](jwks.json.md)';
            $expectedIndex = str_replace($anchor, $anchor . "\n- [`jwt-vc-issuer`](jwt-vc-issuer.md)", $expectedIndex);
        }
        if (ResourceCatalog::get('uma2-configuration') === null) {
            $anchor = '- [`openid-configuration`](openid-configuration.md)';
            $expectedIndex = str_replace($anchor, $anchor . "\n- [`uma2-configuration`](uma2-configuration.md)", $expectedIndex);
        }
        if (ResourceCatalog::get('ssf-configuration') === null) {
            $anchor = '- [`openid-configuration`](openid-configuration.md)';
            $expectedIndex = str_replace($anchor, $anchor . "\n- [`ssf-configuration`](ssf-configuration.md)", $expectedIndex);
        }
        if (ResourceCatalog::get('did-configuration.json') === null) {
            $anchor = '- [`did.json`](did.json.md)';
            $expectedIndex = str_replace($anchor, "- [`did-configuration.json`](did-configuration.json.md)\n" . $anchor, $expectedIndex);
        }
        if (ResourceCatalog::get('openid-federation') === null) {
            $anchor = '- [`openid-configuration`](openid-configuration.md)';
            $expectedIndex = str_replace($anchor, $anchor . "\n- [`openid-federation`](openid-federation.md)", $expectedIndex);
        }
        if (ResourceCatalog::get('private-token-issuer-directory') === null) {
            $anchor = '- [`openid-federation`](openid-federation.md)';
            $expectedIndex = str_replace($anchor, $anchor . "\n- [`private-token-issuer-directory`](private-token-issuer-directory.md)", $expectedIndex);
        }
        if (ResourceCatalog::get('nfv-oauth-server-configuration') === null) {
            $anchor = '- [`jwt-vc-issuer`](jwt-vc-issuer.md)';
            $expectedIndex = str_replace($anchor, $anchor . "\n- [`nfv-oauth-server-configuration`](nfv-oauth-server-configuration.md)", $expectedIndex);
        }
        if (ResourceCatalog::get('gnap-as-rs') === null) {
            $anchor = '- [`genid`](genid.md)';
            $expectedIndex = str_replace($anchor, $anchor . "\n- [`gnap-as-rs`](gnap-as-rs.md)", $expectedIndex);
        }
        self::assertSame($expectedIndex, self::markdown("$root/$index"));
        $expected = self::catalog($core);
        $actual = self::catalog($root);

        foreach (ResourceCatalog::all() as $resource) {
            $name = match ($resource->registrationSuffix) {
                'tpcd', 'tor-relay' => $resource->registrationSuffix,
                default => str_replace('/', '-', $resource->id),
            };
            $file = 'docs/standards/' . $name . '.md';
            $path = $resource->basePath;
            self::assertArrayHasKey($path, $expected);
            self::assertArrayHasKey($path, $actual, "Missing README row for $path");
            // Publication and authoring are specific to this adapter.
            self::assertSame(\array_slice($expected[$path], 0, 4), \array_slice($actual[$path], 0, 4), $path);
            self::assertSame("[Guide]($file)", $actual[$path][6]);

            $guide = self::markdown("$root/$file");
            $source = self::markdown("$core/$file");
            self::assertSame(explode("\n", $source, 2)[0], explode("\n", $guide, 2)[0], $file);
            self::assertStringContainsString("(https://github.com/alianet/well-known/blob/HEAD/$file)", $guide);
            if ($resource->implementationLevel === 'L0') {
                continue;
            }

            self::assertStringContainsString("Path `$path`", $guide);
            $summary = explode("\n\n", $guide, 3)[1] ?? '';
            self::assertNotSame('', trim($summary), $file);
            self::assertStringContainsString("\n\n$summary\n\n", $source, $file);
        }
    }

    /** @return array<string, list<string>> */
    private static function catalog(string $root): array
    {
        $readme = self::markdown("$root/README.md");
        $begin = '<!-- BEGIN GENERATED STANDARD CATALOG -->';
        $end = '<!-- END GENERATED STANDARD CATALOG -->';
        self::assertSame(1, substr_count($readme, $begin));
        self::assertSame(1, substr_count($readme, $end));
        $section = explode($end, explode($begin, $readme)[1]);
        self::assertCount(2, $section);
        $rows = [];
        foreach (explode("\n", $section[0]) as $line) {
            if (!str_starts_with($line, '| `/.well-known/')) {
                continue;
            }

            self::assertStringEndsWith('|', $line);
            $cells = explode(' | ', substr($line, 2, -2));
            self::assertCount(7, $cells, $line);
            $path = trim($cells[0], '`');
            self::assertArrayNotHasKey($path, $rows, "Duplicate README row for $path");
            $rows[$path] = $cells;
        }

        return $rows;
    }

    private static function markdown(string $file): string
    {
        self::assertFileExists($file);
        $contents = file_get_contents($file);
        self::assertIsString($contents);

        return str_replace("\r\n", "\n", $contents);
    }
}
