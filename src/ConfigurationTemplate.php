<?php

declare(strict_types=1);

namespace Alianet\WellKnownCli;

use Alianet\WellKnown\Capability\ResourceCatalog;
use Alianet\WellKnown\Configuration\AuthoringSchema;
use Alianet\WellKnown\Document\Standard;
use Alianet\WellKnown\Http\Route;

final readonly class ConfigurationTemplate
{
    /** @param list<Standard|Route> $definitions */
    public function __construct(private array $definitions) {}

    /** @return array{endpoints: object} */
    public function data(): array
    {
        $endpoints = [];
        foreach ($this->definitions as $definition) {
            $endpoints[$definition->value] = AuthoringSchema::disabledEndpoint()
                + ($definition instanceof Route ? ['mode' => 'redirect'] : []);
        }

        return ['endpoints' => (object) $endpoints];
    }

    /** @return array<string, mixed> */
    public function authoringSchema(): array
    {
        $documents = array_values(array_filter(
            $this->definitions,
            static fn(Standard|Route $definition): bool => $definition instanceof Standard,
        ));
        $schema = AuthoringSchema::load();

        return \count($documents) === \count($this->definitions)
            ? $schema->staticConfiguration($documents)
            : $schema->configuration($documents);
    }

    public function yaml(): string
    {
        if ($this->definitions === []) {
            return "endpoints: {}\n";
        }

        $lines = ['endpoints:'];
        foreach ($this->definitions as $definition) {
            $lines[] = '  # ' . self::reference($definition);
            $lines[] = "  '" . str_replace("'", "''", $definition->value) . "':";
            $lines[] = '    enabled: false';
            if (!$definition instanceof Route) {
                continue;
            }

            $lines[] = '    mode: redirect';
        }

        return implode("\n", $lines) . "\n";
    }

    /** @return array<string, mixed> */
    public function schema(): array
    {
        $properties = [];
        foreach ($this->definitions as $definition) {
            $properties[$definition->value] = [
                'type' => 'object',
                'description' => self::reference($definition),
                'properties' => [
                    'enabled' => ['const' => false],
                    'mode' => ['const' => $definition instanceof Route ? 'redirect' : 'static'],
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

    private static function reference(Standard|Route $definition): string
    {
        return $definition instanceof Standard ? $definition->reference()
            : (ResourceCatalog::get($definition->value)->specificationReference ?? '');
    }
}
