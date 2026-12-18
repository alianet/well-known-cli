<?php

declare(strict_types=1);

namespace Alianet\WellKnownCli\Tests;

use Alianet\WellKnownCli\Inspection\Inspector;
use Alianet\WellKnownCli\Inspection\Response;
use Alianet\WellKnownCli\WizardCommands;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Application;
use Symfony\Component\Console\Tester\ApplicationTester;

final class WizardCommandsTest extends TestCase
{
    private string $path;

    protected function setUp(): void
    {
        $seed = tempnam(sys_get_temp_dir(), 'well-known-m4-');
        self::assertIsString($seed);
        $this->path = $seed . '.json';
        self::assertTrue(rename($seed, $this->path));
    }

    protected function tearDown(): void
    {
        unlink($this->path);
    }

    public function testMissingOptionalDoesNotFailInspection(): void
    {
        $tester = $this->tester(new Inspector(
            static fn(): array => ['93.184.216.34'],
            static fn(): Response => new Response(404, [], ''),
        ));
        file_put_contents(
            $this->path,
            '{"endpoints":{"gpc.json":{"enabled":true,"gpc":true,"lastUpdate":"2026-01-01"}}}',
        );
        $args = [
            'command' => 'inspect',
            'origin' => 'https://example.com',
            '--config' => $this->path,
            '--format' => 'json',
            '--configured-only' => true,
        ];
        self::assertSame(1, $tester->run($args));
        self::assertStringContainsString('"result":"unexpected_status"', $tester->getDisplay());
        self::assertSame(0, $tester->run($args + ['--optional' => ['gpc.json']]));
        self::assertJsonStringEqualsJsonString(
            '{"origin":"https://example.com","endpoints":[{"path":"/.well-known/gpc.json",'
            . '"result":"missing_optional","status":404}]}',
            $tester->getDisplay(),
        );
    }

    public function testUpgradeAndActivationPreviewLeaveOriginalUnchanged(): void
    {
        $original = "{\n"
            . '  "endpoints": {"gpc.json": {"enabled": false, "gpc": true, "lastUpdate": "2026-01-01"}}' . "\n}\n";
        file_put_contents($this->path, $original);
        $tester = $this->tester();
        $options = ['--config' => $this->path, '--format' => 'json'];
        self::assertSame(0, $tester->run(['command' => 'config:upgrade'] + $options));
        self::assertStringContainsString('"enabled":false', $tester->getDisplay());
        self::assertStringNotContainsString('"gpc.json"', $tester->getDisplay());
        self::assertSame(0, $tester->run(['command' => 'enable', 'id' => 'gpc.json'] + $options));
        self::assertJsonStringEqualsJsonString(
            '{"changes":[{"operation":"replace","path":["endpoints","gpc.json","enabled"],"value":true}],'
            . '"written":false}',
            $tester->getDisplay(),
        );
        self::assertSame(0, $tester->run([
            'command' => 'configure',
            'id' => 'gpc.json',
            '--settings' => '{"gpc":false}',
        ] + $options));
        self::assertStringContainsString('"path":["endpoints","gpc.json","gpc"],"value":false', $tester->getDisplay());
        self::assertSame($original, file_get_contents($this->path));
    }

    public function testInvalidActivationAndDoctorWithoutConfiguration(): void
    {
        file_put_contents($this->path, '{"endpoints":{"gpc.json":{"enabled":false}}}');
        $tester = $this->tester();
        self::assertSame(2, $tester->run(
            ['command' => 'enable', 'id' => 'gpc.json', '--config' => $this->path],
            ['capture_stderr_separately' => true],
        ));
        self::assertSame('', $tester->getDisplay());
        self::assertNotSame('', $tester->getErrorOutput());
        self::assertSame(0, $tester->run(['command' => 'doctor', '--format' => 'json']));
        self::assertStringContainsString('"configuration":"not_checked"', $tester->getDisplay());
    }

    public function testDisableAndCompareConfiguration(): void
    {
        $candidate = $this->path . '.candidate.json';
        $original = '{"endpoints":{"gpc.json":{"enabled":true,"gpc":true,"lastUpdate":"2026-01-01"}}}';
        file_put_contents($this->path, $original);
        file_put_contents($candidate, str_replace('"enabled":true', '"enabled":false', $original));
        $tester = $this->tester();
        $options = ['--config' => $this->path, '--format' => 'json'];
        try {
            self::assertSame(0, $tester->run(['command' => 'config:diff', 'candidate' => $candidate] + $options));
            $comparison = $tester->getDisplay();
            self::assertStringContainsString('"path":["endpoints","gpc.json","enabled"],"value":false', $comparison);
            self::assertSame(0, $tester->run(['command' => 'disable', 'id' => 'gpc.json'] + $options));
            self::assertSame(rtrim(rtrim($comparison), '}') . ',"written":false}' . \PHP_EOL, $tester->getDisplay());
            self::assertSame($original, file_get_contents($this->path));
        } finally {
            unlink($candidate);
        }
    }

    public function testRegistryInfoReportsOfflineCatalog(): void
    {
        $tester = $this->tester();
        self::assertSame(0, $tester->run(['command' => 'registry:info', '--format' => 'json']));
        self::assertStringContainsString('"catalogLevel":"L0"', $tester->getDisplay());
    }

    private function tester(?Inspector $inspector = null): ApplicationTester
    {
        $application = new Application();
        $application->setAutoExit(false);
        (new WizardCommands($inspector))->register($application);

        return new ApplicationTester($application);
    }
}
