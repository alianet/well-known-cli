<?php

declare(strict_types=1);

namespace Alianet\WellKnownCli\Tests;

use Alianet\WellKnownCli\ExitCode;
use Composer\InstalledVersions;
use PHPUnit\Framework\TestCase;

final class BinaryTest extends TestCase
{
    public function testHelp(): void
    {
        $binary = \dirname(__DIR__) . '/bin/well-known';
        exec(escapeshellarg(\PHP_BINARY) . ' ' . escapeshellarg($binary) . ' --help --no-ansi', $output, $status);

        self::assertSame(ExitCode::Success->value, $status);
        self::assertStringContainsString('Usage:', implode("\n", $output));
    }

    public function testVersion(): void
    {
        $binary = \dirname(__DIR__) . '/bin/well-known';
        exec(escapeshellarg(\PHP_BINARY) . ' ' . escapeshellarg($binary) . ' --version --no-ansi', $output, $status);

        self::assertSame(ExitCode::Success->value, $status);
        self::assertSame(
            'Alianet Well-Known ' . InstalledVersions::getPrettyVersion('alianet/well-known-cli'),
            implode("\n", $output),
        );
    }

    public function testUnknownCommandFails(): void
    {
        $binary = \dirname(__DIR__) . '/bin/well-known';
        exec(
            \sprintf(
                '%s %s unknown-command --no-ansi 2>&1',
                escapeshellarg(\PHP_BINARY),
                escapeshellarg($binary),
            ),
            $output,
            $status,
        );

        self::assertSame(ExitCode::Failure->value, $status);
        self::assertStringContainsString('unknown-command', implode("\n", $output));
    }

    public function testListHelpDocumentsTheFormatOption(): void
    {
        $binary = \dirname(__DIR__) . '/bin/well-known';
        exec(escapeshellarg(\PHP_BINARY) . ' ' . escapeshellarg($binary) . ' list --help --no-ansi', $output, $status);

        self::assertSame(ExitCode::Success->value, $status);
        self::assertStringContainsString('--format', implode("\n", $output));
    }
}
