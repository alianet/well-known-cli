<?php

declare(strict_types=1);

namespace Alianet\WellKnownCli\Tests;

use Alianet\WellKnownCli\PublishingCommands;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Application;
use Symfony\Component\Console\Tester\CommandTester;

final class PublishingCommandsTest extends TestCase
{
    private string $root;

    protected function setUp(): void
    {
        $this->root = sys_get_temp_dir() . '/well-known-cli-' . bin2hex(random_bytes(8));
        self::assertTrue(mkdir($this->root, 0o700));
        self::assertTrue(mkdir($this->root . '/public'));
        self::assertTrue(mkdir($this->root . '/state'));
    }

    protected function tearDown(): void
    {
        $files = [
            '/public/.well-known/openid-federation',
            '/public/.well-known/did-configuration.json',
            '/public/.well-known/gnap-as-rs',
            '/public/.well-known/private-token-issuer-directory',
            '/public/.well-known/ssf-configuration',
            '/public/.well-known/nfv-oauth-server-configuration',
            '/public/.well-known/uma2-configuration',
            '/public/.well-known/jwt-vc-issuer',
            '/public/.well-known/ashrae',
            '/public/.well-known/coap',
            '/public/.well-known/coap-eap',
            '/public/.well-known/dots',
            '/public/.well-known/edhoc',
            '/public/.well-known/rd',
            '/public/.well-known/est',
            '/public/.well-known/genid',
            '/public/.well-known/ni',
            '/public/.well-known/ohttp-gateway',
            '/public/.well-known/stun-key',
            '/public/.well-known/thread',
            '/public/.well-known/hoba',
            '/public/.well-known/tor-relay/rsa-fingerprint.txt',
            '/public/.well-known/tor-relay/ed25519-master-pubkey.txt',
            '/public/.well-known/open-resource-discovery',
            '/public/.well-known/traffic-advice',
            '/public/.well-known/terraform.json',
            '/public/.well-known/ic-domains',
            '/public/.well-known/csvm',
            '/public/.well-known/repute-template',
            '/public/.well-known/probing.txt',
            '/public/.well-known/trust.txt',
            '/public/.well-known/dnt-policy.txt',
            '/public/.well-known/mud',
            '/public/.well-known/privacy-sandbox-attestations.json',
            '/public/.well-known/related-website-set.json',
            '/public/.well-known/tpcd/grace-period.json',
            '/public/.well-known/http-opportunistic',
            '/public/.well-known/idp-proxy',
            '/public/.well-known/looking-glass',
            '/public/.well-known/masque',
            '/public/.well-known/mercure',
            '/public/.well-known/brski',
            '/public/.well-known/cmp',
            '/public/.well-known/cyclic-trigger',
            '/public/.well-known/acme-challenge/token',
            '/public/.well-known/pki-validation/ca.txt',
            '/public/.well-known/appspecific/com.example',
            '/public/.well-known/gpc.json',
            '/public/.well-known/security.txt',
            '/state/manifest.json',
            '/state/publication.lock',
            '/config.json',
        ];
        foreach ($files as $file) {
            if (!is_file($this->root . $file)) {
                continue;
            }

            unlink($this->root . $file);
        }

        foreach (['/public/.well-known/tor-relay', '/public/.well-known/tpcd', '/public/.well-known/appspecific', '/public/.well-known/acme-challenge', '/public/.well-known/pki-validation', '/public/.well-known', '/public', '/state', ''] as $directory) {
            if (!is_dir($this->root . $directory)) {
                continue;
            }

            rmdir($this->root . $directory);
        }
    }

