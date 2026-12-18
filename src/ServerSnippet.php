<?php

declare(strict_types=1);

namespace Alianet\WellKnownCli;

use Alianet\WellKnown\Document\RenderedDocument;
use Alianet\WellKnown\Http\Origin;
use Alianet\WellKnown\Http\ResponsePolicy;
use Alianet\WellKnown\StaticPublishing\PublicationPlan;
use InvalidArgumentException;

final class ServerSnippet
{
    private const string PROTECTED_PATH = '^/\.well-known(?:/?$|/'
        . '(?!(?:acme-challenge|pki-validation)(?:/|$))(?:[^/]+/)*'
        . '(?:\.[^/]*|[^/]*\.(?i:php[0-9]*|phtml|phar|cgi|fcgi|pl|py|rb|sh|asp|aspx|jsp)(?:\.[^/]*)?)(?:/|$))';

    public function render(string $server, PublicationPlan $plan, bool $legacySecurityRedirect = false): string
    {
        if ($server !== 'apache' && $server !== 'nginx') {
            throw new InvalidArgumentException('Choose apache or nginx.');
        }

        if ($legacySecurityRedirect && !isset($plan->files['.well-known/security.txt'])) {
            throw new InvalidArgumentException('Enable security.txt before adding its legacy redirect.');
        }

        if ($plan->files === []) {
            return "# No static endpoints are enabled.\n";
        }

        $blocks = [
            '# Include in the virtual host for ' . $plan->origin . '.',
            $server === 'apache'
                ? "<LocationMatch \"" . self::PROTECTED_PATH . "\">\n    Require all denied\n</LocationMatch>"
                : "location ~ \"" . self::PROTECTED_PATH . "\" {\n    return 403;\n}",
        ];

        foreach ($plan->files as $path => $file) {
            $blocks[] = $this->file($server, '/' . $path, $file, $plan->responsePolicies[$path] ?? null);
        }

        if ($legacySecurityRedirect) {
            array_push($blocks, ...self::legacyRedirect($server, $plan->origin));
        }

        return implode("\n\n", $blocks) . "\n";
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
            || preg_match('~' . self::PROTECTED_PATH . '~D', $uri) === 1
            || preg_match('~\A/\.well-known/(?:acme-challenge|pki-validation)(?:/|\z)~', $uri) === 1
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
