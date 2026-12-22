<?php

declare(strict_types=1);

namespace Alianet\WellKnownCli;

use Alianet\WellKnown\Configuration\RedirectRoute;
use Alianet\WellKnown\Document\RenderedDocument;
use Alianet\WellKnown\Document\Severity;
use Alianet\WellKnown\Document\ValidationProfile;
use Alianet\WellKnown\Http\AcmeChallenge;
use Alianet\WellKnown\Http\AppSpecific;
use Alianet\WellKnown\Http\Ashrae;
use Alianet\WellKnown\Http\Brski;
use Alianet\WellKnown\Http\Cmp;
use Alianet\WellKnown\Http\Coap;
use Alianet\WellKnown\Http\CyclicTrigger;
use Alianet\WellKnown\Http\Est;
use Alianet\WellKnown\Http\Genid;
use Alianet\WellKnown\Http\Hoba;
use Alianet\WellKnown\Http\IdpProxy;
use Alianet\WellKnown\Http\LookingGlass;
use Alianet\WellKnown\Http\Masque;
use Alianet\WellKnown\Http\Mercure;
use Alianet\WellKnown\Http\Ni;
use Alianet\WellKnown\Http\OhttpGateway;
use Alianet\WellKnown\Http\Origin;
use Alianet\WellKnown\Http\PkiValidation;
use Alianet\WellKnown\Http\ResponsePolicy;
use Alianet\WellKnown\Http\ServicePath;
use Alianet\WellKnown\Http\StunKey;
use Alianet\WellKnown\Http\Thread;
use Alianet\WellKnown\StaticPublishing\PublicationPlan;
use InvalidArgumentException;

final class ServerSnippet
{
    private const array OPERATION_SERVICES = ['brski' => Brski::class, 'hoba' => Hoba::class, 'looking-glass' => LookingGlass::class, 'masque' => Masque::class, 'mercure' => Mercure::class, 'ohttp-gateway' => OhttpGateway::class, 'stun-key' => StunKey::class];
    private const string UNSAFE_SEGMENT
        = '(?:\.[^/]*|[^/]*\.(?i:php[0-9]*|phtml|phar|cgi|fcgi|pl|py|rb|sh|asp|aspx|jsp)(?:\.[^/]*)?)(?:/|$)';

    private ValidationProfile $profile = ValidationProfile::Strict;

    /**
     * @param array<string, RedirectRoute> $redirects
     * @param array<string, mixed> $services
     */
    public function __construct(private readonly array $redirects = [], private readonly array $services = []) {}

    public function withProfile(ValidationProfile $profile): self
    {
        $snippet = clone $this;
        $snippet->profile = $profile;

        return $snippet;
    }

    public function render(string $server, PublicationPlan $plan, bool $legacySecurityRedirect = false): string
    {
        $this->validateOptions($server, $plan, $legacySecurityRedirect);
        if ($plan->files + $this->redirects + $this->services === []) {
            return "# No static endpoints are enabled.\n";
        }

        $proxies = $this->proxies($plan->origin);
        $guard = self::protectedPath($proxies);
        $blocks = [
            '# Include in the virtual host for ' . $plan->origin . '.',
            $server === 'apache'
                ? "<LocationMatch \"" . $guard . "\">\n    Require all denied\n</LocationMatch>"
                : "location ~ \"" . $guard . "\" {\n    return 403;\n}",
        ];

        array_push($blocks, ...$this->proxyBlocks($server, $plan->origin, $proxies));

        array_push($blocks, ...$this->fileBlocks($server, $plan));

        foreach ($this->redirects as $path => $redirect) {
            $blocks[] = self::redirect($server, '/' . $path, $redirect, $plan->origin);
        }

        if ($legacySecurityRedirect) {
            array_push($blocks, ...self::legacyRedirect($server, $plan->origin));
        }

        return implode("\n\n", $blocks) . "\n";
    }

    public function validateServices(string $origin): void
    {
        $this->proxies($origin);
    }

    /**
     * @param list<array{ServicePath, Origin}> $proxies
     * @return list<string>
     */
    private function proxyBlocks(string $server, string $origin, array $proxies): array
    {
        $blocks = [];
        foreach ($proxies as [$path, $target]) {
            $blocks[] = self::proxy($server, $path, $target, $origin);
        }

        if (isset($this->services['pki-validation'])) {
            // Prevent unmatched filenames from falling through to the document root.
            $invalid = '^/\.well-known/pki-validation(?:$|/(?!' . PkiValidation::FILENAME_PATTERN . '$))';
            $blocks[] = $server === 'apache'
                ? "RewriteRule \"$invalid\" - [R=404,L]"
                : "location ~ \"$invalid\" { return 404; }";
        }

        return $blocks;
    }