    public function testOpenIdFederation(): void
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
        $this->checkPublication($id, $fields, $body, 'no-store', 'provisional', 'identity', 'application/entity-statement+jwt');
        $config = $this->configure([$id => ['enabled' => true, 'content' => $body . '.invalid']]);
        [$out, $error, $code] = $this->runCli('render', $id, '--config=' . $config);
        self::assertSame(1, $code);
        self::assertStringNotContainsString($body, $out . $error);
    }

    public function testDidConfiguration(): void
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
        $this->checkPublication($id, $fields, $body, 'no-store', 'provisional', profile: 'identity', mediaType: 'application/json');
        self::assertSame(1, $this->runCli('validate', '--config=' . $this->root . '/config.json', '--origin=https://other.example')[2]);
    }

    public function testGnapAsRs(): void
    {
        $id = 'gnap-as-rs';
        if (\Alianet\WellKnown\Capability\ResourceCatalog::get($id) === null) {
            self::markTestSkipped('Requires Core with GNAP discovery support.');
        }
        $fields = ['grant_request_endpoint' => 'https://example.com/grant'];
        $body = json_encode($fields, \JSON_THROW_ON_ERROR | \JSON_UNESCAPED_SLASHES) . "\n";
        $type = 'application/json';
        $this->checkPublication($id, $fields, $body, 'no-store', profile: 'api', mediaType: $type);
        self::assertSame(1, $this->runCli('validate', '--config=' . $this->root . '/config.json', '--origin=https://other.example')[2]);
    }

    public function testPrivateTokenIssuerDirectory(): void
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
        $this->checkPublication($id, $fields, $body, 'public, max-age=300', profile: 'identity', mediaType: $type);
    }

    public function testSsfConfiguration(): void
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
        $this->checkPublication($id, $fields, $body, 'no-store', 'provisional', profile: 'api', mediaType: 'application/json');
        $config = '--config=' . $this->configure([$id => ['enabled' => true, 'issuer' => 'https://other.example'] + $fields]);
        self::assertSame(1, $this->runCli('validate', $config, '--origin=https://example.com')[2]);
    }

    public function testNfvOAuthServer(): void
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
        $this->checkPublication($id, $fields, $body, 'no-store', profile: 'api', mediaType: 'application/json');
        $config = '--config=' . $this->configure([$id => ['enabled' => true, 'issuer' => 'https://other.example'] + $fields]);
        self::assertSame(1, $this->runCli('validate', $config, '--origin=https://example.com')[2]);
    }

    public function testUma2Configuration(): void
    {
        $id = 'uma2-configuration';
        if (\Alianet\WellKnown\Capability\ResourceCatalog::get($id) === null) {
            self::markTestSkipped('Requires Core with UMA discovery.');
        }
        $fields = [
            'issuer' => 'https://example.com',
            'authorization_endpoint' => 'https://example.com/authorize',
            'token_endpoint' => 'https://example.com/token',
            'claims_interaction_endpoint' => 'https://example.com/claims',
            'response_types_supported' => ['code'],
            'grant_types_supported' => ['authorization_code', 'urn:ietf:params:oauth:grant-type:uma-ticket'],
            'uma_profiles_supported' => ['urn:example:profile'],
        ];
        $body = json_encode($fields, \JSON_THROW_ON_ERROR | \JSON_UNESCAPED_SLASHES) . "\n";
        $this->checkPublication($id, $fields, $body, 'no-store', profile: 'api', mediaType: 'application/json');
        $config = '--config=' . $this->configure([$id => ['enabled' => true, 'issuer' => 'https://other.example'] + $fields]);
        self::assertSame(1, $this->runCli('validate', $config, '--origin=https://example.com')[2]);
    }

    public function testJwtVcIssuer(): void
    {
        if (\Alianet\WellKnown\Capability\ResourceCatalog::get('jwt-vc-issuer') === null) {
            self::markTestSkipped('Requires Core with JWT VC issuer metadata.');
        }
        $fields = ['issuer' => 'https://example.com', 'jwks_uri' => 'https://example.com/keys'];
        $this->checkPublication(
            'jwt-vc-issuer',
            $fields,
            json_encode($fields, \JSON_THROW_ON_ERROR | \JSON_UNESCAPED_SLASHES) . "\n",
            'public, max-age=300',
            profile: 'identity',
            mediaType: 'application/json',
        );
    }

    public function testTpcdFile(): void
    {
        self::assertStringContainsString('/.well-known/tpcd/grace-period.json', $this->runCli('describe', 'tpcd/grace-period.json', '--capability')[0]);
        $this->checkFile('tpcd/grace-period.json', 'deprecated', (string) file_get_contents(__DIR__ . '/grace-period.json'));
    }

    public function testRelatedWebsiteSetFile(): void
    {
        $body = (string) file_get_contents(__DIR__ . '/related-website-set.json');
        $this->checkFile('related-website-set.json', 'deprecated', $body);
    }

    public function testPrivacySandboxFile(): void
    {
        $body = (string) file_get_contents(__DIR__ . '/attestations.json');
        $this->checkFile('privacy-sandbox-attestations.json', 'deprecated', $body . "\r\n");
    }

    public function testReputeTemplate(): void
    {
        $templates = ['https://{service}/{application}/{subject}{?assertion}', 'http://{service}/{application}/{subject}/{assertion}'];
        $this->checkPublication('repute-template', ['templates' => $templates], implode("\r\n", $templates), 'public, max-age=86400');
    }

    public function testTorRelayRsa(): void
    {
        $value = 'A234567890123456789012345678901234567ABC';
        self::assertStringContainsString('/.well-known/tor-relay/rsa-fingerprint.txt', $this->runCli('describe', 'tor-relay/rsa-fingerprint.txt', '--capability')[0]);
        $this->checkPublication('tor-relay/rsa-fingerprint.txt', ['fingerprints' => [$value]], $value . "\n", 'no-store', 'provisional', 'security');
    }

    public function testTorRelayEd25519(): void
    {
        $value = 'yp0fwtp4aa/VMyZJGz8vN7Km3zYet1YBZwqZEk1CwHI';
        self::assertStringContainsString('/.well-known/tor-relay/ed25519-master-pubkey.txt', $this->runCli('describe', 'tor-relay/ed25519-master-pubkey.txt', '--capability')[0]);
        $this->checkPublication('tor-relay/ed25519-master-pubkey.txt', ['publicKeys' => [$value]], $value . "\n", 'no-store', 'provisional', 'security');
    }

    public function testOpenResourceDiscovery(): void
    {
        $this->checkPublication(
            'open-resource-discovery',
            ['openResourceDiscoveryV1' => ['documents' => [['url' => '/ord/apis.json', 'accessStrategies' => [['type' => 'open']]]]]],
            '{"openResourceDiscoveryV1":{"documents":[{"url":"/ord/apis.json","accessStrategies":[{"type":"open"}]}]}}' . "\n",
            'no-store',
            'provisional',
            mediaType: 'application/json; charset=utf-8',
        );
    }

    public function testTrafficAdvice(): void
    {
        $this->checkPublication(
            'traffic-advice',
            ['entries' => [['user_agent' => 'prefetch-proxy', 'fraction' => 0.5]]],
            '[{"user_agent":"prefetch-proxy","fraction":0.5}]' . "\n",
            'public, max-age=1800',
            'provisional',
            mediaType: 'application/trafficadvice+json',
        );
    }

    public function testTerraform(): void
    {
        $this->checkPublication(
            'terraform.json',
            ['services' => ['modules.v1' => '../Modules/v1/']],
            '{"modules.v1":"../Modules/v1/"}' . "\n",
            'no-store',
            'provisional',
            mediaType: 'application/json',
        );
    }

    public function testIcDomains(): void
    {
        $this->checkPublication(
            'ic-domains',
            ['domains' => ['App.example.com', 'www.example.com']],
            "app.example.com\nwww.example.com\n",
            'no-store',
            'provisional',
        );
    }

    public function testCsvm(): void
    {
        $templates = ['{+url}-metadata.json', 'csv-metadata.json'];
        $this->checkPublication('csvm', ['templates' => $templates], implode("\n", $templates), 'no-store');
    }

    public function testProbingTxt(): void
    {
        $id = 'probing.txt';
        $expires = (new DateTimeImmutable('+30 days'))->format(\DATE_ATOM);
        $line = "Contact: mailto:lab@example.com\nExpires: $expires";
        self::assertStringContainsString($id, $this->runCli('init', '--profile=publishing', '--format=json')[0]);
        self::assertStringContainsString('permanent', $this->runCli('describe', $id)[0]);
        $config = '--config=' . $this->configure([$id => ['enabled' => true, 'contact' => ['mailto:lab@example.com'], 'expires' => $expires]]);
        $host = '--origin=https://example.com';
        self::assertSame(0, $this->runCli('validate', $config, $host)[2]);
        self::assertSame([$line . "\n", '', 0], $this->runCli('render', $id, $config));
        self::assertSame(0, $this->publish('generate')[2]);
        self::assertSame($line . "\n", file_get_contents($this->root . '/public/.well-known/' . $id));
        foreach (['nginx', 'apache'] as $server) {
            [$snippet, $errors, $code] = $this->runCli('server-config', $server, $config, $host);
            self::assertSame(0, $code, $errors);
            self::assertStringContainsString('text/plain', $snippet);
        }
    }

    public function testTrustTxt(): void
    {
        $id = 'trust.txt';
        $line = 'member=https://News.example.org/A?x=y';
        self::assertStringContainsString($id, $this->runCli('init', '--profile=publishing', '--format=json')[0]);
        self::assertStringContainsString('provisional', $this->runCli('describe', $id)[0]);
        $config = '--config=' . $this->configure([$id => ['enabled' => true, 'records' => [$line]]]);
        $host = '--origin=https://example.com';
        self::assertSame(0, $this->runCli('validate', $config, $host)[2]);
        self::assertSame([$line . "\n", '', 0], $this->runCli('render', $id, $config));
        self::assertSame(0, $this->publish('generate')[2]);
        self::assertSame($line . "\n", file_get_contents($this->root . '/public/.well-known/' . $id));
        foreach (['nginx', 'apache'] as $server) {
            [$snippet, $errors, $code] = $this->runCli('server-config', $server, $config, $host);
            self::assertSame(0, $code, $errors);
            self::assertStringContainsString('text/plain', $snippet);
        }
        $this->configure([$id => ['enabled' => true, 'records' => ['contact=-----BEGIN PRIVATE KEY-----']]]);
        [$output, $errors, $code] = $this->runCli('render', $id, $config);
        self::assertNotSame(0, $code);
        self::assertStringNotContainsString('PRIVATE KEY', $output . $errors);
    }

    public function testDntPolicy(): void
    {
        $id = 'dnt-policy.txt';
        $body = file_get_contents(__DIR__ . '/Fixtures/dnt-policy-1.0.txt');
        self::assertIsString($body);
        self::assertStringContainsString($id, $this->runCli('init', '--profile=website', '--format=json')[0]);
        self::assertStringContainsString('permanent', $this->runCli('describe', $id)[0]);
        $config = '--config=' . $this->configure([$id => ['enabled' => true, 'content' => $body]]);
        $host = '--origin=https://example.com';
        self::assertSame(0, $this->runCli('validate', $config, $host)[2]);
        self::assertSame([$body, '', 0], $this->runCli('render', $id, $config));
        self::assertSame(0, $this->publish('generate')[2]);
        self::assertSame($body, file_get_contents($this->root . '/public/.well-known/' . $id));
        foreach (['nginx', 'apache'] as $server) {
            [$snippet, $errors, $code] = $this->runCli('server-config', $server, $config, $host);
            self::assertSame(0, $code, $errors);
            self::assertStringContainsString('text/plain', $snippet);
        }
        $this->configure([$id => ['enabled' => true, 'content' => '-----BEGIN PRIVATE KEY-----']]);
        [$output, $errors, $code] = $this->runCli('render', $id, $config);
        self::assertNotSame(0, $code);
        self::assertStringNotContainsString('PRIVATE KEY', $output . $errors);
    }

    public function testMudFile(): void
    {
        $body = "{ \"device\": true }\r\n";
        $this->checkFile('mud', 'obsoleted', $body);
        $config = '--config=' . $this->configure(['mud' => [
            'enabled' => true, 'mediaType' => 'application/mud+json', 'content' => '{"x":"-----BEGIN PRIVATE KEY-----"}',
        ]]);
        [$output, $errors, $code] = $this->runCli('render', 'mud', $config);
        self::assertNotSame(0, $code);
        self::assertStringNotContainsString('PRIVATE KEY', $output . $errors);
    }

    public function testHttpOpportunistic(): void
    {
        $id = 'http-opportunistic';
        $origin = 'http://example.com';
        $path = $this->configure([$id => ['enabled' => true, 'origins' => [$origin]]]);
        $config = '--config=' . $path;
        $host = '--origin=' . $origin;
        self::assertStringContainsString('obsoleted', $this->runCli('describe', $id)[0]);
        foreach (['strict', 'development', 'testing'] as $profile) {
            [$output, $errors, $code] = $this->runCli('validate', $config, $host, '--validation-profile=' . $profile);
            self::assertSame(0, $code, $errors);
            self::assertStringContainsString('deprecated_registration', $output . $errors);
        }
        self::assertSame(1, $this->runCli('validate', $config, $host, '--strict')[2]);
        self::assertSame(1, $this->runCli('validate', $config, '--origin=http://other.example')[2]);
        [$body, $errors, $code] = $this->runCli('render', $id, $config);
        self::assertSame(0, $code, $errors);
        self::assertSame("[\"http://example.com\"]\n", $body);
        $output = $this->root . '/public';
        self::assertSame(0, $this->runCli('generate', $config, $host, '--output=' . $output, '--state-dir=' . $this->root . '/state')[2]);
        self::assertSame($body, file_get_contents($output . '/.well-known/' . $id));
        foreach (['apache', 'nginx'] as $server) {
            [$snippet, $errors, $code] = $this->runCli('server-config', $server, $config, $host);
            self::assertSame(0, $code, $errors);
            $uri = '/.well-known/' . $id;
            self::assertStringContainsString($server === 'apache' ? preg_quote($uri) : $uri, $snippet);
            self::assertStringContainsString('application/json', $snippet);
            self::assertStringContainsString('max-age=300', $snippet);
        }
        [, $errors, $code] = $this->runCli('inspect', $origin, $config, '--configured-only');
        self::assertSame(2, $code);
        self::assertStringContainsString('HTTPS inspection cannot verify http-opportunistic', $errors);
    }

    public function testValidateReportsCoreWarningsAndStrictFails(): void
    {
        $path = $this->configure(['security.txt' => $this->securitySettings()]);
        $application = new Application();
        (new PublishingCommands())->register($application);
        $tester = new CommandTester($application->find('validate'));
        self::assertSame(0, $tester->execute(['--config' => $path], ['capture_stderr_separately' => true]));
        self::assertSame('', $tester->getDisplay());
        self::assertStringContainsString('expiry_too_far', $tester->getErrorOutput());
        self::assertSame(
            1,
            $tester->execute(['--config' => $path, '--strict' => true], ['capture_stderr_separately' => true]),
        );
    }

    public function testExpiredConfigurationAndStaticRotationPreserveOwnership(): void
    {
        $settings = $this->securitySettings();
        $path = $this->configure(['security.txt' => ['expires' => '2000-01-01T00:00:00Z'] + $settings]);
        [, $errors, $code] = $this->runCli('validate', '--config=' . $path);
        self::assertSame(1, $code);
        self::assertStringContainsString('expired', $errors);
        [$output, , $code] = $this->runCli('doctor', '--config=' . $path, '--origin=https://example.com', '--format=json');
        self::assertSame(1, $code);
        self::assertStringContainsString('"expired"', $output);
        [, $errors, $code] = $this->publish('status');
        self::assertSame(1, $code);
        self::assertStringContainsString('has expired', $errors);
        self::assertFileDoesNotExist($this->root . '/state/manifest.json');

        $this->configure(['security.txt' => $settings]);
        self::assertSame(0, $this->publish('generate')[2]);
        $file = $this->root . '/public/.well-known/security.txt';
        $original = file_get_contents($file);
        $this->configure(['security.txt' => ['expires' => '2099-01-01T00:00:00Z'] + $settings]);
        self::assertSame(["update .well-known/security.txt\n", '', 0], $this->publish('status'));
        self::assertSame($original, file_get_contents($file));

        file_put_contents($file, 'operator-owned replacement');
        self::assertSame(1, $this->publish('generate')[2]);
        self::assertSame('operator-owned replacement', file_get_contents($file));
    }

    public function testValidationProfileReportsAcceptanceIndependently(): void
    {
        $path = $this->configure(['gpc.json' => ['enabled' => true, 'gpc' => true, 'lastUpdate' => '2026-01-01']]);
        $options = ['validate', '--config=' . $path, '--origin=http://localhost:8085'];
        [, $errors, $code] = $this->runCli(...$options);
        self::assertSame(1, $code);
        self::assertStringContainsString('Environment acceptance (strict): rejected', $errors);

        [, $errors, $code] = $this->runCli(...[...$options, '--validation-profile=development']);
        self::assertSame(0, $code);
        self::assertStringContainsString('warning gpc.json', $errors);
        self::assertStringContainsString('Document validity: valid', $errors);
        self::assertStringContainsString('Environment acceptance (development): accepted', $errors);
        self::assertStringContainsString('Standards compliance: failed local checks', $errors);
        self::assertStringContainsString('Production readiness: unverified', $errors);
        self::assertSame(1, $this->runCli(...[...$options, '--validation-profile=testing', '--strict'])[2]);
        self::assertSame(2, $this->runCli(...[...$options, '--validation-profile=unknown'])[2]);
    }

    public function testOAuthLocalPreviewPreservesTheConfiguredResource(): void
    {
        $resource = 'http://localhost:80';
        $id = 'oauth-protected-resource';
        $path = $this->configure([$id => ['enabled' => true, 'resource' => $resource]]);
        $options = ['validate', '--config=' . $path, '--origin=http://localhost'];
        self::assertSame(1, $this->runCli(...$options)[2]);

        [, $errors, $code] = $this->runCli(...[...$options, '--validation-profile=testing']);
        self::assertSame(0, $code);
        self::assertStringContainsString('warning ' . $id, $errors);
        self::assertStringContainsString('Standards compliance: failed local checks', $errors);

        [$body, $errors, $code] = $this->runCli('render', $id, '--config=' . $path, '--validation-profile=testing');
        self::assertSame(0, $code, $errors);
        self::assertSame('{"resource":"' . $resource . '"}' . "\n", $body);
    }

    public function testValidateAndDoctorDistinguishFieldStaticAndDynamicChecks(): void
    {
        $id = 'oauth-protected-resource';
        $origin = 'https://example.com';
        $path = $this->configure([$id => ['enabled' => true, 'resource' => $origin . '/Tenant/']]);
        $config = '--config=' . $path;
        self::assertSame(0, $this->runCli('validate', $config)[2]);
        [, $errors, $code] = $this->runCli('validate', $config, '--origin=' . $origin);
        self::assertSame(1, $code);
        self::assertStringContainsString('Document validity: valid', $errors);
        self::assertStringContainsString('unsupported_static_path', $errors);
        self::assertSame(0, $this->runCli('validate', $config, '--origin=' . $origin, '--mode=dynamic')[2]);

        [$body, , $code] = $this->runCli('doctor', $config, '--origin=' . $origin, '--format=json');
        self::assertSame(1, $code);
        self::assertStringContainsString('"publication":"unsupported"', $body);
        self::assertStringContainsString('unsupported_static_path', $body);
        [$body, , $code] = $this->runCli('doctor', $config, '--origin=' . $origin, '--mode=dynamic', '--format=json');
        self::assertSame(0, $code);
        self::assertStringContainsString('"deploymentReadiness":"not_evaluated"', $body);

        [, $errors, $code] = $this->runCli(
            'generate',
            $config,
            '--origin=' . $origin,
            '--dry-run',
            '--output=' . $this->root . '/public',
            '--state-dir=' . $this->root . '/state',
        );
        self::assertSame(2, $code);
        self::assertStringContainsString('error oauth-protected-resource resource unsupported_static_path', $errors);
        self::assertFileDoesNotExist($this->root . '/state/manifest.json');
    }

    public function testGenerateUsesExplicitPublicationProfile(): void
    {
        $path = $this->configure(['gpc.json' => ['enabled' => true, 'gpc' => true, 'lastUpdate' => '2026-01-01']]);
        $options = [
            'generate', '--config=' . $path, '--origin=http://localhost:8085',
            '--output=' . $this->root . '/public', '--state-dir=' . $this->root . '/state', '--dry-run',
        ];
        self::assertSame(1, $this->runCli(...$options)[2]);
        self::assertSame(
            ["create .well-known/gpc.json\n", '', 0],
            $this->runCli(...[...$options, '--validation-profile=testing']),
        );
    }

    public function testRenderMatchesPublishedBytesAndPreviewsDoNotWrite(): void
    {
        $config = $this->configure(['gpc.json' => ['enabled' => true, 'gpc' => true, 'lastUpdate' => '2026-01-01']]);
        [$body, $errors, $code] = $this->runCli('render', 'gpc.json', '--config=' . $config);
        self::assertSame(0, $code, $errors);
        self::assertJson($body);

        self::assertSame(["create .well-known/gpc.json\n", '', 0], $this->publish('generate', '--dry-run'));
        [$diff, $errors, $code] = $this->publish('generate', '--diff');
        self::assertSame(0, $code, $errors);
        self::assertStringContainsString('desired=' . hash('sha256', $body), $diff);
        self::assertSame(["create .well-known/gpc.json\n", '', 1], $this->publish('generate', '--check'));
        self::assertSame(["create .well-known/gpc.json\n", '', 0], $this->publish('status'));
        self::assertFileDoesNotExist($this->root . '/state/manifest.json');
        self::assertFileDoesNotExist($this->root . '/state/publication.lock');
        self::assertDirectoryDoesNotExist($this->root . '/public/.well-known');

        self::assertSame(["create .well-known/gpc.json\n", '', 0], $this->publish('generate'));
        self::assertSame($body, file_get_contents($this->root . '/public/.well-known/gpc.json'));
        self::assertSame(['', '', 0], $this->publish('generate', '--check'));
    }

    public function testOnlyAndCleanPreserveOtherFiles(): void
    {
        $gpc = ['enabled' => true, 'gpc' => true, 'lastUpdate' => '2026-01-01'];
        $this->configure(['gpc.json' => $gpc, 'security.txt' => $this->securitySettings()]);
        self::assertSame(["create .well-known/gpc.json\n", '', 0], $this->publish('generate', '--only=gpc.json'));
        self::assertSame(['', '', 0], $this->publish('generate', '--only=gpc.json', '--check'));
        self::assertSame(
            ["create .well-known/security.txt\n", '', 0],
            $this->publish('generate', '--only=security.txt', '--only=gpc.json'),
        );
        self::assertSame(['', '', 0], $this->publish('generate', '--only=security.txt', '--check'));

        $public = $this->root . '/public/.well-known';
        $manifest = $this->root . '/state/manifest.json';
        self::assertTrue(mkdir($public . '/acme-challenge'));
        self::assertTrue(mkdir($public . '/pki-validation'));
        self::assertTrue(mkdir($public . '/appspecific'));
        file_put_contents($public . '/ashrae', 'external');
        file_put_contents($public . '/coap', 'external');
        file_put_contents($public . '/coap-eap', 'external');
        file_put_contents($public . '/dots', 'external');
        file_put_contents($public . '/edhoc', 'external');
        file_put_contents($public . '/rd', 'external');
        file_put_contents($public . '/est', 'external');
        file_put_contents($public . '/genid', 'external');
        file_put_contents($public . '/ni', 'external');
        file_put_contents($public . '/ohttp-gateway', 'external');
        file_put_contents($public . '/stun-key', 'external');
        file_put_contents($public . '/thread', 'external');
        file_put_contents($public . '/hoba', 'external');
        file_put_contents($public . '/idp-proxy', 'external');
        file_put_contents($public . '/looking-glass', 'external');
        file_put_contents($public . '/masque', 'external');
        file_put_contents($public . '/mercure', 'external');
        file_put_contents($public . '/brski', 'external');
        file_put_contents($public . '/cmp', 'external');
        file_put_contents($public . '/cyclic-trigger', 'external');
        file_put_contents($public . '/appspecific/com.example', 'owned');
        file_put_contents($public . '/acme-challenge/token', 'external');
        file_put_contents($public . '/pki-validation/ca.txt', 'external');
        $this->configure(['gpc.json' => $gpc]);
        $before = file_get_contents($manifest);
        self::assertSame(["remove .well-known/security.txt\n", '', 0], $this->publish('status'));
        self::assertSame(["remove .well-known/security.txt\n", '', 1], $this->publish('generate', '--check'));
        self::assertSame(['', '', 0], $this->publish('generate', '--only=gpc.json', '--diff'));
        $securityBody = file_get_contents($public . '/security.txt');
        self::assertIsString($securityBody);
        self::assertSame(["remove .well-known/security.txt\n", '', 0], $this->publish('clean', '--dry-run'));
        self::assertSame($before, file_get_contents($manifest));
        self::assertFileExists($public . '/security.txt');
        file_put_contents($public . '/security.txt', 'modified');
        self::assertSame(2, $this->publish('generate', '--force')[2]);
        [$output, $errors, $code] = $this->publish('clean');
        self::assertSame(1, $code);
        self::assertSame('', $output);
        self::assertStringContainsString('conflict .well-known/security.txt', $errors);
        self::assertSame('modified', file_get_contents($public . '/security.txt'));
        self::assertSame($before, file_get_contents($manifest));
        self::assertSame('external', file_get_contents($public . '/acme-challenge/token'));
        self::assertSame('external', file_get_contents($public . '/pki-validation/ca.txt'));
        self::assertSame('owned', file_get_contents($public . '/appspecific/com.example'));

        file_put_contents($public . '/security.txt', $securityBody);
        self::assertSame(["remove .well-known/security.txt\n", '', 0], $this->publish('clean'));
        self::assertFileDoesNotExist($public . '/security.txt');
        self::assertFileExists($public . '/gpc.json');
        self::assertSame('external', file_get_contents($public . '/ashrae'));
        self::assertSame('external', file_get_contents($public . '/coap'));
        self::assertSame('external', file_get_contents($public . '/coap-eap'));
        self::assertSame('external', file_get_contents($public . '/dots'));
        self::assertSame('external', file_get_contents($public . '/edhoc'));
        self::assertSame('external', file_get_contents($public . '/rd'));
        self::assertSame('external', file_get_contents($public . '/est'));
        self::assertSame('external', file_get_contents($public . '/genid'));
        self::assertSame('external', file_get_contents($public . '/ni'));
        self::assertSame('external', file_get_contents($public . '/ohttp-gateway'));
        self::assertSame('external', file_get_contents($public . '/stun-key'));
        self::assertSame('external', file_get_contents($public . '/thread'));
        self::assertSame('external', file_get_contents($public . '/hoba'));
        self::assertSame('external', file_get_contents($public . '/idp-proxy'));
        self::assertSame('external', file_get_contents($public . '/looking-glass'));
        self::assertSame('external', file_get_contents($public . '/masque'));
        self::assertSame('external', file_get_contents($public . '/mercure'));
        self::assertSame('external', file_get_contents($public . '/brski'));
        self::assertSame('external', file_get_contents($public . '/cmp'));
        self::assertSame('external', file_get_contents($public . '/cyclic-trigger'));
        self::assertSame('external', file_get_contents($public . '/acme-challenge/token'));
        self::assertSame('external', file_get_contents($public . '/pki-validation/ca.txt'));
        self::assertSame('owned', file_get_contents($public . '/appspecific/com.example'));
    }

    public function testInvalidDocumentsAndUnsupportedForceFailWithoutPublishing(): void
    {
        $config = $this->configure(['gpc.json' => ['enabled' => true]]);
        foreach ([['validate'], ['render', 'gpc.json']] as $arguments) {
            [$output, $errors, $code] = $this->runCli(...[...$arguments, '--config=' . $config]);
            self::assertSame('', $output);
            self::assertNotSame('', $errors);
            self::assertSame(1, $code);
        }

        foreach (['--only=missing', '--force'] as $option) {
            [$output, $errors, $code] = $this->publish('generate', $option);
            self::assertSame('', $output);
            self::assertStringContainsString(explode('=', $option)[0], $errors);
            self::assertSame(2, $code);
        }

        self::assertSame(2, $this->runCli('validate', '--config=' . $config . '.missing')[2]);
        self::assertDirectoryDoesNotExist($this->root . '/public/.well-known');
        self::assertFileDoesNotExist($this->root . '/state/publication.lock');
    }

    /** @param array<string, mixed> $fields */
    private function checkPublication(string $id, array $fields, string $body, string $cache, string $status = 'permanent', string $profile = 'publishing', string $mediaType = 'text/plain'): void
    {
        [$json] = $this->runCli('init', '--profile=' . $profile, '--format=json');
        $init = json_decode($json, true, flags: \JSON_THROW_ON_ERROR);
        self::assertIsArray($init);
        self::assertIsArray($init['endpoints']);
        self::assertIsArray($init['endpoints'][$id]);
        self::assertFalse($init['endpoints'][$id]['enabled']);
        self::assertStringContainsString($status, $this->runCli('describe', explode('/', $id)[0])[0]);
        $config = '--config=' . $this->configure([$id => ['enabled' => true, ...$fields]]);
        $host = '--origin=https://example.com';
        self::assertSame(0, $this->runCli('validate', $config, $host)[2]);
        self::assertSame([$body, '', 0], $this->runCli('render', $id, $config));
        self::assertSame(0, $this->publish('generate')[2]);
        self::assertSame($body, file_get_contents($this->root . '/public/.well-known/' . $id));
        foreach (['nginx', 'apache'] as $server) {
            [$snippet, $errors, $code] = $this->runCli('server-config', $server, $config, $host);
            self::assertSame(0, $code, $errors);
            self::assertStringContainsString($mediaType, $snippet);
            self::assertStringContainsString($cache, $snippet);
        }
    }

    /** @return array{enabled: true, contact: list<string>, expires: string} */
    private function securitySettings(): array
    {
        return [
            'enabled' => true,
            'contact' => ['mailto:security@example.com'],
            'expires' => (new DateTimeImmutable('+2 years'))->format(\DATE_ATOM),
        ];
    }

    /** @param array<string, array<string, mixed>> $endpoints */
    private function configure(array $endpoints): string
    {
        $path = $this->root . '/config.json';
        file_put_contents($path, json_encode(['endpoints' => $endpoints], \JSON_THROW_ON_ERROR));

        return $path;
    }

    /** @return array{string, string, int} */
    private function publish(string $command, string ...$options): array
    {
        return $this->runCli(
            $command,
            '--config=' . $this->root . '/config.json',
            '--origin=https://example.com',
            '--output=' . $this->root . '/public',
            '--state-dir=' . $this->root . '/state',
            ...array_values($options),
        );
    }

    /** @return array{string, string, int} */
    private function runCli(string ...$arguments): array
    {
        $process = proc_open(
            [\PHP_BINARY, \dirname(__DIR__) . '/bin/well-known', ...array_values($arguments)],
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

    private function checkFile(string $id, string $status, string $body): void
    {
        $config = '--config=' . $this->configure([$id => [
            'enabled' => true, 'mediaType' => 'application/json', 'content' => $body,
        ]]);
        $host = '--origin=https://example.com';
        self::assertStringContainsString($status, $this->runCli('describe', explode('/', $id)[0])[0]);
        [$output, $errors, $code] = $this->runCli('validate', $config, $host);
        self::assertSame(0, $code, $errors);
        self::assertStringContainsString('deprecated_registration', $output . $errors);
        self::assertSame(1, $this->runCli('validate', $config, $host, '--strict')[2]);
        self::assertSame($body, $this->runCli('render', $id, $config)[0]);
        $root = $this->root . '/public';
        self::assertSame(0, $this->runCli('generate', $config, $host, '--output=' . $root, '--state-dir=' . $this->root . '/state')[2]);
        self::assertSame($body, file_get_contents($root . '/.well-known/' . $id));
        foreach (['apache', 'nginx'] as $server) {
            [$snippet, $errors, $code] = $this->runCli('server-config', $server, $config, $host);
            self::assertSame(0, $code, $errors);
            self::assertStringContainsString('application/json', $snippet);
            $uri = '/.well-known/' . $id;
            self::assertStringContainsString($server === 'apache' ? preg_quote($uri) : $uri, $snippet);
        }
    }
}
