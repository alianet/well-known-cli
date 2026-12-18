<?php

declare(strict_types=1);

namespace Alianet\WellKnownCli\Tests;

use Alianet\WellKnown\Registry\Registry;
use PHPUnit\Framework\TestCase;

final class RegistryCommandsTest extends TestCase
{
    public function testCatalogIsCompleteAndDeterministic(): void
    {
        [$output, $errors, $status] = $this->runCli('list', '--format=json');
        self::assertSame(0, $status, $errors);
        self::assertSame('', $errors);
        self::assertSame($output, $this->runCli('list', '--format=json')[0]);
        $rows = json_decode($output, true, flags: \JSON_THROW_ON_ERROR);
        self::assertIsArray($rows);
        self::assertSame(array_column(Registry::default()->all(), 'suffix'), array_column($rows, 'suffix'));
        self::assertGreaterThanOrEqual(107, \count(array_filter(
            array_column($rows, 'status'),
            static fn(mixed $status): bool => $status !== null,
        )));

        [$description, $errors, $status] = $this->runCli('describe', 'security.txt', '--format=json');
        self::assertSame(0, $status, $errors);
        self::assertStringContainsString('"catalogLevel": "L0"', $description);
        self::assertStringContainsString('rfc9116', $description);

        [$matches, $errors, $status] = $this->runCli('search', 'SECURITY.TXT', '--format=json');
        self::assertSame(0, $status, $errors);
        self::assertSame([json_decode($description, true)], json_decode($matches, true));
        self::assertSame(["[]\n", '', 0], $this->runCli('search', 'no-such-suffix-zz', '--format=json'));
    }

    public function testConcreteCapabilityLookupKeepsRegistryLookupExact(): void
    {
        [$output, $errors, $status] = $this->runCli('describe', 'matrix/client', '--capability', '--format=json');
        self::assertSame(0, $status, $errors);
        $row = json_decode($output, true, flags: \JSON_THROW_ON_ERROR);
        self::assertIsArray($row);
        self::assertSame('matrix/client', $row['id']);
        self::assertSame('matrix', $row['registrationSuffix']);
        self::assertSame(['static', 'dynamic'], $row['corePublicationModes']);
        self::assertSame(['GET', 'HEAD', 'OPTIONS'], $row['httpMethods']);
        self::assertSame('C0', $row['consumerLevel']);

        self::assertSame(0, $this->runCli('describe', 'matrix')[2]);
        self::assertSame(2, $this->runCli('describe', 'matrix/client')[2]);
        self::assertSame(2, $this->runCli('describe', 'matrix', '--capability')[2]);
        self::assertSame(2, $this->runCli('describe', 'JWKS.json', '--capability')[2]);
        self::assertStringContainsString(
            "corePublicationModes: static, dynamic\n",
            $this->runCli('describe', 'jwks.json', '--capability')[0],
        );
    }

    public function testCommandDiscoveryRemainsAvailable(): void
    {
        [$output, $errors, $status] = $this->runCli();
        self::assertSame(0, $status, $errors);
        self::assertStringContainsString('Available commands:', $output);
        self::assertStringContainsString('describe', $output);
        self::assertSame([$output, '', 0], $this->runCli('commands'));
    }

    public function testInitProfileAndSchema(): void
    {
        [$full, $errors, $status] = $this->runCli('init', '--full');
        self::assertSame(0, $status, $errors);
        self::assertStringContainsString('enabled: false', $full);

        [$schema, $errors, $status] = $this->runCli('init', '--full', '--schema');
        self::assertSame(0, $status, $errors);
        self::assertStringContainsString('"const": false', $schema);

        [$profile, $errors, $status] = $this->runCli('profile', 'security', '--format=json');
        self::assertSame(0, $status, $errors);
        self::assertSame(
            ['endpoints' => ['security.txt' => ['enabled' => false]]],
            json_decode($profile, true, flags: \JSON_THROW_ON_ERROR),
        );
        self::assertSame([$profile, '', 0], $this->runCli('init', '--profile=security', '--format=json'));
        self::assertStringContainsString('"open-source"', $this->runCli('profile', '--format=json')[0]);
    }

    public function testAuthoringSchemaIsVersionedAndProfileScoped(): void
    {
        $arguments = ['init', '--profile=security', '--authoring-schema'];
        [$schema, $errors, $status] = $this->runCli(...$arguments);
        self::assertSame(0, $status, $errors);
        self::assertStringContainsString('"x-authoring-version": 1', $schema);
        self::assertStringContainsString('"contact"', $schema);
        self::assertStringNotContainsString('"gpc.json"', $schema);
        self::assertSame([$schema, '', 0], $this->runCli(...$arguments));
    }

    public function testInvalidInputLeavesStdoutEmpty(): void
    {
        foreach (
            [
                ['describe', 'missing'],
                ['search', ' '],
                ['list', '--format=xml'],
                ['profile', 'missing'],
                ['init'],
                ['init', '--full', '--schema', '--authoring-schema'],
                ['init', '--full', '--profile=website'],
            ] as $arguments
        ) {
            [$output, $errors, $status] = $this->runCli(...$arguments);
            self::assertSame(2, $status);
            self::assertSame('', $output);
            self::assertNotSame('', $errors);
        }
    }

    /** @return array{string, string, int} */
    private function runCli(string ...$arguments): array
    {
        $binary = \dirname(__DIR__) . '/bin/well-known';
        $process = proc_open(
            [\PHP_BINARY, $binary, ...array_values($arguments)],
            [1 => ['pipe', 'w'], 2 => ['pipe', 'w']],
            $pipes,
        );
        self::assertIsResource($process);
        $stdout = stream_get_contents($pipes[1]);
        $stderr = stream_get_contents($pipes[2]);
        fclose($pipes[1]);
        fclose($pipes[2]);
        $status = proc_close($process);
        self::assertIsString($stdout);
        self::assertIsString($stderr);

        return [$stdout, $stderr, $status];
    }
}