    /** @return list<array{ServicePath, Origin}> */
    private function proxies(string $origin): array
    {
        $proxies = [];
        foreach ($this->services as $suffix => $target) {
            self::requireHttpService($suffix);
            if ($suffix === 'coap') {
                $proxies[] = self::coapProxy($origin, $target);
                continue;
            }
            if ($suffix === 'est' || $suffix === 'idp-proxy') {
                array_push($proxies, ...$this->configuredProxies($origin, $target, $suffix));
                continue;
            }
            if ($suffix === 'cmp') {
                array_push($proxies, ...self::cmpProxies($origin, $target));
                continue;
            }
            if (isset(self::OPERATION_SERVICES[$suffix])) {
                array_push($proxies, ...$this->operationProxies($origin, $target, self::OPERATION_SERVICES[$suffix]));
                continue;
            }
            if ($suffix === 'ashrae') {
                $proxies[] = [$this->ashraePath($origin), self::upstream($target, $origin)];
                continue;
            }
            if ($suffix !== 'appspecific') {
                $proxies[] = [$this->servicePath($suffix, $origin), self::upstream($target, $origin)];
                continue;
            }
            array_push($proxies, ...$this->applicationProxies($origin, $target));
        }

        return $proxies;
    }

    private function servicePath(string $suffix, string $origin): ServicePath
    {
        if ($suffix === 'thread') {
            if (!class_exists(Thread::class)) {
                throw new InvalidArgumentException('Thread delegation requires compatible Core.');
            }

            return Thread::path();
        }
        if ($suffix === 'pki-validation') {
            if (!class_exists(PkiValidation::class)) {
                throw new InvalidArgumentException('PKI validation requires compatible Core.');
            }
            $issue = PkiValidation::originIssue(Origin::fromString($origin), $this->profile);
            if ($issue?->severity === Severity::Error) {
                throw new InvalidArgumentException($issue->message);
            }

            return PkiValidation::path();
        }
        return self::lookupPath($suffix);
    }

    private static function lookupPath(string $suffix): ServicePath
    {
        if ($suffix === 'ni') {
            if (!class_exists(Ni::class)) {
                throw new InvalidArgumentException('NI delegation requires compatible Core.');
            }

            return Ni::path();
        }
        if ($suffix === 'genid') {
            if (!class_exists(Genid::class)) {
                throw new InvalidArgumentException('Genid delegation requires compatible Core.');
            }

            return Genid::path();
        }
        if ($suffix !== 'cyclic-trigger') {
            return new ServicePath($suffix);
        }
        if (!class_exists(CyclicTrigger::class)) {
            throw new InvalidArgumentException('Cyclic trigger delegation requires compatible Core.');
        }

        return CyclicTrigger::path();
    }

    private static function requireHttpService(string $suffix): void
    {
        if (!class_exists(ServicePath::class)) {
            throw new InvalidArgumentException('Expected a supported service suffix.');
        }
        $notice = CoapOnly::notice($suffix);
        if ($notice !== null) {
            throw new InvalidArgumentException($notice);
        }
    }

    /** @return array{ServicePath, Origin} */
    private static function coapProxy(string $origin, mixed $target): array
    {
        if (!class_exists(Coap::class)) {
            throw new InvalidArgumentException('CoAP delegation requires compatible Core.');
        }

        return [Coap::path(), Coap::upstream(Origin::fromString($origin), $target)];
    }

    /** @return list<array{ServicePath, Origin}> */
    private function configuredProxies(string $origin, mixed $target, string $suffix): array
    {
        [$service, $key, $name] = $suffix === 'est'
            ? [Est::class, 'labels', 'EST']
            : [IdpProxy::class, 'protocols', 'IdP proxy'];
        if (!class_exists($service)) {
            throw new InvalidArgumentException($name . ' delegation requires compatible Core.');
        }
        $settings = \is_array($target) ? $target : ['upstream' => $target];
        if (array_diff(array_keys($settings), ['upstream', $key]) !== []) {
            throw new InvalidArgumentException('Unexpected ' . $name . ' service option.');
        }
        $upstream = self::upstream($settings['upstream'] ?? null, $origin);
        $this->checkTransport($origin, $upstream, $service);
        $paths = \array_key_exists($key, $settings) ? $service::paths($settings[$key]) : $service::paths();

        return array_map(static fn(ServicePath $path): array => [$path, $upstream], $paths);
    }

