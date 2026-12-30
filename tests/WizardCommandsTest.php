<?php

declare(strict_types=1);

namespace Alianet\WellKnownCli\Tests;

use Alianet\WellKnown\Capability\RegistryCoverage;
use Alianet\WellKnown\Document\Configuration;
use Alianet\WellKnown\Registry\Registry;
use Alianet\WellKnown\StaticPublishing\PublicationPlan;
use Alianet\WellKnown\Wire\ParseContext;
use Alianet\WellKnownCli\Inspection\InspectionException;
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

    public function testInspectOpenIdFederation(): void
    {
        $id = 'openid-federation';
        if (\Alianet\WellKnown\Capability\ResourceCatalog::get($id) === null) {
            self::markTestSkipped('Requires Core with OpenID Federation.');
        }
        $guide = (string) file_get_contents(__DIR__ . '/../docs/standards/openid-federation.md');
        if (preg_match('/```json\R(.*?)```/s', $guide, $matches) !== 1) {
            self::fail('Missing OpenID Federation example.');
        }
        /** @var array{endpoints: array<string, array<string, mixed>>} $config */
        $config = json_decode($matches[1], true, flags: \JSON_THROW_ON_ERROR);
        $fields = $config['endpoints'][$id];
        unset($fields['enabled']);
        $body = $fields['content'];
        self::assertIsString($body);
        $this->checkFileBytes($id, $body, 'application/entity-statement+jwt', $fields);
        $headers = ['content-type' => ['application/entity-statement+jwt'], 'cache-control' => ['no-store']];
        $this->checkInspection(".well-known/$id", [new Response(200, $headers, $body)], 'ok', 'opaque');
        $this->checkInspection(".well-known/$id", [new Response(200, $headers, $body . ' ')], 'content_mismatch', 'opaque');
    }

    public function testInspectDidConfiguration(): void
    {
        $id = 'did-configuration.json';
        if (\Alianet\WellKnown\Capability\ResourceCatalog::get($id) === null) {
            self::markTestSkipped('Requires Core with DID Configuration.');
        }
        $guide = (string) file_get_contents(__DIR__ . '/../docs/standards/did-configuration.json.md');
        if (preg_match('/```json\R(.*?)```/s', $guide, $matches) !== 1) {
            self::fail('Missing DID Configuration example.');
        }
        /** @var array{endpoints: array<string, array<string, mixed>>} $config */
        $config = json_decode($matches[1], true, flags: \JSON_THROW_ON_ERROR);
        $fields = $config['endpoints'][$id];
        unset($fields['enabled']);
        $body = json_encode($fields, \JSON_THROW_ON_ERROR | \JSON_UNESCAPED_SLASHES) . "\n";
        $this->checkFileBytes($id, $body, fields: $fields);
    }

    public function testInspectGnapAsRs(): void
    {
        $id = 'gnap-as-rs';
        if (\Alianet\WellKnown\Capability\ResourceCatalog::get($id) === null) {
            self::markTestSkipped('Requires Core with GNAP discovery support.');
        }
        $fields = ['grant_request_endpoint' => 'https://example.com/grant'];
        $body = json_encode($fields, \JSON_THROW_ON_ERROR | \JSON_UNESCAPED_SLASHES) . "\n";
        $type = 'application/json';
        $this->checkFileBytes($id, $body, $type, $fields, 'no-store');
    }

    public function testInspectPrivateTokenIssuerDirectory(): void
    {
        $id = 'private-token-issuer-directory';
        if (\Alianet\WellKnown\Capability\ResourceCatalog::get($id) === null) {
            self::markTestSkipped('Requires Core with Privacy Pass directory support.');
        }
        $fields = [
            'issuer-request-uri' => '/request',
            'token-keys' => [['token-type' => 1, 'token-key' => 'A6qHyiK-iwU3jrHHHvMgrXRuHTtii6ebmFn3QeCCVCo4VQLyXb9VKWw6VF44cnYKtw==']],
        ];
        $body = json_encode($fields, \JSON_THROW_ON_ERROR | \JSON_UNESCAPED_SLASHES) . "\n";
        $type = 'application/private-token-issuer-directory';
        $this->checkFileBytes($id, $body, $type, $fields, 'public, max-age=300');
    }

    public function testInspectSsfConfiguration(): void
    {
        $id = 'ssf-configuration';
        if (\Alianet\WellKnown\Capability\ResourceCatalog::get($id) === null) {
            self::markTestSkipped('Requires Core with SSF discovery.');
        }
        $fields = [
            'issuer' => 'https://example.com',
            'spec_version' => '1_0',
            'delivery_methods_supported' => ['urn:ietf:rfc:8936'],
        ];
        $body = json_encode($fields, \JSON_THROW_ON_ERROR | \JSON_UNESCAPED_SLASHES) . "\n";
        $this->checkFileBytes($id, $body, fields: $fields);
    }

    public function testInspectNfvOAuthServer(): void
    {
        $id = 'nfv-oauth-server-configuration';
        if (\Alianet\WellKnown\Capability\ResourceCatalog::get($id) === null) {
            self::markTestSkipped('Requires Core with NFV discovery.');
        }
        $fields = [
            'issuer' => 'https://example.com',
            'token_endpoint' => 'https://example.com/token',
            'jwks_uri' => 'https://example.com/keys',
            'response_types_supported' => ['token nfv_token'],
            'grant_types_supported' => ['client_credentials'],
            'nfv_token_signing_alg_values_supported' => ['RS256'],
            'tls_client_certificate_bound_access_tokens' => true,
        ];
        $body = json_encode($fields, \JSON_THROW_ON_ERROR | \JSON_UNESCAPED_SLASHES) . "\n";
        $this->checkFileBytes($id, $body, fields: $fields, cors: true);
    }

    public function testInspectUma2Configuration(): void
    {
        $id = 'uma2-configuration';
        if (\Alianet\WellKnown\Capability\ResourceCatalog::get($id) === null) {
            self::markTestSkipped('Requires Core with UMA discovery.');
        }
        $fields = [
            'issuer' => 'https://example.com',
            'authorization_endpoint' => 'https://example.com/authorize',
            'token_endpoint' => 'https://example.com/token',
            'response_types_supported' => ['code'],
            'uma_profiles_supported' => ['urn:example:profile'],
        ];
        $body = json_encode($fields, \JSON_THROW_ON_ERROR | \JSON_UNESCAPED_SLASHES) . "\n";
        $this->checkFileBytes($id, $body, fields: $fields, cors: true);
    }

    public function testInspectJwtVcIssuer(): void
    {
        if (\Alianet\WellKnown\Capability\ResourceCatalog::get('jwt-vc-issuer') === null) {
            self::markTestSkipped('Requires Core with JWT VC issuer metadata.');
        }
        $fields = ['issuer' => 'https://example.com', 'jwks_uri' => 'https://example.com/keys'];
        $body = json_encode($fields, \JSON_THROW_ON_ERROR | \JSON_UNESCAPED_SLASHES) . "\n";
        file_put_contents($this->path, json_encode(['endpoints' => [
            'jwt-vc-issuer' => ['enabled' => true, ...$fields],
        ]], \JSON_THROW_ON_ERROR));
        $headers = ['content-type' => ['application/json'], 'cache-control' => ['public, max-age=300']];
        $this->checkInspection('.well-known/jwt-vc-issuer', [new Response(200, $headers, $body)], 'ok', 'parsed');
    }

    public function testInspectJsonFilesDetectsOneExtraByte(): void
    {
        $this->checkFileBytes('privacy-sandbox-attestations.json', (string) file_get_contents(__DIR__ . '/attestations.json'));
        $this->checkFileBytes('related-website-set.json', (string) file_get_contents(__DIR__ . '/related-website-set.json'));
        $this->checkFileBytes('tpcd/grace-period.json', (string) file_get_contents(__DIR__ . '/grace-period.json'));
    }

    public function testInspectTorRelayRsa(): void
    {
        $value = 'A234567890123456789012345678901234567ABC';
        $this->checkFileBytes('tor-relay/rsa-fingerprint.txt', $value . "\n", 'text/plain; charset=utf-8', ['fingerprints' => [$value]]);
    }

    public function testInspectTorRelayEd25519(): void
    {
        $value = 'yp0fwtp4aa/VMyZJGz8vN7Km3zYet1YBZwqZEk1CwHI';
        $this->checkFileBytes('tor-relay/ed25519-master-pubkey.txt', $value . "\n", 'text/plain; charset=utf-8', ['publicKeys' => [$value]]);
    }

    public function testInspectOpenResourceDiscovery(): void
    {
        $this->checkFileBytes(
            'open-resource-discovery',
            '{"openResourceDiscoveryV1":{"documents":[{"url":"/ord/apis.json","accessStrategies":[{"type":"open"}]}]}}' . "\n",
            'application/json; charset=utf-8',
            ['openResourceDiscoveryV1' => ['documents' => [['url' => '/ord/apis.json', 'accessStrategies' => [['type' => 'open']]]]]],
        );
    }

    public function testInspectTrafficAdvice(): void
    {
        $this->checkFileBytes(
            'traffic-advice',
            '[{"user_agent":"*","disallow":true}]' . "\n",
            'application/trafficadvice+json',
            ['entries' => [['user_agent' => '*', 'disallow' => true]]],
            'public, max-age=1800',
        );
    }

    public function testInspectTerraform(): void
    {
        $this->checkFileBytes(
            'terraform.json',
            '{"modules.v1":"../Modules/v1/"}' . "\n",
            fields: ['services' => ['modules.v1' => '../Modules/v1/']],
        );
    }

    public function testInspectIcDomains(): void
    {
        $this->checkFileBytes(
            'ic-domains',
            "app.example.com\nwww.example.com\n",
            'text/plain; charset=utf-8',
            ['domains' => ['app.example.com', 'www.example.com']],
        );
    }

    public function testInspectCsvm(): void
    {
        $this->checkFileBytes(
            'csvm',
            "{+url}-metadata.json\ncsv-metadata.json",
            'text/plain; charset=utf-8',
            ['templates' => ['{+url}-metadata.json', 'csv-metadata.json']],
        );
    }

    public function testInspectReputeTemplate(): void
    {
        $line = 'https://{service}/{application}/{subject}{?assertion}';
        $this->checkFileBytes(
            'repute-template',
            $line,
            'text/plain; charset=utf-8',
            ['templates' => [$line]],
            'public, max-age=86400',
        );
    }

    public function testInspectProbingTxt(): void
    {
        $this->checkFileBytes(
            'probing.txt',
            "Contact: mailto:lab@example.com\nExpires: 2099-01-01T00:00:00Z\n",
            'text/plain; charset=utf-8',
            ['contact' => ['mailto:lab@example.com'], 'expires' => '2099-01-01T00:00:00Z'],
        );
    }

    public function testInspectTrustTxt(): void
    {
        $line = 'belongto=https://Group.example.org/';
        $this->checkFileBytes('trust.txt', $line . "\n", 'text/plain; charset=utf-8', ['records' => [$line]]);
    }

    public function testInspectDntPolicy(): void
    {
        $body = file_get_contents(__DIR__ . '/Fixtures/dnt-policy-1.0.txt');
        self::assertIsString($body);
        $this->checkFileBytes('dnt-policy.txt', $body, 'text/plain');
    }

    public function testInspectMudFile(): void
    {
        file_put_contents($this->path, '{"endpoints":{"mud":{"enabled":true,"mediaType":"application/mud+json","content":"{}"}}}');
        foreach (['application/mud+json' => 0, 'application/json' => 1] as $type => $code) {
            $tester = $this->tester(new Inspector(
                static fn(): array => ['93.184.216.34'],
                static fn(): Response => new Response(200, ['content-type' => [$type], 'cache-control' => ['no-store']], '{}'),
            ));
            self::assertSame($code, $tester->run([
                'command' => 'inspect', 'origin' => 'https://example.com', '--config' => $this->path,
                '--format' => 'json', '--configured-only' => true,
            ]));
            self::assertStringContainsString($code === 0 ? '"result":"ok"' : '"result":"mime_mismatch"', $tester->getDisplay());
        }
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
        $report = json_decode($tester->getDisplay(), true, flags: \JSON_THROW_ON_ERROR);
        self::assertIsArray($report);
        $coverage = RegistryCoverage::forRegistry(Registry::default());
        self::assertSame($coverage->total, $report['ianaEntries']);
        self::assertSame($coverage->handled, $report['handledEntries']);
        self::assertSame($coverage->missing, $report['missingEntries']);
        self::assertSame(0, $tester->run(['command' => 'registry:info']));
        self::assertStringContainsString('handledEntries ' . $coverage->handled, $tester->getDisplay());
    }

    public function testRedirectPreviews(): void
    {
        $tester = $this->tester();
        $options = ['--config' => $this->path, '--format' => 'json'];
        file_put_contents($this->path, '{"endpoints":{}}');
        self::assertSame(0, $tester->run(['command' => 'config:upgrade'] + $options));
        foreach (['caldav', 'carddav', 'change-password'] as $id) {
            self::assertStringContainsString('"' . $id . '"', $tester->getDisplay());
        }

        $options['id'] = 'carddav';
        self::assertSame(2, $tester->run(['command' => 'enable'] + $options));
        self::assertSame(2, $tester->run(['command' => 'configure', '--settings' => '{"location":"//bad"}'] + $options));
        self::assertSame(0, $tester->run(['command' => 'configure', '--settings' => '{"location":"/dav"}'] + $options));
        self::assertStringContainsString('"mode":"redirect"', $tester->getDisplay());
        self::assertSame('{"endpoints":{}}', file_get_contents($this->path));
        file_put_contents($this->path, '{"endpoints":{"carddav":{"location":"/dav","enabled":false}}}');
        self::assertSame(0, $tester->run(['command' => 'enable'] + $options));
        self::assertStringContainsString('"value":true', $tester->getDisplay());
        file_put_contents($this->path, '{"endpoints":{"carddav":{"mode":"redirect","location":"/dav","enabled":true}}}');
        self::assertSame(0, $tester->run(['command' => 'disable'] + $options));
        self::assertStringContainsString('"value":false', $tester->getDisplay());
    }

    public function testInspectionChecksFirstRedirectWithoutVisitingTarget(): void
    {
        file_put_contents($this->path, '{"endpoints":{"caldav":{"enabled":true,"mode":"redirect","location":"/dav"}}}');
        $args = ['command' => 'inspect', 'origin' => 'https://example.com', '--config' => $this->path, '--format' => 'json'];
        foreach ([
            [307, ['/dav'], 'ok'],
            [307, ['https://example.com/dav'], 'ok'],
            [307, ['/dav', '/dav'], 'location_mismatch'],
            [307, ['https://other.example/dav'], 'location_mismatch'],
            [302, ['/dav'], 'unexpected_status'],
        ] as [$status, $locations, $result]) {
            $tester = $this->tester(new Inspector(
                static fn(): array => ['93.184.216.34'],
                static function (string $url) use ($status, $locations): Response {
                    self::assertSame('https://example.com/.well-known/caldav', $url);

                    return new Response($status, ['location' => $locations, 'cache-control' => ['no-cache']], '');
                },
            ));
            self::assertSame($result === 'ok' ? 0 : 1, $tester->run($args));
            self::assertStringContainsString('"result":"' . $result . '"', $tester->getDisplay());
            self::assertStringNotContainsString('acme-challenge', $tester->getDisplay());
            self::assertStringNotContainsString('ashrae', $tester->getDisplay());
            self::assertStringNotContainsString('coap', $tester->getDisplay());
            self::assertStringNotContainsString('brski', $tester->getDisplay());
            self::assertStringNotContainsString('cmp', $tester->getDisplay());
            self::assertStringNotContainsString('cyclic-trigger', $tester->getDisplay());
            self::assertStringNotContainsString('/dots', $tester->getDisplay());
            self::assertStringNotContainsString('/edhoc', $tester->getDisplay());
            self::assertStringNotContainsString('/rd', $tester->getDisplay());
            self::assertStringNotContainsString('/est', $tester->getDisplay());
            self::assertStringNotContainsString('/genid', $tester->getDisplay());
            self::assertStringNotContainsString('/pki-validation', $tester->getDisplay());
            self::assertStringNotContainsString('/ni', $tester->getDisplay());
            self::assertStringNotContainsString('/ohttp-gateway', $tester->getDisplay());
            self::assertStringNotContainsString('/stun-key', $tester->getDisplay());
            self::assertStringNotContainsString('/thread', $tester->getDisplay());
            self::assertStringNotContainsString('/hoba', $tester->getDisplay());
            self::assertStringNotContainsString('/idp-proxy', $tester->getDisplay());
            self::assertStringNotContainsString('/looking-glass', $tester->getDisplay());
            self::assertStringNotContainsString('/masque', $tester->getDisplay());
            self::assertStringNotContainsString('/mercure', $tester->getDisplay());
            self::assertStringNotContainsString('appspecific', $tester->getDisplay());
            self::assertStringNotContainsString('/dav', $tester->getDisplay());
        }
    }

    public function testWireAssessesOnlyTheFinalDocument(): void
    {
        $config = ['endpoints' => ['gpc.json' => ['enabled' => true, 'gpc' => true, 'lastUpdate' => '2026-01-01']]];
        file_put_contents($this->path, json_encode($config, \JSON_THROW_ON_ERROR));
        $plan = PublicationPlan::fromConfiguration(Configuration::fromArray($config), 'https://example.com');
        $path = '.well-known/gpc.json';
        $body = $plan->files[$path]->body;
        $headers = [
            'content-type' => ['application/json'],
            'cache-control' => [$plan->responsePolicies[$path]->successHeaders()['Cache-Control']],
        ];
        $hop = new Response(302, ['location' => ['/private-target']], 'invalid');
        $this->checkInspection($path, [new Response(200, $headers, $body)], 'ok', 'parsed');
        $this->checkInspection($path, [$hop, new Response(200, $headers, $body . ' ')], 'content_mismatch', 'parsed');
        $this->checkInspection($path, [new Response(200, $headers, '{}')], 'content_mismatch', 'parsed', [
            'unknown_gpc_support', 'unknown_gpc_date',
        ]);
        $this->checkInspection($path, [new Response(200, $headers, 'private-body')], 'content_mismatch', 'invalid', ['invalid_json']);
        $this->checkInspection($path, [new Response(200, $headers, str_repeat('[', 33))], 'content_mismatch', 'limit_exceeded', ['depth_limit']);
        $this->checkInspection($path, [new Response(200, ['content-type' => ['text/private']], $body)], 'mime_mismatch', 'unsupported', [
            'unsupported_representation', 'unverified',
        ], ['error.content-type.mismatch']);
        $duplicate = ['content-type' => ['application/json', 'private-value']];
        $this->checkInspection($path, [$hop, new Response(200, $duplicate, $body)], 'mime_mismatch', 'parsed', [], ['error.content-type.duplicate']);
        $this->checkInspection($path, [new Response(200, [], $body)], 'mime_mismatch', 'parsed', [], ['error.content-type.missing']);
        $this->checkInspection($path, [new Response(200, ['content-type' => ['application/json']], $body)], 'cache_control_mismatch', 'parsed');
        foreach ([404, 410] as $status) {
            $this->checkInspection($path, [new Response($status, [], 'invalid')], 'missing_optional', 'not_applicable');
        }
        $this->checkInspection($path, [new Response(500, [], 'invalid')], 'unexpected_status', 'not_applicable');
        $this->checkInspection($path, [null], 'transport_error', 'not_applicable');
    }

    public function testWireRecommendationKeepsSuccessfulDeployment(): void
    {
        $body = 'https://{service}/{application}/{subject}{?assertion}';
        file_put_contents($this->path, json_encode(['endpoints' => [
            'repute-template' => ['enabled' => true, 'templates' => [$body]],
        ]], \JSON_THROW_ON_ERROR));
        $headers = ['content-type' => ['text/plain; charset=utf-8'], 'cache-control' => ['public, max-age=86400']];
        $this->checkInspection('.well-known/repute-template', [new Response(200, $headers, $body)], 'ok', 'parsed', [], ['warning.expires.missing']);
    }

    public function testWireLimitFailsEvenWhenDeploymentMatches(): void
    {
        $body = '{"items":[' . str_repeat('0,', 8191) . '0]}';
        file_put_contents($this->path, json_encode(['endpoints' => [
            'mud' => ['enabled' => true, 'content' => $body, 'mediaType' => 'application/mud+json'],
        ]], \JSON_THROW_ON_ERROR));
        $headers = ['content-type' => ['application/mud+json'], 'cache-control' => ['no-store']];
        $this->checkInspection('.well-known/mud', [new Response(200, $headers, $body)], 'ok', 'limit_exceeded', ['element_limit']);
    }

    public function testWireTextOpaqueAndRedirect(): void
    {
        $line = 'belongto=https://Group.example.org/';
        file_put_contents($this->path, json_encode(['endpoints' => [
            'trust.txt' => ['enabled' => true, 'records' => [$line]],
        ]], \JSON_THROW_ON_ERROR));
        $headers = ['content-type' => ['text/plain; charset=utf-8'], 'cache-control' => ['no-store']];
        $this->checkInspection('.well-known/trust.txt', [new Response(200, $headers, $line . "\n")], 'ok', 'parsed');
        $body = file_get_contents(__DIR__ . '/Fixtures/dnt-policy-1.0.txt');
        self::assertIsString($body);
        file_put_contents($this->path, json_encode(['endpoints' => [
            'dnt-policy.txt' => ['enabled' => true, 'content' => $body],
        ]], \JSON_THROW_ON_ERROR));
        $headers['content-type'] = ['text/plain'];
        $this->checkInspection('.well-known/dnt-policy.txt', [new Response(200, $headers, $body)], 'ok', 'opaque');
        file_put_contents($this->path, '{"endpoints":{"caldav":{"enabled":true,"mode":"redirect","location":"/dav"}}}');
        $redirect = new Response(307, ['location' => ['/dav'], 'cache-control' => ['no-cache']], 'invalid');
        $this->checkInspection('.well-known/caldav', [$redirect], 'ok', 'not_applicable');
    }

    /**
     * @param non-empty-list<Response|null> $responses
     * @param list<string> $codes
     * @param list<string> $headerCodes
     */
    private function checkInspection(string $path, array $responses, string $result, string $outcome, array $codes = [], array $headerCodes = []): void
    {
        $status = $responses[array_key_last($responses)]?->status;
        $row = ['path' => '/' . $path, 'result' => $result, 'status' => $status];
        $args = ['command' => 'inspect', 'origin' => 'https://example.com', '--config' => $this->path];
        if ($result === 'missing_optional') {
            $args['--optional'] = ['gpc.json'];
        }

        foreach (['json', 'text'] as $format) {
            foreach ([false, true] as $wire) {
                $dns = $gets = 0;
                $tester = $this->tester(new Inspector(
                    static function () use (&$dns): array {
                        ++$dns;

                        return ['93.184.216.34'];
                    },
                    static function () use (&$gets, $responses): Response {
                        return $responses[$gets++] ?? throw new InspectionException('transport_error');
                    },
                ));
                $exit = $tester->run($args + ['--format' => $format] + ($wire ? ['--wire' => true] : []));
                if ($wire && !class_exists(ParseContext::class)) {
                    self::assertSame([2, 0, 0], [$exit, $dns, $gets]);
                    self::assertSame("The --wire option requires Core with the Wire document API.\n", $tester->getDisplay());
                    continue;
                }

                $headers = ['outcome' => $outcome === 'not_applicable' ? 'not_applicable' : 'ok', 'codes' => $headerCodes];
                if ($headerCodes !== []) {
                    $headers['outcome'] = explode('.', $headerCodes[0])[0];
                }
                $expected = $wire ? $row + ['wire' => ['outcome' => $outcome, 'codes' => $codes, 'headers' => $headers]] : $row;
                $json = json_encode([$expected], \JSON_THROW_ON_ERROR | \JSON_UNESCAPED_SLASHES);
                $output = $format === 'json' ? '{"origin":"https://example.com","endpoints":' . $json . '}'
                    : 'origin "https://example.com"' . "\nendpoints " . $json;
                self::assertSame($output . "\n", $tester->getDisplay());
                self::assertSame([\count($responses), \count($responses)], [$dns, $gets]);
                $deploymentOk = \in_array($result, ['ok', 'missing_optional'], true);
                $wireFailed = $wire && \in_array($outcome, ['invalid', 'unsupported', 'limit_exceeded'], true);
                self::assertSame($deploymentOk && !$wireFailed ? 0 : 1, $exit);
            }
        }
    }

    private function tester(?Inspector $inspector = null): ApplicationTester
    {
        $application = new Application();
        $application->setAutoExit(false);
        (new WizardCommands($inspector))->register($application);

        return new ApplicationTester($application);
    }

    /** @param array<string, mixed>|null $fields */
    private function checkFileBytes(
        string $id,
        string $body,
        string $type = 'application/json',
        ?array $fields = null,
        string $cache = 'no-store',
        bool $cors = false,
    ): void {
        $fields ??= ['content' => $body, ...($type === 'text/plain' ? [] : ['mediaType' => $type])];
        file_put_contents($this->path, json_encode(['endpoints' => [$id => [
            'enabled' => true, ...$fields,
        ]]], \JSON_THROW_ON_ERROR));
        $headers = ['content-type' => [$type], 'cache-control' => [$cache]];
        if ($cors) {
            $headers['access-control-allow-origin'] = ['*'];
        }
        foreach ([$body, $body . ' '] as $code => $bytes) {
            $tester = $this->tester(new Inspector(
                static fn(): array => ['93.184.216.34'],
                static fn(): Response => new Response(200, $headers, $bytes),
            ));
            self::assertSame($code, $tester->run([
                'command' => 'inspect', 'origin' => 'https://example.com', '--config' => $this->path,
                '--format' => 'json', '--configured-only' => true,
            ]));
            self::assertStringContainsString($code === 0 ? '"result":"ok"' : '"result":"content_mismatch"', $tester->getDisplay());
        }
    }
}
