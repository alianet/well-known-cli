<?php

declare(strict_types=1);

namespace Alianet\WellKnownCli\Tests;

use Alianet\WellKnown\Document\Configuration;
use Alianet\WellKnown\Document\Standard;
use Alianet\WellKnownCli\ConfigurationTemplate;
use Alianet\WellKnownCli\Profile;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Yaml\Yaml;

final class ConfigurationTemplateTest extends TestCase
{
    public function testFullTemplateMatchesCoreDefinitions(): void
    {
        $template = new ConfigurationTemplate(Standard::cases());
        $parsed = Yaml::parse($template->yaml());
        self::assertIsArray($parsed);
        self::assertSame(['endpoints' => (array) $template->data()['endpoints']], $parsed);
        self::assertSame([], Configuration::fromArray($parsed)->documents);

        $schema = $template->schema()['properties'];
        self::assertIsArray($schema);
        $endpoints = $schema['endpoints'];
        self::assertIsArray($endpoints);
        $properties = (array) $endpoints['properties'];
        self::assertSame(array_column(Standard::cases(), 'value'), array_keys($properties));
        foreach (Standard::cases() as $standard) {
            self::assertStringContainsString('# ' . $standard->reference(), $template->yaml());
        }
    }

    public function testProfilesContainOnlyDisabledSettings(): void
    {
        foreach (Profile::cases() as $profile) {
            $template = new ConfigurationTemplate($profile->definitions());
            $parsed = Yaml::parse($template->yaml());
            self::assertIsArray($parsed);
            self::assertSame([], Configuration::fromArray($parsed)->documents);
            self::assertSame([], Configuration::fromArray($parsed)->routes);
            self::assertSame(['endpoints' => (array) $template->data()['endpoints']], $parsed);
            foreach ((array) $template->data()['endpoints'] as $entry) {
                $expected = $profile === Profile::Redirects ? ['enabled' => false, 'mode' => 'redirect'] : ['enabled' => false];
                self::assertSame($expected, $entry);
            }
        }
    }

    public function testEmptyProfileUsesAnObjectInBothFormats(): void
    {
        $template = new ConfigurationTemplate([]);
        self::assertSame("endpoints: {}\n", $template->yaml());
        self::assertSame('{"endpoints":{}}', json_encode($template->data(), \JSON_THROW_ON_ERROR));
    }
}