    /** @return list<array{ServicePath, Origin}> */
    private static function cmpProxies(string $origin, mixed $target): array
    {
        if (!class_exists(Cmp::class)) {
            throw new InvalidArgumentException('CMP delegation requires compatible Core.');
        }
        $settings = \is_array($target) ? $target : ['upstream' => $target];
        if (array_diff(array_keys($settings), ['upstream', 'profiles']) !== []) {
            throw new InvalidArgumentException('Unexpected CMP service option.');
        }
        $upstream = self::upstream($settings['upstream'] ?? null, $origin);
        $paths = Cmp::paths(\array_key_exists('profiles', $settings) ? $settings['profiles'] : []);

        return array_map(static fn(ServicePath $path): array => [$path, $upstream], $paths);
    }

    /**
     * @param class-string<Brski|Hoba|LookingGlass|Masque|OhttpGateway|StunKey|Mercure> $service
     * @return list<array{ServicePath, Origin}>
     */
    private function operationProxies(string $origin, mixed $target, string $service): array
    {
        if (!class_exists($service)) {
            throw new InvalidArgumentException(strtoupper((string) array_search($service, self::OPERATION_SERVICES, true)) . ' delegation requires compatible Core.');
        }
        $upstream = self::upstream($target, $origin);
        $this->checkTransport($origin, $upstream, $service);

        return array_map(static fn(ServicePath $path): array => [$path, $upstream], $service::paths());
    }

    /** @param class-string<Est|Brski|Hoba|LookingGlass|Masque|OhttpGateway|StunKey|Mercure|IdpProxy> $service */
    private function checkTransport(string $origin, Origin $upstream, string $service): void
    {
        foreach ([Origin::fromString($origin), $upstream] as $host) {
            $issue = $service::originIssue($host, $this->profile);
            if ($issue?->severity === Severity::Error) {
                throw new InvalidArgumentException($issue->message);
            }
        }
    }

    private function ashraePath(string $origin): ServicePath
    {
        if (!class_exists(Ashrae::class)) {
            throw new InvalidArgumentException('BACnet/WS discovery requires compatible Core.');
        }
        $issue = Ashrae::originIssue(Origin::fromString($origin), $this->profile);
        if ($issue?->severity === Severity::Error) {
            throw new InvalidArgumentException($issue->message);
        }

        return Ashrae::path();
    }

    private static function exact(ServicePath $path): bool
    {
        return $path->segments !== [] || \in_array($path->suffix, ['ashrae', 'cmp', 'coap', 'mercure', 'ohttp-gateway', 'stun-key', 'thread'], true);
    }

    /** @return list<array{ServicePath, Origin}> */
    private function applicationProxies(string $origin, mixed $target): array
    {
        $proxies = [];
        if (!class_exists(AppSpecific::class) || !\is_array($target) || $target === []) {
            throw new InvalidArgumentException('Expected an appspecific name to upstream map and compatible Core.');
        }
        $issue = AppSpecific::originIssue(Origin::fromString($origin), $this->profile);
        if ($issue?->severity === Severity::Error) {
            throw new InvalidArgumentException($issue->message);
        }
        foreach ($target as $name => $address) {
            if (!\is_string($name)) {
                throw new InvalidArgumentException('Expected an application file name.');
            }
            $proxies[] = [AppSpecific::path($name), self::upstream($address, $origin)];
        }

        return $proxies;
    }

    /** @return list<string> */
    private static function reservedSuffixes(): array
    {
        // Older Core releases only support the original external challenge paths.
        return class_exists(ServicePath::class) ? ServicePath::SUFFIXES : ['acme-challenge', 'pki-validation'];
    }

    /** @param list<array{ServicePath, Origin}> $proxies */
    private static function protectedPath(array $proxies = []): string
    {
        // Preserve external challenge handlers. Only exempt additional paths owned by a proxy.
        $proxied = [];
        $exact = '';
        foreach ($proxies as [$path]) {
            if ($path->suffix === 'genid') {
                $exact .= '(?!/\.well-known/genid/' . Genid::ID_PATTERN . '$)';
            } elseif (!self::exact($path)) {
                $proxied[] = $path->suffix;
            } elseif (preg_match('~^' . self::UNSAFE_SEGMENT . '~D', basename($path->template)) === 1) {
                $exact .= '(?!' . str_replace('.', '\\.', $path->template) . '$)';
            }
        }
        $delegated = array_intersect(self::reservedSuffixes(), ['acme-challenge', 'pki-validation', ...$proxied]);

        return '^' . $exact . '/\.well-known(?:/?$|/'
            . '(?!(?:' . implode('|', $delegated) . ')(?:/|$))(?:[^/]+/)*'
            . self::UNSAFE_SEGMENT . ')';
    }

