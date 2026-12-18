<?php

declare(strict_types=1);

namespace Alianet\WellKnownCli\Tests;

use Alianet\WellKnown\Document\Configuration;
use Alianet\WellKnown\StaticPublishing\PublicationPlan;
use Alianet\WellKnownCli\ConfigurationException;
use Alianet\WellKnownCli\ConfigurationLoader;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class ConfigurationLoaderTest extends TestCase
{
    /** @return iterable<string, array{string, string}> */
    public static function validFiles(): iterable
    {
        yield 'PHP' => ['php', '<?php return ["security.txt" => ["enabled" => false]];'];
        yield 'JSON' => ['json', '{"security.txt":{"enabled":false}}'];
        yield 'YAML' => ['yaml', "security.txt:\n  enabled: false\n"];
        yield 'YML' => ['YML', "security.txt:\n  enabled: false\n"];
    }

    #[DataProvider('validFiles')]
    public function testLoadMapping(string $extension, string $contents): void
    {
        $path = $this->createFile($extension, $contents);

        try {
            self::assertSame(
                ['security.txt' => ['enabled' => false]],
                (new ConfigurationLoader())->load($path),
            );
        } finally {
            unlink($path);
        }
    }

    /** @return iterable<string, array{string, string, string}> */
    public static function invalidFiles(): iterable
    {
        yield 'nested YAML duplicate' => ['yaml', "a:\n  - x: 1\n    x: 2", 'Invalid YAML configuration.'];
        yield 'deep YAML flow' => ['yaml', 'a: ' . str_repeat('[', 100) . '0' . str_repeat(']', 100), 'Invalid YAML configuration.'];
        yield 'deep YAML block' => ['yaml', implode("\n", array_map(static fn(int $i): string => str_repeat(' ', $i) . 'a:', range(0, 100))), 'Invalid YAML configuration.'];
        yield 'duplicate JSON' => ['json', '{"secret-sentinel":1,"secret-sentinel":2}', 'Duplicate JSON configuration member.'];
        yield 'escaped duplicate JSON' => ['json', '{"a":{"x":1,"\\u0078":2}}', 'Duplicate JSON configuration member.'];
        yield 'duplicate YAML' => ['yaml', "a: 1\na: 2", 'Invalid YAML configuration.'];
        yield 'alias YAML' => ['yaml', "a: &a [1]\nb: *a", 'Invalid YAML configuration.'];
        yield 'merge YAML' => ['yaml', 'a: {<<: {x: 1}}', 'Invalid YAML configuration.'];
        yield 'object YAML' => ['yaml', 'a: !php/object secret-sentinel', 'Invalid YAML configuration.'];
        yield 'deep JSON' => ['json', '{"a":' . str_repeat('[', 34) . '0' . str_repeat(']', 34) . '}', 'Invalid JSON configuration.'];
        yield 'wide JSON' => ['json', '{"a":[' . implode(',', array_fill(0, 10000, '0')) . ']}', 'Configuration exceeds the depth or node limit.'];
        yield 'oversize' => ['json', str_repeat(' ', ConfigurationLoader::MAX_BYTES + 1), 'Configuration exceeds the byte limit or cannot be read.'];
        yield 'unsupported extension' => ['txt', '{}', 'Expected a PHP, JSON or YAML configuration file.'];
        yield 'PHP scalar' => ['php', '<?php return true;', 'Configuration must contain a mapping.'];
        yield 'PHP syntax' => ['php', '<?php return [;', 'Could not load the PHP configuration.'];
        yield 'PHP list' => ['php', '<?php return [true];', 'Configuration keys must be strings.'];
        yield 'JSON list' => ['json', '[]', 'JSON configuration must contain an object.'];
        yield 'JSON scalar' => ['json', 'false', 'JSON configuration must contain an object.'];
        yield 'JSON syntax' => ['json', '{"', 'Invalid JSON configuration.'];
        yield 'JSON numeric key' => ['json', '{"0":true}', 'Configuration keys must be strings.'];
        yield 'JSON empty file' => ['json', '', 'Invalid JSON configuration.'];
        yield 'YAML list' => ['yaml', '- true', 'Configuration keys must be strings.'];
        yield 'YAML invalid tag' => ['yaml', 'value: !php/const PHP_VERSION', 'Invalid YAML configuration.'];
    }

    #[DataProvider('invalidFiles')]
    public function testRejectInvalidFile(string $extension, string $contents, string $message): void
    {
        $path = $this->createFile($extension, $contents);

        try {
            $this->expectException(ConfigurationException::class);
            $this->expectExceptionMessageMatches('/^' . preg_quote($message, '/') . '$/D');
            (new ConfigurationLoader())->load($path);
        } finally {
            unlink($path);
        }
    }

    public function testExactByteBoundary(): void
    {
        $path = $this->createFile('json', '{}' . str_repeat(' ', ConfigurationLoader::MAX_BYTES - 2));
        try {
            self::assertSame([], (new ConfigurationLoader())->load($path));
        } finally {
            unlink($path);
        }
    }

    public function testRejectStreamWrapper(): void
    {
        $this->expectException(ConfigurationException::class);
        (new ConfigurationLoader())->load('data://text/plain,{}');
    }

    public function testRejectDirectory(): void
    {
        $this->expectException(ConfigurationException::class);
        (new ConfigurationLoader())->load(__DIR__);
    }

    public function testPassMappingToCoreGenerator(): void
    {
        $path = $this->createFile('json', '{}');

        try {
            $configuration = Configuration::fromArray((new ConfigurationLoader())->load($path));
            $plan = PublicationPlan::fromConfiguration($configuration, 'https://example.test');
            self::assertSame([], $plan->files);
        } finally {
            unlink($path);
        }
    }

    private function createFile(string $extension, string $contents): string
    {
        $temporaryPath = tempnam(sys_get_temp_dir(), 'well-known-cli-');
        if ($temporaryPath === false) {
            throw new RuntimeException('Could not create a temporary file.');
        }

        $path = $temporaryPath . '.' . $extension;
        if (!rename($temporaryPath, $path)) {
            unlink($temporaryPath);
            throw new RuntimeException('Could not name the temporary file.');
        }

        if (file_put_contents($path, $contents) === false) {
            unlink($path);
            throw new RuntimeException('Could not write the temporary file.');
        }

        return $path;
    }
}
