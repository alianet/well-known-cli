<?php

declare(strict_types=1);

namespace Alianet\WellKnownCli\Tests;

use Alianet\WellKnown\Capability\ResourceCatalog;
use Alianet\WellKnown\Http\Genid;
use Alianet\WellKnown\Http\Ni;
use Alianet\WellKnown\Http\PkiValidation;
use Alianet\WellKnown\Registry\Registry;
use Alianet\WellKnownCli\Profile;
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

    public function testResourceCoverage(): void
    {
        $profiles = [];
        foreach (Profile::cases() as $profile) {
            array_push($profiles, ...array_column($profile->definitions(), 'value'));
        }

        $template = $this->runCli('init', '--full', '--format=json')[0];
        $schema = $this->runCli('init', '--full', '--authoring-schema')[0];
        $list = $this->runCli('list')[0];
        foreach (ResourceCatalog::all() as $resource) {
            $id = $resource->id;
            [$output, $errors, $status] = $this->runCli('describe', $id, '--capability', '--format=json');
            self::assertSame(0, $status, $errors);
            $row = json_decode($output, true, flags: \JSON_THROW_ON_ERROR);
            self::assertIsArray($row);
            self::assertSame($resource->implementationLevel, $row['implementationLevel']);
            self::assertSame(array_column($resource->publicationModes(), 'value'), $row['corePublicationModes']);
            self::assertNotEmpty($row['specificationReference']);

            if ($resource->publicationModes() === [] || \in_array($id, ['webfinger', 'acme-challenge', 'appspecific', 'brski', 'cmp', 'cyclic-trigger', 'est', 'genid', 'pki-validation', 'ni', 'ohttp-gateway', 'stun-key', 'hoba', 'idp-proxy', 'looking-glass'], true)) {
                self::assertStringNotContainsString('"' . $id . '"', $template);
                if (\in_array($id, ['webfinger', 'acme-challenge', 'appspecific', 'brski', 'cmp', 'cyclic-trigger', 'est', 'genid', 'pki-validation', 'ni', 'ohttp-gateway', 'stun-key', 'hoba', 'idp-proxy', 'looking-glass'], true)) {
                    self::assertStringContainsString('application provider', $output);
                }

                continue;
            }

            self::assertContains($id, $profiles);
            self::assertStringContainsString('"' . $id . '":', $template);
            self::assertStringContainsString('"' . $id . '":', $schema);
            if ($id === 'jwks.json') {
                continue;
            }

            self::assertStringContainsString($resource->basePath, $list);
        }
    }

    public function testCyclicTriggerDelegation(): void
    {
        $config = sys_get_temp_dir() . '/cyclic-trigger-' . bin2hex(random_bytes(6)) . '.json';
        $services = $config . '.json';
        try {
            file_put_contents($config, '{}');
            file_put_contents($services, '{"cyclic-trigger":"https://backend:8080"}');
            $args = ['--config=' . $config, '--services=' . $services];
            $host = '--origin=https://example.org';
            foreach ([[], ['--capability']] as $options) {
                self::assertStringContainsString('application/json', $this->runCli('describe', 'cyclic-trigger', ...$options)[0]);
            }
            [, $message, $exit] = $this->runCli('validate', $host, ...$args);
            self::assertSame(0, $exit);
            self::assertStringContainsString('accepted', $message);
            foreach (['strict', 'development', 'testing'] as $profile) {
                self::assertSame(0, $this->runCli('validate', '--origin=http://localhost:8080', '--validation-profile=' . $profile, ...$args)[2]);
            }
            foreach (['apache', 'nginx'] as $server) {
                [$out, $error, $exit] = $this->runCli('server-config', $server, $host, ...$args);
                self::assertSame(0, $exit, $error);
                self::assertStringContainsString('/\.well-known/cyclic-trigger/go$', $out);
                self::assertStringNotContainsString('cyclic-trigger(?:/', $out);
                self::assertStringContainsString('https://backend:8080', $out);
            }
            self::assertSame(2, $this->runCli('render', 'cyclic-trigger', '--config=' . $config)[2]);
            $invalidMap = ['upstream' => 'https://backend'];
            foreach ([$invalidMap, 'https://EXAMPLE.org:443', 'https://backend/path', [], "http://backend\n", '-----BEGIN PRIVATE KEY-----'] as $invalid) {
                file_put_contents($services, json_encode(['cyclic-trigger' => $invalid], \JSON_THROW_ON_ERROR));
                [, $error, $exit] = $this->runCli('validate', $host, ...$args);
                self::assertSame(2, $exit);
                self::assertStringNotContainsString('PRIVATE KEY', $error);
            }
        } finally {
            unlink($config);
            unlink($services);
        }
    }

    public function testIdpProxyDelegation(): void
    {
        $config = sys_get_temp_dir() . '/idp-proxy-' . bin2hex(random_bytes(6)) . '.json';
        $services = $config . '.json';
        try {
            file_put_contents($config, '{}');
            file_put_contents($services, '{"idp-proxy":{"upstream":"https://backend:8080","protocols":["","a-1"]}}');
            $args = ['--config=' . $config, '--services=' . $services];
            $host = '--origin=https://example.org';
            foreach ([[], ['--capability']] as $options) {
                self::assertStringContainsString('WebRTC', $this->runCli('describe', 'idp-proxy', ...$options)[0]);
            }
            [, $message, $exit] = $this->runCli('validate', $host, ...$args);
            self::assertSame(0, $exit);
            self::assertStringContainsString('accepted', $message);
            foreach (['strict' => 2, 'development' => 0, 'testing' => 0] as $profile => $expected) {
                self::assertSame($expected, $this->runCli('validate', '--origin=http://localhost:8080', '--validation-profile=' . $profile, ...$args)[2]);
            }
            foreach (['apache', 'nginx'] as $server) {
                [$out, $error, $exit] = $this->runCli('server-config', $server, $host, ...$args);
                self::assertSame(0, $exit, $error);
                foreach (['', 'a-1'] as $operation) {
                    self::assertStringContainsString('/\.well-known/idp-proxy/' . $operation . '$', $out);
                }
                self::assertStringNotContainsString('idp-proxy(?:/', $out);
                self::assertStringContainsString('https://backend:8080', $out);
            }
            self::assertSame(2, $this->runCli('render', 'idp-proxy', '--config=' . $config)[2]);
            foreach ([['upstream' => 'https://backend', 'protocols' => ['x%2Fy']], ['upstream' => 'https://backend', 'protocols' => null], 'http://backend', 'https://EXAMPLE.org:443', 'https://backend/path', [], "http://backend\n", '-----BEGIN PRIVATE KEY-----'] as $invalid) {
                file_put_contents($services, json_encode(['idp-proxy' => $invalid], \JSON_THROW_ON_ERROR));
                [, $error, $exit] = $this->runCli('validate', $host, ...$args);
                self::assertSame(2, $exit);
                self::assertStringNotContainsString('PRIVATE KEY', $error);
            }
        } finally {
            unlink($config);
            unlink($services);
        }
    }

    public function testHobaDelegation(): void
    {
        $config = sys_get_temp_dir() . '/hoba-' . bin2hex(random_bytes(6)) . '.json';
        $services = $config . '.json';
        try {
            file_put_contents($config, '{}');
            file_put_contents($services, '{"hoba":"https://backend:8080"}');
            $args = ['--config=' . $config, '--services=' . $services];
            $host = '--origin=https://example.org';
            foreach ([[], ['--capability']] as $options) {
                self::assertStringContainsString('getchal', $this->runCli('describe', 'hoba', ...$options)[0]);
            }
            [, $message, $exit] = $this->runCli('validate', $host, ...$args);
            self::assertSame(0, $exit);
            self::assertStringContainsString('accepted', $message);
            foreach (['strict' => 2, 'development' => 0, 'testing' => 0] as $profile => $expected) {
                self::assertSame($expected, $this->runCli('validate', '--origin=http://localhost:8080', '--validation-profile=' . $profile, ...$args)[2]);
            }
            foreach (['apache', 'nginx'] as $server) {
                [$out, $error, $exit] = $this->runCli('server-config', $server, $host, ...$args);
                self::assertSame(0, $exit, $error);
                foreach (['register', 'logout', 'getchal'] as $operation) {
                    self::assertStringContainsString('/\.well-known/hoba/' . $operation . '$', $out);
                }
                self::assertStringNotContainsString('hoba(?:/', $out);
                self::assertStringContainsString('https://backend:8080', $out);
            }
            self::assertSame(2, $this->runCli('render', 'hoba', '--config=' . $config)[2]);
            foreach (['http://backend', 'https://EXAMPLE.org:443', 'https://backend/path', [], "http://backend\n", '-----BEGIN PRIVATE KEY-----'] as $invalid) {
                file_put_contents($services, json_encode(['hoba' => $invalid], \JSON_THROW_ON_ERROR));
                [, $error, $exit] = $this->runCli('validate', $host, ...$args);
                self::assertSame(2, $exit);
                self::assertStringNotContainsString('PRIVATE KEY', $error);
            }
        } finally {
            unlink($config);
            unlink($services);
        }
    }

    public function testMercureDelegation(): void
    {
        $config = sys_get_temp_dir() . '/mercure-' . bin2hex(random_bytes(6)) . '.json';
        $services = $config . '.json';
        try {
            file_put_contents($config, '{}');
            file_put_contents($services, '{"mercure":"https://backend:8080"}');
            $args = ['--config=' . $config, '--services=' . $services];
            $host = '--origin=https://example.org';
            foreach ([[], ['--capability']] as $options) {
                self::assertStringContainsString('text/event-stream', $this->runCli('describe', 'mercure', ...$options)[0]);
            }
            [, $message, $exit] = $this->runCli('validate', $host, ...$args);
            self::assertSame(0, $exit);
            self::assertStringContainsString('accepted', $message);
            foreach (['strict' => 2, 'development' => 0, 'testing' => 0] as $profile => $expected) {
                self::assertSame($expected, $this->runCli('validate', '--origin=http://localhost:8080', '--validation-profile=' . $profile, ...$args)[2]);
            }
            foreach (['apache', 'nginx'] as $server) {
                [$out, $error, $exit] = $this->runCli('server-config', $server, $host, ...$args);
                self::assertSame(0, $exit, $error);
                self::assertStringNotContainsString('Access-Control-', $out);
                self::assertStringNotContainsString('mercure(?:/', $out);
                $directives = $server === 'nginx'
                    ? ['location = /.well-known/mercure {', 'proxy_buffering off;', 'proxy_cache off;', 'access_log off;']
                    : ['ProxyPassMatch "^(/\.well-known/mercure)$"', 'flushpackets=on', 'CustomLog /dev/stdout "%h %t %m %U %>s %B"'];
                foreach ($directives as $directive) {
                    self::assertStringContainsString($directive, $out);
                }
                self::assertStringContainsString('https://backend:8080', $out);
            }
            self::assertSame(2, $this->runCli('render', 'mercure', '--config=' . $config)[2]);
            foreach (['http://backend', 'https://EXAMPLE.org:443', 'https://backend/path', 'https://backend?authorization=PRIVATE', 'https://PRIVATE@backend', str_repeat('x', 8192), [], "http://backend\n", '-----BEGIN PRIVATE KEY-----'] as $invalid) {
                file_put_contents($services, json_encode(['mercure' => $invalid], \JSON_THROW_ON_ERROR));
                [, $error, $exit] = $this->runCli('validate', $host, ...$args);
                self::assertSame(2, $exit);
                self::assertStringNotContainsString('PRIVATE', $error);
            }
        } finally {
            unlink($config);
            unlink($services);
        }
    }

    public function testMasqueDelegation(): void
    {
        $config = sys_get_temp_dir() . '/masque-' . bin2hex(random_bytes(6)) . '.json';
        $services = $config . '.json';
        try {
            file_put_contents($config, '{}');
            file_put_contents($services, '{"masque":"https://backend:8080"}');
            $args = ['--config=' . $config, '--services=' . $services];
            $host = '--origin=https://example.org';
            foreach ([[], ['--capability']] as $options) {
                self::assertStringContainsString('connect-ip', $this->runCli('describe', 'masque', ...$options)[0]);
            }
            [, $message, $exit] = $this->runCli('validate', $host, ...$args);
            self::assertSame(0, $exit);
            self::assertStringContainsString('accepted', $message);
            foreach (['strict' => 2, 'development' => 0, 'testing' => 0] as $profile => $expected) {
                self::assertSame($expected, $this->runCli('validate', '--origin=http://localhost:8080', '--validation-profile=' . $profile, ...$args)[2]);
            }
            foreach (['apache', 'nginx'] as $server) {
                [$out, $error, $exit] = $this->runCli('server-config', $server, $host, ...$args);
                self::assertSame(0, $exit, $error);
                foreach (['udp', 'ip'] as $operation) {
                    self::assertStringContainsString('/.well-known/masque/' . $operation . '/', $out);
                    self::assertStringContainsString('connect-' . $operation, $out);
                }
                self::assertStringContainsString('https://backend:8080', $out);
            }
            self::assertSame(2, $this->runCli('render', 'masque', '--config=' . $config)[2]);
            foreach (['http://backend', 'https://EXAMPLE.org:443', 'https://backend/path', [], "http://backend\n", '-----BEGIN PRIVATE KEY-----'] as $invalid) {
                file_put_contents($services, json_encode(['masque' => $invalid], \JSON_THROW_ON_ERROR));
                [, $error, $exit] = $this->runCli('validate', $host, ...$args);
                self::assertSame(2, $exit);
                self::assertStringNotContainsString('PRIVATE KEY', $error);
            }
        } finally {
            unlink($config);
            unlink($services);
        }
    }

    public function testLookingGlassDelegation(): void
    {
        $config = sys_get_temp_dir() . '/looking-glass-' . bin2hex(random_bytes(6)) . '.json';
        $services = $config . '.json';
        try {
            file_put_contents($config, '{}');
            file_put_contents($services, '{"looking-glass":"https://backend:8080"}');
            $args = ['--config=' . $config, '--services=' . $services];
            $host = '--origin=https://example.org';
            foreach ([[], ['--capability']] as $options) {
                self::assertStringContainsString('JSend', $this->runCli('describe', 'looking-glass', ...$options)[0]);
            }
            [, $message, $exit] = $this->runCli('validate', $host, ...$args);
            self::assertSame(0, $exit);
            self::assertStringContainsString('accepted', $message);
            foreach (['strict' => 2, 'development' => 0, 'testing' => 0] as $profile => $expected) {
                self::assertSame($expected, $this->runCli('validate', '--origin=http://localhost:8080', '--validation-profile=' . $profile, ...$args)[2]);
            }
            foreach (['apache', 'nginx'] as $server) {
                [$out, $error, $exit] = $this->runCli('server-config', $server, $host, ...$args);
                self::assertSame(0, $exit, $error);
                foreach (['ping', 'traceroute', 'routers', 'cmd', 'show'] as $operation) {
                    self::assertStringContainsString('/\.well-known/looking-glass/(?i:v1)/(?i:' . $operation . ')', $out);
                }
                self::assertStringNotContainsString('looking-glass(?:/', $out);
                self::assertStringContainsString('https://backend:8080', $out);
            }
            self::assertSame(2, $this->runCli('render', 'looking-glass', '--config=' . $config)[2]);
            foreach (['http://backend', 'https://EXAMPLE.org:443', 'https://backend/path', [], "http://backend\n", '-----BEGIN PRIVATE KEY-----'] as $invalid) {
                file_put_contents($services, json_encode(['looking-glass' => $invalid], \JSON_THROW_ON_ERROR));
                [, $error, $exit] = $this->runCli('validate', $host, ...$args);
                self::assertSame(2, $exit);
                self::assertStringNotContainsString('PRIVATE KEY', $error);
            }
        } finally {
            unlink($config);
            unlink($services);
        }
    }

    public function testPkiValidationDelegation(): void
    {
        self::assertStringNotContainsString('pki-validation', $this->runCli('init', '--full', '--format=json')[0]);
        $this->checkLookupDelegation('pki-validation', 'CA proofs', PkiValidation::FILENAME_PATTERN);
    }

    public function testGenidDelegation(): void
    {
        $this->checkLookupDelegation('genid', 'Skolem', Genid::ID_PATTERN);
    }

    public function testNiDelegation(): void
    {
        $this->checkLookupDelegation('ni', 'digest', Ni::pairPattern());
    }

    public function testStunKeyDelegation(): void
    {
        $this->checkLookupDelegation('stun-key', 'mutual TLS', '');
    }

    public function testOhttpGatewayDelegation(): void
    {
        self::assertStringNotContainsString('ohttp-gateway', $this->runCli('init', '--full', '--format=json')[0]);
        $this->checkLookupDelegation('ohttp-gateway', 'message/ohttp-req', '');
    }

    public function testEstDelegation(): void
    {
        $config = sys_get_temp_dir() . '/est-' . bin2hex(random_bytes(6)) . '.json';
        $services = $config . '.json';
        try {
            file_put_contents($config, '{}');
            file_put_contents($services, '{"est":{"upstream":"https://backend:8080","labels":["devices"]}}');
            $args = ['--config=' . $config, '--services=' . $services];
            $host = '--origin=https://example.org';
            foreach ([[], ['--capability']] as $options) {
                self::assertStringContainsString('application/pkcs10', $this->runCli('describe', 'est', ...$options)[0]);
            }
            [, $message, $exit] = $this->runCli('validate', $host, ...$args);
            self::assertSame(0, $exit);
            self::assertStringContainsString('accepted', $message);
            foreach (['strict' => 2, 'development' => 0, 'testing' => 0] as $profile => $expected) {
                self::assertSame($expected, $this->runCli('validate', '--origin=http://localhost:8080', '--validation-profile=' . $profile, ...$args)[2]);
            }
            foreach (['apache', 'nginx'] as $server) {
                [$out, $error, $exit] = $this->runCli('server-config', $server, $host, ...$args);
                self::assertSame(0, $exit, $error);
                self::assertStringContainsString('/\.well-known/est/cacerts$', $out);
                self::assertStringContainsString('/\.well-known/est/devices/simpleenroll$', $out);
                self::assertStringNotContainsString('est(?:/', $out);
                self::assertStringContainsString('https://backend:8080', $out);
            }
            self::assertSame(2, $this->runCli('render', 'est', '--config=' . $config)[2]);
            $invalidMap = ['upstream' => 'https://backend', 'labels' => ['a/../b']];
            foreach ([$invalidMap, ['upstream' => 'https://backend', 'labels' => ['csrattrs']], 'http://backend', 'https://EXAMPLE.org:443', 'https://backend/path', [], "http://backend\n", '-----BEGIN PRIVATE KEY-----'] as $invalid) {
                file_put_contents($services, json_encode(['est' => $invalid], \JSON_THROW_ON_ERROR));
                [, $error, $exit] = $this->runCli('validate', $host, ...$args);
                self::assertSame(2, $exit);
                self::assertStringNotContainsString('PRIVATE KEY', $error);
            }
        } finally {
            unlink($config);
            unlink($services);
        }
    }

    public function testCmpDelegation(): void
    {
        $config = sys_get_temp_dir() . '/cmp-' . bin2hex(random_bytes(6)) . '.json';
        $services = $config . '.json';
        try {
            file_put_contents($config, '{}');
            file_put_contents($services, '{"cmp":{"upstream":"https://backend:8080","profiles":["devices"]}}');
            $args = ['--config=' . $config, '--services=' . $services];
            $host = '--origin=https://example.org';
            foreach ([[], ['--capability']] as $options) {
                self::assertStringContainsString('application/pkixcmp', $this->runCli('describe', 'cmp', ...$options)[0]);
            }
            [, $message, $exit] = $this->runCli('validate', $host, ...$args);
            self::assertSame(0, $exit);
            self::assertStringContainsString('accepted', $message);
            foreach (['strict' => 0, 'development' => 0, 'testing' => 0] as $profile => $expected) {
                self::assertSame($expected, $this->runCli('validate', '--origin=http://localhost:8080', '--validation-profile=' . $profile, ...$args)[2]);
            }
            foreach (['apache', 'nginx'] as $server) {
                [$out, $error, $exit] = $this->runCli('server-config', $server, $host, ...$args);
                self::assertSame(0, $exit, $error);
                self::assertStringContainsString('/\.well-known/cmp$', $out);
                self::assertStringContainsString('/\.well-known/cmp/p/devices/keyupdate$', $out);
                self::assertStringNotContainsString('cmp(?:/', $out);
                self::assertStringContainsString('https://backend:8080', $out);
            }
            self::assertSame(2, $this->runCli('render', 'cmp', '--config=' . $config)[2]);
            $invalidMap = ['upstream' => 'https://backend', 'profiles' => ['a/../b']];
            foreach ([$invalidMap, 'https://EXAMPLE.org:443', 'https://backend/path', [], "http://backend\n", '-----BEGIN PRIVATE KEY-----'] as $invalid) {
                file_put_contents($services, json_encode(['cmp' => $invalid], \JSON_THROW_ON_ERROR));
                [, $error, $exit] = $this->runCli('validate', $host, ...$args);
                self::assertSame(2, $exit);
                self::assertStringNotContainsString('PRIVATE KEY', $error);
            }
        } finally {
            unlink($config);
            unlink($services);
        }
    }

    public function testBrskiDelegation(): void
    {
        $config = sys_get_temp_dir() . '/brski-' . bin2hex(random_bytes(6)) . '.json';
        $services = $config . '.json';
        try {
            file_put_contents($config, '{}');
            file_put_contents($services, '{"brski":"https://backend:8080"}');
            $args = ['--config=' . $config, '--services=' . $services];
            $host = '--origin=https://example.org';
            foreach ([[], ['--capability']] as $options) {
                self::assertStringContainsString('decides vouchers', $this->runCli('describe', 'brski', ...$options)[0]);
            }
            [, $message, $exit] = $this->runCli('validate', $host, ...$args);
            self::assertSame(0, $exit);
            self::assertStringContainsString('accepted', $message);
            foreach (['strict' => 2, 'development' => 0, 'testing' => 0] as $profile => $expected) {
                self::assertSame($expected, $this->runCli('validate', '--origin=http://localhost:8080', '--validation-profile=' . $profile, ...$args)[2]);
            }
            foreach (['apache', 'nginx'] as $server) {
                [$out, $error, $exit] = $this->runCli('server-config', $server, $host, ...$args);
                self::assertSame(0, $exit, $error);
                self::assertStringContainsString('/\.well-known/brski/requestvoucher$', $out);
                self::assertStringContainsString('/\.well-known/brski/wrappedcacerts$', $out);
                self::assertStringNotContainsString('brski(?:/', $out);
                self::assertStringContainsString('https://backend:8080', $out);
            }
            self::assertSame(2, $this->runCli('render', 'brski', '--config=' . $config)[2]);
            foreach (['https://EXAMPLE.org:443', 'https://backend/path', [], "http://backend\n", '-----BEGIN PRIVATE KEY-----'] as $invalid) {
                file_put_contents($services, json_encode(['brski' => $invalid], \JSON_THROW_ON_ERROR));
                [, $error, $exit] = $this->runCli('validate', $host, ...$args);
                self::assertSame(2, $exit);
                self::assertStringNotContainsString('PRIVATE KEY', $error);
            }
        } finally {
            unlink($config);
            unlink($services);
        }
    }

    public function testCoapEapIsDescriptionOnly(): void
    {
        $this->assertDescriptionOnly('coap-eap', 'CoAP POST', 'external CoAP authenticator');
    }

    public function testDotsIsDescriptionOnly(): void
    {
        $this->assertDescriptionOnly('dots', 'DDoS mitigation', 'external CoAP signal channel');
    }

    public function testRdIsDescriptionOnly(): void
    {
        $this->assertDescriptionOnly('rd', '/.well-known/rd{?ep,d,lt,extra-attrs*}', 'excludes HTTP for simple registration');
    }

    public function testEdhocIsDescriptionOnly(): void
    {
        $this->assertDescriptionOnly('edhoc', 'CoAP POST', 'external CoAP service');
    }

    public function testCoapHasNoDocumentMode(): void
    {
        self::assertStringNotContainsString('"coap"', $this->runCli('init', '--full', '--format=json')[0]);
        $config = sys_get_temp_dir() . '/coap-' . bin2hex(random_bytes(6)) . '.json';
        try {
            foreach (['static', 'dynamic'] as $mode) {
                file_put_contents($config, json_encode(['endpoints' => ['coap' => ['enabled' => true, 'mode' => $mode]]], \JSON_THROW_ON_ERROR));
                [, $error, $exit] = $this->runCli('validate', '--config=' . $config);
                self::assertSame(2, $exit);
                self::assertStringContainsString('external WebSocket server', $error);
            }
        } finally {
            unlink($config);
        }
    }

    public function testCoapDelegation(): void
    {
        $config = sys_get_temp_dir() . '/coap-' . bin2hex(random_bytes(6)) . '.json';
        $services = $config . '.json';
        try {
            file_put_contents($config, '{}');
            file_put_contents($services, '{"coap":"http://backend:8080"}');
            $args = ['--config=' . $config, '--services=' . $services];
            $host = '--origin=http://example.org';
            foreach ([[], ['--capability']] as $options) {
                self::assertStringContainsString('Sec-WebSocket-Protocol: coap', $this->runCli('describe', 'coap', ...$options)[0]);
            }
            [, $message, $exit] = $this->runCli('validate', $host, ...$args);
            self::assertSame(0, $exit);
            self::assertStringContainsString('Sec-WebSocket-Protocol: coap', $message);
            foreach (['strict' => 0, 'development' => 0, 'testing' => 0] as $profile => $expected) {
                self::assertSame($expected, $this->runCli('validate', '--origin=http://localhost:8080', '--validation-profile=' . $profile, ...$args)[2]);
            }
            foreach (['apache', 'nginx'] as $server) {
                [$out, $error, $exit] = $this->runCli('server-config', $server, $host, ...$args);
                self::assertSame(0, $exit, $error);
                self::assertStringContainsString($server === 'apache' ? 'upgrade=websocket' : 'proxy_set_header Upgrade $http_upgrade', $out);
                self::assertStringContainsString($server === 'apache' ? '/\.well-known/coap$' : 'location = /.well-known/coap {', $out);
                self::assertStringContainsString('Host "example.org"', $out);
                self::assertStringNotContainsString('coap(?:/', $out);
                self::assertStringContainsString('http://backend:8080', $out);
            }
            self::assertSame(2, $this->runCli('render', 'coap', '--config=' . $config)[2]);
            foreach (['http://EXAMPLE.org:80', 'https://backend/path', [], "http://backend\n", '-----BEGIN PRIVATE KEY-----'] as $invalid) {
                file_put_contents($services, json_encode(['coap' => $invalid], \JSON_THROW_ON_ERROR));
                [, $error, $exit] = $this->runCli('validate', $host, ...$args);
                self::assertSame(2, $exit);
                self::assertStringNotContainsString('PRIVATE KEY', $error);
            }
        } finally {
            unlink($config);
            unlink($services);
        }
    }

    public function testThreadDelegation(): void
    {
        self::assertStringNotContainsString('thread', $this->runCli('init', '--full', '--format=json')[0]);
        $this->checkLookupDelegation('thread', 'format is not validated', '');
    }

    public function testAshraeDelegation(): void
    {
        $config = sys_get_temp_dir() . '/ashrae-' . bin2hex(random_bytes(6)) . '.json';
        $services = $config . '.json';
        try {
            file_put_contents($config, '{}');
            file_put_contents($services, '{"ashrae":"http://backend:8080"}');
            $args = ['--config=' . $config, '--services=' . $services];
            $host = '--origin=http://example.org';
            foreach ([[], ['--capability']] as $options) {
                self::assertStringContainsString('format is not validated', $this->runCli('describe', 'ashrae', ...$options)[0]);
            }
            [, $message, $exit] = $this->runCli('validate', $host, ...$args);
            self::assertSame(0, $exit);
            self::assertStringContainsString('format is not validated', $message);
            foreach (['strict' => 2, 'development' => 0, 'testing' => 0] as $profile => $expected) {
                self::assertSame($expected, $this->runCli('validate', '--origin=http://localhost:8080', '--validation-profile=' . $profile, ...$args)[2]);
            }
            foreach (['apache', 'nginx'] as $server) {
                [$out, $error, $exit] = $this->runCli('server-config', $server, $host, ...$args);
                self::assertSame(0, $exit, $error);
                self::assertStringContainsString('/\.well-known/ashrae$', $out);
                self::assertStringNotContainsString('ashrae(?:/', $out);
                self::assertStringContainsString('http://backend:8080', $out);
            }
            self::assertSame(2, $this->runCli('render', 'ashrae', '--config=' . $config)[2]);
            foreach (['http://EXAMPLE.org:80', 'https://backend/path', [], "http://backend\n", '-----BEGIN PRIVATE KEY-----'] as $invalid) {
                file_put_contents($services, json_encode(['ashrae' => $invalid], \JSON_THROW_ON_ERROR));
                [, $error, $exit] = $this->runCli('validate', $host, ...$args);
                self::assertSame(2, $exit);
                self::assertStringNotContainsString('PRIVATE KEY', $error);
            }
        } finally {
            unlink($config);
            unlink($services);
        }
    }

    public function testAppSpecificDelegation(): void
    {
        $config = sys_get_temp_dir() . '/apps-' . bin2hex(random_bytes(6)) . '.json';
        $services = $config . '.json';
        try {
            file_put_contents($config, '{}');
            file_put_contents($services, '{"appspecific":{"com.example.json":"http://backend:8080","org.example":"https://other.example"}}');
            $args = ['--config=' . $config, '--services=' . $services];
            $host = '--origin=https://example.org';
            self::assertStringContainsString('reverse DNS', $this->runCli('describe', 'appspecific')[0]);
            self::assertSame(0, $this->runCli('validate', $host, ...$args)[2]);
            self::assertSame(1, $this->runCli('validate', '--origin=http://localhost', '--validation-profile=testing', '--strict', ...$args)[2]);
            foreach (['strict' => 2, 'development' => 0, 'testing' => 0] as $profile => $exit) {
                self::assertSame($exit, $this->runCli('validate', '--origin=http://localhost', '--validation-profile=' . $profile, ...$args)[2]);
            }
            foreach (['apache', 'nginx'] as $server) {
                [$out, $error, $exit] = $this->runCli('server-config', $server, $host, ...$args);
                self::assertSame(0, $exit, $error);
                self::assertStringContainsString('appspecific/com\.example\.json$', $out);
                self::assertStringContainsString('appspecific/org\.example$', $out);
                self::assertStringNotContainsString('appspecific(?:/', $out);
                self::assertStringContainsString('http://backend:8080', $out);
            }
            self::assertSame(2, $this->runCli('render', 'appspecific', '--config=' . $config)[2]);
            foreach (['http://backend', [], ['com.example' => 'https://example.org'], ['com.example' => 'http://backend', 'Com.example' => 'http://other'], ['a/b.c' => 'http://backend']] as $invalid) {
                file_put_contents($services, json_encode(['appspecific' => $invalid], \JSON_THROW_ON_ERROR));
                self::assertSame(2, $this->runCli('validate', $host, ...$args)[2]);
                self::assertSame(2, $this->runCli('server-config', 'nginx', $host, ...$args)[2]);
            }
        } finally {
            unlink($config);
            unlink($services);
        }
    }

    public function testAcmeDelegation(): void
    {
        $config = sys_get_temp_dir() . '/acme-' . bin2hex(random_bytes(6)) . '.json';
        $services = $config . '.json';
        try {
            file_put_contents($config, '{}');
            file_put_contents($services, '{"acme-challenge":"http://backend:8080"}');
            $args = ['--config=' . $config, '--origin=http://example.org', '--services=' . $services];
            foreach (['strict', 'development', 'testing'] as $profile) {
                self::assertSame(0, $this->runCli('validate', '--validation-profile=' . $profile, ...$args)[2]);
            }
            foreach (['apache', 'nginx'] as $server) {
                [$out, $error, $exit] = $this->runCli('server-config', $server, ...$args);
                self::assertSame(0, $exit, $error);
                self::assertStringContainsString('acme-challenge/[A-Za-z0-9_-]{22,255}', $out);
                self::assertStringContainsString('http://backend:8080', $out);
                self::assertSame($server === 'nginx', str_contains($out, "{\n    access_log off;"));
            }
            self::assertSame(2, $this->runCli('render', 'acme-challenge', '--config=' . $config)[2]);
            file_put_contents($services, '{"acme-challenge":"http://example.org:80"}');
            self::assertSame(2, $this->runCli('validate', ...$args)[2]);
            file_put_contents($services, '{"acme-challenge":"http://backend/private-token"}');
            [$out, $error, $exit] = $this->runCli('validate', ...$args);
            self::assertSame(2, $exit);
            self::assertStringNotContainsString('private-token', $out . $error);
        } finally {
            unlink($config);
            unlink($services);
        }
    }

    public function testSuffixHintsAndMatrixPaths(): void
    {
        foreach (['jwks.json', 'matrix/client', 'matrix/server'] as $id) {
            [$out, $error, $exit] = $this->runCli('describe', $id);
            self::assertSame(2, $exit);
            self::assertSame('', $out);
            self::assertStringContainsString('describe ' . $id . ' --capability', $error);
        }

        $matrix = json_decode($this->runCli('describe', 'matrix', '--format=json')[0], true, flags: \JSON_THROW_ON_ERROR);
        self::assertIsArray($matrix);
        self::assertSame('L0', $matrix['catalogLevel']);
        self::assertSame('L2', $matrix['implementationLevel']);
        self::assertSame(['static', 'dynamic'], $matrix['corePublicationModes']);
        self::assertSame(['/.well-known/matrix/client', '/.well-known/matrix/server'], $matrix['basePaths']);
    }

    public function testRedirectValidationAndServerOutput(): void
    {
        $file = tempnam(sys_get_temp_dir(), 'wk');
        self::assertIsString($file);
        $config = $file . '.json';
        self::assertTrue(rename($file, $config));
        try {
            $option = '--config=' . $config;
            file_put_contents($config, '{"endpoints":{"caldav":{"enabled":true,"mode":"redirect","location":"/dav"}}}');
            foreach (['doctor', 'validate'] as $command) {
                self::assertSame(0, $this->runCli($command, $option)[2]);
                self::assertSame(0, $this->runCli($command, $option, '--origin=https://example.com')[2]);
                self::assertSame(1, $this->runCli($command, $option, '--origin=http://localhost:8080')[2]);
                foreach (['development', 'testing'] as $profile) {
                    $args = [$command, $option, '--origin=http://localhost:8080', '--validation-profile=' . $profile];
                    self::assertSame(0, $this->runCli(...$args)[2]);
                    self::assertSame(1, $this->runCli(...[...$args, '--strict'])[2]);
                }
            }

            self::assertSame(2, $this->runCli('render', 'caldav', $option)[2]);
            foreach (['apache', 'nginx'] as $server) {
                $args = ['server-config', $server, $option, '--origin=https://example.com'];
                [$out, $error, $exit] = $this->runCli(...$args);
                self::assertSame(0, $exit, $error);
                self::assertStringContainsString('GET|HEAD|OPTIONS|PROPFIND', $out);
                self::assertStringContainsString('307', $out);
                self::assertSame(2, $this->runCli('server-config', $server, $option, '--origin=http://localhost')[2]);
            }

            file_put_contents($config, '{"endpoints":{"caldav":{"enabled":true,"mode":"redirect","location":"/$host"}}}');
            self::assertSame(2, $this->runCli('server-config', 'nginx', $option, '--origin=https://example.com')[2]);
            file_put_contents($config, '{"endpoints":{"webfinger":{"enabled":false}}}');
            self::assertStringContainsString('application service', $this->runCli('validate', $option)[1]);
        } finally {
            unlink($config);
        }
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
            ['endpoints' => [
                'security.txt' => ['enabled' => false],
                'http-opportunistic' => ['enabled' => false],
                'mud' => ['enabled' => false],
                'privacy-sandbox-attestations.json' => ['enabled' => false],
                'related-website-set.json' => ['enabled' => false],
                'tpcd/grace-period.json' => ['enabled' => false],
                'tor-relay/rsa-fingerprint.txt' => ['enabled' => false],
                'tor-relay/ed25519-master-pubkey.txt' => ['enabled' => false],
            ]],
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

    private function checkLookupDelegation(string $id, string $description, string $pattern): void
    {
        $config = sys_get_temp_dir() . '/' . $id . '-' . bin2hex(random_bytes(6)) . '.json';
        $services = $config . '.json';
        try {
            file_put_contents($config, '{}');
            file_put_contents($services, json_encode([$id => 'https://backend:8080'], \JSON_THROW_ON_ERROR));
            $args = ['--config=' . $config, '--services=' . $services];
            $host = '--origin=https://example.org';
            foreach ([[], ['--capability']] as $options) {
                self::assertStringContainsString($description, $this->runCli('describe', $id, ...$options)[0]);
            }
            [, $message, $exit] = $this->runCli('validate', $host, ...$args);
            self::assertSame(0, $exit);
            self::assertStringContainsString('accepted', $message);
            if ($id === 'thread') {
                self::assertStringContainsString('format is not validated', $message);
            }
            foreach (['strict' => \in_array($id, ['ohttp-gateway', 'pki-validation'], true) ? 2 : 0, 'development' => 0, 'testing' => 0] as $profile => $expected) {
                self::assertSame($id === 'stun-key' ? 2 : $expected, $this->runCli('validate', '--origin=http://localhost:8080', '--validation-profile=' . $profile, ...$args)[2]);
            }
            foreach (['apache', 'nginx'] as $server) {
                [$out, $error, $exit] = $this->runCli('server-config', $server, $host, ...$args);
                self::assertSame(0, $exit, $error);
                self::assertStringContainsString('/\.well-known/' . $id . ($pattern === '' ? '' : '/' . $pattern) . '$', $out);
                self::assertStringContainsString('https://backend:8080', $out);
            }
            self::assertSame(2, $this->runCli('render', $id, '--config=' . $config)[2]);
            $invalidTargets = \in_array($id, ['ohttp-gateway', 'stun-key'], true) ? ['http://backend', ['private_key' => '-----BEGIN PRIVATE KEY-----']] : [];
            foreach ([...$invalidTargets, 'https://EXAMPLE.org:443', 'https://backend/path', [], "http://backend\n", '-----BEGIN PRIVATE KEY-----'] as $invalid) {
                file_put_contents($services, json_encode([$id => $invalid], \JSON_THROW_ON_ERROR));
                [, $error, $exit] = $this->runCli('validate', $host, ...$args);
                self::assertSame(2, $exit);
                self::assertStringNotContainsString('PRIVATE KEY', $error);
            }
        } finally {
            unlink($config);
            unlink($services);
        }
    }

    private function assertDescriptionOnly(string $id, string $detail, string $reason): void
    {
        self::assertStringNotContainsString('"' . $id . '"', $this->runCli('init', '--full', '--format=json')[0]);
        foreach ([[], ['--capability']] as $options) {
            self::assertStringContainsString($detail, $this->runCli('describe', $id, ...$options)[0]);
        }
        $config = sys_get_temp_dir() . '/' . $id . '-' . bin2hex(random_bytes(6)) . '.json';
        $services = $config . '.json';
        try {
            file_put_contents($config, '{}');
            file_put_contents($services, json_encode([$id => 'https://backend.example'], \JSON_THROW_ON_ERROR));
            $args = ['--origin=https://example.org', '--config=' . $config, '--services=' . $services];
            foreach (['strict', 'development', 'testing'] as $profile) {
                self::assertSame(2, $this->runCli('validate', '--validation-profile=' . $profile, ...$args)[2]);
            }
            foreach (['apache', 'nginx'] as $server) {
                [$out, $error, $exit] = $this->runCli('server-config', $server, ...$args);
                self::assertSame(2, $exit);
                self::assertSame('', $out);
                self::assertStringContainsString($reason, $error);
            }
            self::assertSame(2, $this->runCli('render', $id, '--config=' . $config)[2]);
            foreach (['static', 'dynamic', 'redirect'] as $mode) {
                $settings = ['enabled' => true, 'mode' => $mode];
                file_put_contents($config, json_encode(['endpoints' => [$id => $settings]], \JSON_THROW_ON_ERROR));
                [, $error, $exit] = $this->runCli('validate', '--config=' . $config);
                self::assertSame(2, $exit);
                self::assertStringContainsString($reason, $error);
            }
        } finally {
            unlink($config);
            unlink($services);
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