    private static function upstream(mixed $target, string $origin): Origin
    {
        $upstream = \is_string($target) ? Origin::tryFromString($target) : null;
        if ($upstream === null || $upstream->key() === Origin::fromString($origin)->key()) {
            throw new InvalidArgumentException('Expected a separate, fixed service origin.');
        }

        return $upstream;
    }

    private static function webSocket(string $server, ServicePath $path, Origin $upstream, string $origin): string
    {
        $address = $upstream->canonical();
        $authority = explode('://', Origin::fromString($origin)->canonical())[1];
        $canonical = str_replace('.', '\\.', $path->template);
        if ($server === 'nginx') {
            $tls = $upstream->scheme === 'https' ? "\n    proxy_ssl_server_name on;\n    proxy_ssl_verify on;" : '';

            return <<<NGINX
                location = $path->template {
                    if (\$request_uri != "$path->template") { return 400; }
                    if (\$request_method != GET) { return 400; }
                    if (\$http_upgrade !~* "^websocket$") { return 400; }
                    proxy_http_version 1.1;
                    proxy_set_header Upgrade \$http_upgrade;
                    proxy_set_header Connection "upgrade";
                    proxy_set_header Host "$authority";
                    proxy_set_header Forwarded "";
                    proxy_set_header X-Forwarded-Host "";$tls
                    proxy_pass $address;
                }
                NGINX;
        }

        $tls = $upstream->scheme === 'https' ? "SSLProxyEngine On\nSSLProxyVerify require\nSSLProxyCheckPeerName On\n" : '';

        return <<<APACHE
            RewriteEngine On
            RewriteCond %{THE_REQUEST} "!^GET +$canonical " [OR]
            RewriteCond %{HTTP:Upgrade} "!^websocket$" [NC]
            RewriteRule "^$canonical$" - [R=400,L]
            {$tls}ProxyPassMatch "^$canonical$" "$address" upgrade=websocket
            <LocationMatch "^$canonical$">
                ProxyPreserveHost On
                ProxyAddHeaders Off
                RequestHeader set Host "$authority"
                RequestHeader unset Forwarded
                RequestHeader unset X-Forwarded-Host
            </LocationMatch>
            APACHE;
    }

    /** @return array{string, string, string} */
    private static function proxyPatterns(ServicePath $path, string $prefix): array
    {
        $pattern = '^' . $prefix . '(?:/|$)';
        $canonical = $prefix . '(?:/(?!\.(?:/|[? ]|$))(?![^/? ]*\.\.)[A-Za-z0-9._~-]+)*';
        $match = '^(/\.well-known/' . $path->suffix . '(?:/[A-Za-z0-9._~-]+)*)$';
        $segments = match ($path->suffix) {
            'ni' => Ni::pairPattern(),
            'genid' => Genid::ID_PATTERN,
            'pki-validation' => PkiValidation::FILENAME_PATTERN,
            'looking-glass' => LookingGlass::commandPattern($path),
            default => null,
        };
        if ($segments !== null) {
            $canonical = $prefix . '/' . $segments;
            $pattern = '^' . $canonical . '$';
            $match = '^(' . $canonical . ')$';
        } elseif (self::exact($path)) {
            $canonical = str_replace('.', '\\.', $path->template);
            $pattern = '^' . $canonical . '$';
            $match = '^(' . $canonical . ')$';
        }

        return [$canonical, $pattern, $match];
    }

