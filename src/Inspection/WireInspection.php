<?php

declare(strict_types=1);

namespace Alianet\WellKnownCli\Inspection;

use Alianet\WellKnown\Capability\ResourceCatalog;
use Alianet\WellKnown\Document\Configuration;
use Alianet\WellKnown\Document\Standard;
use Alianet\WellKnown\Wire\HeaderRule;
use Alianet\WellKnown\Wire\JsonDocumentParser;
use Alianet\WellKnown\Wire\OpaqueFile;
use Alianet\WellKnown\Wire\ParseContext;
use Alianet\WellKnown\Wire\ParseOutcome;
use Alianet\WellKnown\Wire\ParseResult;
use Alianet\WellKnown\Wire\ResponseHeaderPolicy;
use Alianet\WellKnown\Wire\TextParser;
use InvalidArgumentException;

/**
 * @phpstan-type Result array{outcome: string, codes: list<string>}
 * @phpstan-type WireReport array{outcome: string, codes: list<string>, headers: Result}
 */
final readonly class WireInspection
{
    /** @param array<string, Standard> $standards */
    private function __construct(private array $standards) {}

    public static function fromConfiguration(Configuration $configuration): self
    {
        if (!class_exists(ParseContext::class) || !enum_exists(ParseOutcome::class)
            || !self::hasMethod(JsonDocumentParser::class, 'parse') || !self::hasMethod(TextParser::class, 'parse')
            || !self::hasMethod(ParseResult::class, 'safeDiagnostics') || !self::hasMethod(OpaqueFile::class, 'retain')) {
            throw new InvalidArgumentException('The --wire option requires Core with the Wire document API.');
        }

        if (!self::hasMethod(ResponseHeaderPolicy::class, 'forStandard') || !self::hasMethod(HeaderRule::class, 'matchesValues')) {
            throw new InvalidArgumentException('The --wire option requires Core with the Wire header API.');
        }

        $standards = [];
        foreach (array_keys($configuration->documents) as $id) {
            $resource = ResourceCatalog::get($id);
            if ($resource?->standard === null) {
                throw new InvalidArgumentException('Missing Core document standard.');
            }

            $standards[substr($resource->basePath, 1)] = $resource->standard;
        }

        return new self($standards);
    }

    /**
     * @param array{string, array<string, string>}|null $media
     * @return WireReport
     */
    public function assess(string $path, string $url, Response $response, ?array $media): array
    {
        $standard = $this->standards[$path] ?? null;
        if ($standard === null) {
            return ['outcome' => 'unsupported', 'codes' => ['unverified'], 'headers' => ['outcome' => 'unverified', 'codes' => ['unverified.unknown']]];
        }

        return self::document($standard, $url, $response->body, $media) + [
            'headers' => WireHeaders::assess(ResponseHeaderPolicy::forStandard($standard), $response),
        ];
    }

    /**
     * @param array{string, array<string, string>}|null $media
     * @return Result
     */
    private static function document(Standard $standard, string $url, string $body, ?array $media): array
    {
        $context = new ParseContext(retrievalUri: $url, mediaType: $media[0] ?? null, parameters: $media[1] ?? []);
        $parser = self::parser($standard);
        if ($parser === null) {
            return OpaqueFile::retain($body, $context->limits) === null
                ? ['outcome' => 'limit_exceeded', 'codes' => ['input_bytes_limit']]
                : ['outcome' => 'opaque', 'codes' => []];
        }

        $report = $parser->parse($body, $context)->safeDiagnostics();
        $codes = array_column($report['diagnostics'], 'code');
        if ($report['outcome'] === 'unsupported') {
            $codes[] = 'unverified';
        }

        return ['outcome' => $report['outcome'], 'codes' => $codes];
    }

    private static function hasMethod(string $class, string $method): bool
    {
        return class_exists($class) && method_exists($class, $method);
    }

    private static function parser(Standard $standard): JsonDocumentParser|TextParser|null
    {
        return match ($standard) {
            Standard::AppleMerchant, Standard::AppleMerchantTxt, Standard::DntPolicy, Standard::OpenIdFederation => null,
            Standard::Security, Standard::Probing, Standard::MtaSts, Standard::Trust, Standard::Csvm,
            Standard::ReputeTemplate, Standard::Funding, Standard::IcDomains, Standard::Atproto,
            Standard::TorRelayRsa, Standard::TorRelayEd25519 => new TextParser($standard),
            default => new JsonDocumentParser($standard),
        };
    }
}
