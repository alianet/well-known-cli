<?php

declare(strict_types=1);

namespace Alianet\WellKnownCli;

use Alianet\WellKnown\Configuration\AuthoringSchema;
use Alianet\WellKnown\Document\Standard;

final readonly class ConfigurationTemplate
{
    /** @param list<Standard> $definitions */
    public function __construct(private array $definitions) {}

    /** @return array{endpoints: object} */
    public function data(): array
    {
        $endpoints = [];
        foreach ($this->definitions as $definition) {
            $endpoints[$definition->id()] = AuthoringSchema::disabledEndpoint();
        }

        return ['endpoints' => (object) $endpoints];
    }

    /** @return array<string, mixed> */
    public function authoringSchema(): array
    {
        return AuthoringSchema::load()->staticConfiguration($this->definitions);
    }

    public function yaml(): string
    {
        if ($this->definitions === []) {
            return "endpoints: {}\n";
        }

        $lines = ['endpoints:'];
        foreach ($this->definitions as $definition) {
            $lines[] = '  # ' . $definition->reference();
            $lines[] = "  '" . str_replace("'", "''", $definition->id()) . "':";
            $lines[] = '    enabled: false';
        }

        return implode("\n", $lines) . "\n";
    }

    /** @return array<string, mixed> */
    public function schema(): array
    {
        $properties = [];
        foreach ($this->definitions as $definition) {
            $properties[$definition->id()] = [
                'type' => 'object',
                'description' => $definition->reference(),
                'properties' => [
                    'enabled' => ['const' => false],
                    'mode' => ['const' => 'static'],
                ],
                'required' => ['enabled'],
                'additionalProperties' => false,
            ];
        }

        return [
            '$schema' => 'https://json-schema.org/draft/2020-12/schema',
            'type' => 'object',
            'required' => ['endpoints'],
            'additionalProperties' => false,
            'properties' => [
                'endpoints' => [
                    'type' => 'object',
                    'properties' => (object) $properties,
                    'additionalProperties' => false,
                ],
            ],
        ];
    }
}