    private static function masque(string $server, ServicePath $path, Origin $upstream, string $origin): string
    {
        $address = $upstream->canonical();
        $authority = explode('://', Origin::fromString($origin)->canonical())[1];
        [$prefix, $raw, $token] = Masque::delegation($path);
        if ($server === 'nginx') {
            $tls = $upstream->scheme === 'https' ? "\n    proxy_ssl_server_name on;\n    proxy_ssl_verify on;" : '';

            return <<<NGINX
                location ^~ $prefix {
                    if (\$request_uri !~ "^$raw$") { return 400; }
                    if (\$request_method != GET) { return 400; }
                    if (\$http_upgrade != "$token") { return 400; }
                    if (\$http_connection !~* "^upgrade$") { return 400; }
                    proxy_http_version 1.1;
                    proxy_set_header Upgrade "$token";
                    proxy_set_header Connection "upgrade";
                    proxy_set_header Host "$authority";
                    proxy_set_header Forwarded "";
                    proxy_set_header X-Forwarded-Host "";$tls
                    proxy_pass $address;
                }
                NGINX;
        }

        $tls = $upstream->scheme === 'https' ? "SSLProxyEngine On\nSSLProxyVerify require\nSSLProxyCheckPeerName On\n" : '';
        $pattern = str_replace('.', '\\.', $prefix);

        return <<<APACHE
            RewriteEngine On
            RewriteCond %{THE_REQUEST} "!^GET +$raw HTTP/1\.1$" [OR]
            RewriteCond %{HTTP:Upgrade} "!^$token$" [OR]
            RewriteCond %{HTTP:Connection} "!^upgrade$" [NC]
            RewriteRule "^$pattern" - [R=400,L]
            {$tls}ProxyPass "$prefix" "$address$prefix" nocanon upgrade=$token
            <Location "$prefix">
                ProxyPreserveHost On
                ProxyAddHeaders Off
                RequestHeader set Host "$authority"
                RequestHeader unset Forwarded
                RequestHeader unset X-Forwarded-Host
            </Location>
            APACHE;
    }

    private static function mercure(string $server, ServicePath $path, Origin $upstream): string
    {
        $address = $upstream->canonical();
        $uri = $path->template;
        $pattern = str_replace('.', '\\.', $uri);
        if ($server === 'nginx') {
            $tls = $upstream->scheme === 'https' ? "\n    proxy_ssl_server_name on;\n    proxy_ssl_verify on;" : '';

            return <<<NGINX
                location = $uri {
                    access_log off;
                    error_log /dev/null crit;
                    if (\$request_uri !~ "^$pattern(?:[?]|\$)") { return 400; }
                    proxy_http_version 1.1;
                    proxy_set_header Connection "";
                    proxy_set_header Host \$proxy_host;
                    proxy_set_header Forwarded "";
                    proxy_set_header X-Forwarded-Host "";
                    proxy_set_header Accept-Encoding "";
                    gzip off;
                    proxy_buffering off;
                    proxy_ignore_headers X-Accel-Buffering;
                    proxy_cache off;
                    proxy_read_timeout 1h;$tls
                    proxy_pass $address;
                }
                NGINX;
        }

        $tls = $upstream->scheme === 'https' ? "SSLProxyEngine On\nSSLProxyVerify require\nSSLProxyCheckPeerName On\n" : '';

        return <<<APACHE
            # Replace any other vhost access logs with this query-free format.
            CustomLog /dev/stdout "%h %t %m %U %>s %B"
            RewriteEngine On
            RewriteCond %{THE_REQUEST} "!^[^ ]+ +$pattern(?:[?]| )"
            RewriteRule "^$pattern$" - [R=400,L]
            {$tls}ProxyPassMatch "^($pattern)$" "$address\$1" timeout=3600 flushpackets=on
            <LocationMatch "^$pattern$">
                ProxyPreserveHost Off
                ProxyAddHeaders Off
                RequestHeader unset Forwarded
                RequestHeader unset X-Forwarded-Host
                RequestHeader unset Accept-Encoding
                <IfModule mod_cache.c>
                    CacheDisable on
                </IfModule>
            </LocationMatch>
            APACHE;
    }

    /** @return array{string, string, string, string} */
    private static function proxyHost(ServicePath $path, string $origin, string $pattern): array
    {
        if ($path->suffix !== 'pki-validation' && $path->suffix !== 'stun-key') {
            return ['$proxy_host', 'Off', '', ''];
        }

        $public = Origin::fromString($origin);
        $authority = explode('://', $public->canonical())[1];
        $allowed = preg_quote($public->host) . ($authority === $public->host ? "(?::$public->port)?" : ":$public->port");

        $opening = '';
        $preserve = "On\n    RequestHeader set Host \"$authority\"";
        if ($path->suffix === 'stun-key') {
            $opening .= <<<'NGINX'

                    if ($ssl_client_verify != SUCCESS) { return 403; }
                    access_log off;
                    proxy_buffering off;
                    proxy_cache off;
                    proxy_next_upstream off;
                    proxy_set_header Accept-Encoding "";
                    proxy_ignore_headers X-Accel-Buffering;
                NGINX;
            $preserve .= <<<'APACHE'

                    Require ssl-verify-client
                    RequestHeader unset Accept-Encoding
                    <IfModule mod_cache.c>
                        CacheDisable on
                    </IfModule>
                APACHE;
        }
        return [
            '"' . $authority . '"',
            $preserve,
            $opening . "\n    if (\$http_host !~* \"^$allowed\$\") { return 404; }",
            "\nRewriteCond %{HTTP_HOST} \"!^$allowed\$\" [NC]\nRewriteRule \"$pattern\" - [R=404,L]",
        ];
    }

