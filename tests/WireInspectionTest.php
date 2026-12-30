<?php

declare(strict_types=1);

namespace Alianet\WellKnownCli\Tests;

use Alianet\WellKnown\Document\Configuration;
use Alianet\WellKnown\Document\Standard;
use Alianet\WellKnownCli\Inspection\Response;
use Alianet\WellKnownCli\Inspection\WireInspection;
use PHPUnit\Framework\TestCase;

final class WireInspectionTest extends TestCase
{
    public function testWireClassificationForAllCoreDocuments(): void
    {
        $standards = Standard::cases();
        self::assertCount(47, $standards);
        $endpoints = array_fill_keys(array_column($standards, 'value'), ['enabled' => true]);
        $inspection = WireInspection::fromConfiguration(Configuration::fromArray(['endpoints' => $endpoints]));

        // NUL distinguishes JSON syntax errors from forbidden text controls. CRLF satisfies line ending rules.
        $response = new Response(200, [], "\0\r\n");
        foreach ($standards as $standard) {
            $path = $standard->path();
            $report = $inspection->assess(substr($path, 1), 'https://example.com' . $path, $response, null);
            [$outcome, $codes] = match ($standard) {
                Standard::GnapAsRs, Standard::PrivateTokenIssuerDirectory => ['unsupported', ['unsupported_representation', 'unverified']],
                Standard::AppleMerchant, Standard::AppleMerchantTxt, Standard::DntPolicy, Standard::OpenIdFederation => ['opaque', []],
                Standard::Security, Standard::Probing, Standard::MtaSts, Standard::Trust, Standard::Csvm,
                Standard::ReputeTemplate, Standard::Funding, Standard::IcDomains, Standard::Atproto,
                Standard::TorRelayRsa, Standard::TorRelayEd25519 => ['invalid', ['invalid_text']],
                default => ['invalid', ['invalid_json']],
            };

            self::assertSame($outcome, $report['outcome'], $path);
            self::assertSame($codes, $report['codes'], $path);
        }
    }
}
