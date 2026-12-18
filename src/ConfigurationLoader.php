<?php

declare(strict_types=1);

namespace Alianet\WellKnownCli;

use JsonException;
use ReflectionMethod;
use Symfony\Component\Yaml\Exception\ParseException;
use Symfony\Component\Yaml\Yaml;
use Throwable;

final class ConfigurationLoader
{
    public const int MAX_BYTES = 262144;
    public const int MAX_DEPTH = 32;
    public const int MAX_NODES = 10000;

    /**
     * Load an explicitly selected local file. PHP files must come from a trusted source.
     *
     * @return array<string, mixed>
     */
    public function load(string $path): array
    {
        if (
            str_contains($path, '://')
            || str_contains($path, "\0")
            || !is_file($path)
            || !is_readable($path)
        ) {
            throw new ConfigurationException('Configuration must be a readable local file.');
        }

        $configuration = match (strtolower(pathinfo($path, \PATHINFO_EXTENSION))) {
            'php' => $this->loadPhp($path),
            'json' => $this->loadJson($this->read($path)),
            'yaml', 'yml' => $this->loadYaml($this->read($path)),
            default => throw new ConfigurationException('Expected a PHP, JSON or YAML configuration file.'),
        };

        return self::mapping($configuration);
    }

    /** @return array<string, mixed> */
    private static function mapping(mixed $configuration): array
    {
        if (!\is_array($configuration)) {
            throw new ConfigurationException('Configuration must contain a mapping.');
        }

        foreach (array_keys($configuration) as $key) {
            if (!\is_string($key)) {
                throw new ConfigurationException('Configuration keys must be strings.');
            }
        }

        /** @var array<string, mixed> $configuration */
        return $configuration;
    }

    private function loadPhp(string $path): mixed
    {
        // realpath prevents require from looking up a relative filename in include_path.
        $file = realpath($path);
        if ($file === false) {
            throw new ConfigurationException('Could not resolve the configuration file.');
        }

        try {
            return (static fn(string $file): mixed => require $file)($file);
        } catch (Throwable) {
            throw new ConfigurationException('Could not load the PHP configuration.');
        }
    }

    private function read(string $path): string
    {
        $stream = @fopen($path, 'rb');
        if ($stream === false) {
            throw new ConfigurationException('Could not read the configuration file.');
        }

        try {
            $stat = fstat($stream);
            if ($stat === false || ($stat['mode'] & 0o170000) !== 0o100000) {
                throw new ConfigurationException('Configuration must be a regular file.');
            }

            $contents = stream_get_contents($stream, self::MAX_BYTES + 1);
            if ($contents === false || \strlen($contents) > self::MAX_BYTES) {
                throw new ConfigurationException('Configuration exceeds the byte limit or cannot be read.');
            }

            return $contents;
        } finally {
            fclose($stream);
        }
    }

    private function loadJson(string $contents): mixed
    {
        try {
            $configuration = json_decode($contents, associative: true, depth: self::MAX_DEPTH + 2, flags: \JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            throw new ConfigurationException('Invalid JSON configuration.');
        }

        if (!str_starts_with(ltrim($contents), '{')) {
            throw new ConfigurationException('JSON configuration must contain an object.');
        }

        $this->checkJsonMembers($contents);
        $nodes = 0;
        $this->checkTree($configuration, 0, $nodes);

        return $configuration;
    }

    private function loadYaml(string $contents): mixed
    {
        if (!class_exists(Yaml::class)) {
            throw new ConfigurationException('Install symfony/yaml to load YAML configuration files.');
        }

        if (!\defined(Yaml::class . '::PARSE_EXCEPTION_ON_ALIAS') || (new ReflectionMethod(Yaml::class, 'parse'))->getNumberOfParameters() < 4) {
            throw new ConfigurationException('YAML loading requires Symfony YAML with nesting and alias limits.');
        }

        // Deliberately narrow the operator YAML dialect, including quoted occurrences.
        if (strpbrk($contents, '&*!') !== false || str_contains($contents, '<<')) {
            throw new ConfigurationException('Invalid YAML configuration.');
        }

        set_error_handler(static function (): never {
            throw new ParseException('Unsupported YAML syntax.');
        }, \E_USER_DEPRECATED);
        try {
            $configuration = Yaml::parse($contents, Yaml::PARSE_EXCEPTION_ON_INVALID_TYPE | Yaml::PARSE_EXCEPTION_ON_ALIAS, self::MAX_DEPTH, 0);
            $nodes = 0;
            $this->checkTree($configuration, 0, $nodes);

            return $configuration;
        } catch (ParseException) {
            throw new ConfigurationException('Invalid YAML configuration.');
        } finally {
            restore_error_handler();
        }
    }

    private function checkTree(mixed $value, int $depth, int &$nodes): void
    {
        if (++$nodes > self::MAX_NODES || $depth > self::MAX_DEPTH) {
            throw new ConfigurationException('Configuration exceeds the depth or node limit.');
        }

        if (!\is_array($value)) {
            return;
        }

        foreach ($value as $child) {
            $this->checkTree($child, $depth + 1, $nodes);
        }
    }

    private function checkJsonMembers(string $contents): void
    {
        // Syntax is already validated by ext-json. Only scan strings and container boundaries.
        $stack = [];
        $length = \strlen($contents);
        for ($offset = 0; $offset < $length; ++$offset) {
            $character = $contents[$offset];
            if ($character === '{' || $character === '[') {
                $stack[] = [];
            } elseif ($character === '}' || $character === ']') {
                array_pop($stack);
            } elseif ($character === '"') {
                $this->checkJsonString($contents, $offset, $stack);
            }
        }
    }

    /** @param list<array<string, true>> $stack */
    private function checkJsonString(string $contents, int &$offset, array &$stack): void
    {
        $start = $offset++;
        $length = \strlen($contents);
        while ($offset < $length && $contents[$offset] !== '"') {
            if ($contents[$offset] === '\\') {
                ++$offset;
            }
            ++$offset;
        }
        $end = $offset + 1;
        while ($end < $length && str_contains(" \t\r\n", $contents[$end])) {
            ++$end;
        }
        if ($end >= $length || $contents[$end] !== ':') {
            return;
        }
        /** @var string $key */
        $key = json_decode(substr($contents, $start, $offset - $start + 1), flags: \JSON_THROW_ON_ERROR);
        $index = \count($stack) - 1;
        if (isset($stack[$index][$key])) {
            throw new ConfigurationException('Duplicate JSON configuration member.');
        }
        $stack[$index][$key] = true;
    }

}