    private static function proxy(string $server, ServicePath $path, Origin $upstream, string $origin): string
    {
        if ($path->suffix === 'mercure') {
            return self::mercure($server, $path, $upstream);
        }
        if ($path->suffix === 'masque') {
            return self::masque($server, $path, $upstream, $origin);
        }
        if ($path->suffix === 'coap') {
            return self::webSocket($server, $path, $upstream, $origin);
        }
        $address = $upstream->canonical();
        $prefix = '/\.well-known/' . $path->suffix;
        [$canonical, $pattern, $match] = self::proxyPatterns($path, $prefix);
        $opening = '{';
        [$host, $preserve, $nginxGuard, $apacheGuard] = self::proxyHost($path, $origin, $pattern);
        if (class_exists(AcmeChallenge::class) && $path->suffix === AcmeChallenge::ID) {
            $canonical = $prefix . '/' . AcmeChallenge::TOKEN_PATTERN;
            $opening .= "\n    access_log off;";
        }
        if ($server === 'nginx') {
            $tls = $upstream->scheme === 'https' ? "\n    proxy_ssl_server_name on;\n    proxy_ssl_verify on;" : '';

            return <<<NGINX
                location ~ "$pattern" $opening$nginxGuard
                    if (\$request_uri !~ "^$canonical(?:[?]|\$)") { return 400; }
                    proxy_set_header Host $host;
                    proxy_set_header Forwarded "";
                    proxy_set_header X-Forwarded-Host "";$tls
                    proxy_pass $address;
                }
                NGINX;
        }

        $tls = $upstream->scheme === 'https' ? "SSLProxyEngine On\nSSLProxyVerify require\nSSLProxyCheckPeerName On\n" : '';

        return <<<APACHE
            RewriteEngine On$apacheGuard
            RewriteCond %{THE_REQUEST} "!^[^ ]+ +$canonical(?:[?]| )"
            RewriteRule "$pattern" - [R=400,L]
            {$tls}ProxyPassMatch "$match" "$address\$1"
            <LocationMatch "$pattern">
                ProxyPreserveHost $preserve
                ProxyAddHeaders Off
                RequestHeader unset Forwarded
                RequestHeader unset X-Forwarded-Host
            </LocationMatch>
            APACHE;
    }

    private function validateOptions(string $server, PublicationPlan $plan, bool $legacySecurityRedirect): void
    {
        if ($this->services !== [] && !class_exists(ServicePath::class)) {
            throw new InvalidArgumentException('Server configuration requires Core with service path protection.');
        }

        if (!\in_array($server, ['apache', 'nginx'], true)) {
            throw new InvalidArgumentException('Choose apache or nginx.');
        }

        if ($legacySecurityRedirect && !isset($plan->files['.well-known/security.txt'])) {
            throw new InvalidArgumentException('Enable security.txt before adding its legacy redirect.');
        }
    }

    private static function redirect(string $server, string $uri, RedirectRoute $redirect, string $origin): string
    {
        $target = $redirect->location;
        // Reject interpolation and rewrite backreferences in server configuration.
        if ($uri !== '/.well-known/' . $redirect->route->value || strpbrk($target, '$%') !== false) {
            throw new InvalidArgumentException('Unsupported redirect path or interpolation in server configuration.');
        }

        $policy = $redirect->policy;
        $methods = implode('|', $policy->methods);
        $allow = $policy->allow();
        $status = $policy->successStatus;
        $cache = $policy->cacheControl;
        if ($server === 'nginx') {
            return <<<NGINX
                location = $uri {
                    absolute_redirect off;
                    add_header Cache-Control "$cache" always;
                    if (\$request_method !~ "^($methods)\$") {
                        add_header Allow "$allow" always;
                        add_header Cache-Control "no-store" always;
                        return 405;
                    }
                    return $status "$target";
                }
                NGINX;
        }

        $absolute = str_starts_with($target, '/') ? $origin . $target : $target;
        $pattern = '^' . preg_quote($uri) . '$';
        return <<<APACHE
            RewriteEngine On
            RewriteCond %{REQUEST_METHOD} !^($methods)\$
            RewriteRule "$pattern" - [R=405,L]
            RewriteRule "$pattern" "$absolute" [R=$status,L,QSD,NE]
            <LocationMatch "$pattern">
                Header always set Allow "$allow" "expr=%{REQUEST_STATUS} == 405"
                Header always set Cache-Control "no-store" "expr=%{REQUEST_STATUS} == 405"
                Header always set Cache-Control "$cache" "expr=%{REQUEST_STATUS} == $status"
            </LocationMatch>
            APACHE;
    }

    /** @return list<string> */
    private function fileBlocks(string $server, PublicationPlan $plan): array
    {
        $blocks = [];
        // A generated subdirectory must not redirect requests for the bare registration.
        $guarded = [];
        foreach ($plan->files as $path => $file) {
            $parent = '/' . \dirname($path);
            if (\in_array($parent, ['/.well-known/tpcd', '/.well-known/tor-relay'], true) && !isset($guarded[$parent])) {
                $guarded[$parent] = true;
                $blocks[] = $server === 'apache'
                    ? "RewriteEngine On\nRewriteRule ^" . preg_quote($parent) . "/?$ - [R=404,L]"
                    : "location = $parent { return 404; }\nlocation = $parent/ { return 404; }";
            }

            $blocks[] = $this->file($server, '/' . $path, $file, $plan->responsePolicies[$path] ?? null);
        }

        return $blocks;
    }

    private function file(string $server, string $uri, RenderedDocument $file, ?ResponsePolicy $policy): string
    {
        self::assertSupported($uri, $file->mediaType);
        if ($policy === null) {
            throw new InvalidArgumentException('Server configuration requires a Core version with static response policies.');
        }

        self::assertPolicy($policy, $file->mediaType);
        self::assertHeaders($policy, $uri);
        $mediaType = addcslashes($file->mediaType, '"');

        return $server === 'apache'
            ? $this->apacheFile($uri, $mediaType, $policy)
            : $this->nginxFile($uri, $mediaType, $policy);
    }

    /** @return list<string> */
    private static function legacyRedirect(string $server, string $origin): array
    {
        $target = $origin . '/.well-known/security.txt';
        if ($server === 'nginx') {
            return ["location = /security.txt {\n    add_header Cache-Control \"no-store\";\n    return 302 $target;\n}"];
        }

        return [
            "RewriteEngine On\nRewriteRule \"^/security\\.txt$\" \"$target\" [R=302,L,QSD]",
            "<LocationMatch \"^/security\\.txt$\">\n"
                . "    Header always set Cache-Control \"no-store\"\n</LocationMatch>",
        ];
    }

    private static function assertSupported(string $uri, string $mediaType): void
    {
        if (
            preg_match('~\A/\.well-known/(?:[A-Za-z0-9_-][A-Za-z0-9._-]*/)*[A-Za-z0-9_-][A-Za-z0-9._-]*\z~', $uri) !== 1
            || preg_match('~' . self::protectedPath() . '~D', $uri) === 1
            || preg_match('~\A/\.well-known/(?:' . implode('|', self::reservedSuffixes()) . ')(?:/|\z)~', $uri) === 1
            || preg_match(
                '~\A[a-z0-9.+-]+/[a-z0-9.+-]+(?:; (?:charset=[a-z0-9-]+|profile="https://[a-zA-Z0-9./_-]+"))?\z~',
                $mediaType,
            ) !== 1
        ) {
            throw new InvalidArgumentException('The publication plan has an unsupported path or media type.');
        }
    }

    private static function assertPolicy(ResponsePolicy $policy, string $mediaType): void
    {
        $methods = $policy->preflightStatus === null ? ['GET', 'HEAD'] : ['GET', 'HEAD', 'OPTIONS'];
        if (
            $policy->requiresRequestHandler || $policy->mediaType !== $mediaType || $policy->successStatus !== 200
            || $policy->methods !== $methods || !\in_array($policy->preflightStatus, [null, 204], true)
        ) {
            throw new InvalidArgumentException('The publication plan has an unsupported response policy.');
        }
    }

    private static function assertHeaders(ResponsePolicy $policy, string $uri): void
    {
        foreach ($policy->successHeaders() as $name => $value) {
            if (!self::isSupportedHeader($name, $value, $policy->catalogAnchor, $uri)) {
                throw new InvalidArgumentException('The publication plan has an unsupported response header.');
            }
        }
    }

    private static function isSupportedHeader(string $name, string $value, ?string $anchor, string $uri): bool
    {
        return match ($name) {
            'Link' => self::isCatalogLink($value, $anchor, $uri),
            'Cache-Control' => preg_match('~\A(?:no-store|public, max-age=[0-9]+)\z~', $value) === 1,
            'Access-Control-Allow-Origin' => $value === '*',
            'Access-Control-Allow-Methods' => $value === 'GET, HEAD, OPTIONS',
            'Access-Control-Allow-Headers' => preg_match('~\A[A-Za-z-]+(?:, [A-Za-z-]+)*\z~', $value) === 1,
            default => false,
        };
    }

    private static function isCatalogLink(string $value, ?string $anchor, string $uri): bool
    {
        return $anchor !== null && str_ends_with($anchor, $uri)
            && Origin::tryFromString(substr($anchor, 0, -\strlen($uri))) !== null
            && $value === '<' . $anchor . '>; rel="api-catalog"';
    }

    private function apacheFile(string $uri, string $mediaType, ResponsePolicy $policy): string
    {
        $pattern = '^' . preg_quote($uri) . '$';
        $methods = implode('|', $policy->methods);
        $allow = $policy->allow();
        $success = 'expr=%{REQUEST_STATUS} =~ /^(200|206|304)$/';
        $other = 'expr=%{REQUEST_STATUS} !~ /^(200|206|304)$/';
        $headers = ['Header onsuccess unset Cache-Control'];
        $headers[] = 'Header always set Cache-Control "no-store" "' . $other . '"';
        $headers[] = 'Header always set Allow "' . $allow . '" "expr=%{REQUEST_STATUS} == 405 || %{REQUEST_STATUS} == 204"';
        $headers[] = 'Header always set X-Content-Type-Options "nosniff"';
        $cors = $policy->corsHeaders();
        foreach ($policy->successHeaders() as $name => $value) {
            $condition = isset($cors[$name]) ? '' : ' "' . $success . '"';
            $headers[] = 'Header always set ' . $name . ' "' . addcslashes($value, '"') . '"' . $condition;
        }

        $preflight = $policy->preflightStatus === null ? ''
            : "\nRewriteCond %{REQUEST_METHOD} =OPTIONS\nRewriteRule \"$pattern\" - [R=204,L]";
        $directives = implode("\n    ", $headers);
        return <<<APACHE
            RewriteEngine On
            RewriteCond %{REQUEST_METHOD} !^($methods)\$
            RewriteRule "$pattern" - [R=405,L]$preflight
            <LocationMatch "$pattern">
                SetHandler default-handler
                ForceType "$mediaType"
                AcceptPathInfo Off
                Options -Indexes -ExecCGI -Includes
                $directives
            </LocationMatch>
            APACHE;
    }

    private function nginxFile(string $uri, string $mediaType, ResponsePolicy $policy): string
    {
        $methods = implode('|', $policy->methods);
        $allow = $policy->allow();
        $cors = $policy->corsHeaders();
        $headers = ['add_header X-Content-Type-Options "nosniff" always;'];
        foreach ($policy->successHeaders() as $name => $value) {
            $always = isset($cors[$name]) || $value === 'no-store' ? ' always' : '';
            $headers[] = 'add_header ' . $name . ' "' . addcslashes($value, '"') . '"' . $always . ';';
        }

        $directives = implode("\n    ", $headers);
        $methodHeaders = implode("\n        ", array_merge([
            'add_header X-Content-Type-Options "nosniff" always;',
            'add_header Cache-Control "no-store" always;',
            'add_header Allow "' . $allow . '" always;',
        ], array_map(
            static fn(string $name, string $value): string => 'add_header ' . $name . ' "' . $value . '" always;',
            array_keys($cors),
            $cors,
        )));
        $preflight = $policy->preflightStatus === null ? '' : <<<NGINX

                if (\$request_method = OPTIONS) {
                    $methodHeaders
                    return 204;
                }
            NGINX;
        return <<<NGINX
            location = $uri {
                disable_symlinks on;
                autoindex off;
                try_files \$uri =404;
                types {}
                charset off;
                default_type "$mediaType";
                expires off;
                $directives
                if (\$request_method !~ "^($methods)\$") {
                    $methodHeaders
                    return 405;
                }$preflight
            }
            NGINX;
    }
}
