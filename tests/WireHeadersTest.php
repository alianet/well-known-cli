<?php

declare(strict_types=1);

namespace Alianet\WellKnownCli\Tests;

use Alianet\WellKnown\Document\Standard;
use Alianet\WellKnown\Wire\ResponseHeaderPolicy;
use Alianet\WellKnownCli\Inspection\CurlTransport;
use Alianet\WellKnownCli\Inspection\Response;
use Alianet\WellKnownCli\Inspection\WireHeaders;
use PHPUnit\Framework\TestCase;
use ReflectionMethod;

final class WireHeadersTest extends TestCase
{
    public function testFinalBlockRetainsRepeatedLines(): void
    {
        $collect = new ReflectionMethod(CurlTransport::class, 'collectHeader');
        $headers = [];
        foreach (['HTTP/2 103', 'Link: intermediate', 'Content-Type: early', '', 'HTTP/2 200', 'Content-Type: first', 'content-TYPE: second'] as $line) {
            $collect->invokeArgs(null, [&$headers, $line . "\r\n"]);
        }

        $response = new Response(200, $headers, '');
        self::assertSame([], $response->values('link'));
        self::assertSame(['first', 'second'], $response->values('content-type'));
    }

    public function testRecipientRules(): void
    {
        if (!class_exists(ResponseHeaderPolicy::class)) {
            self::markTestSkipped('Core has no Wire header API.');
        }

        foreach (Standard::cases() as $standard) {
            $headers = [];
            foreach (ResponseHeaderPolicy::forStandard($standard)->rules as $rule) {
                if ($rule->parameter === null) {
                    $headers[strtolower($rule->name)] = [match ($rule->name) {
                        'Content-Type' => $rule->values[0] ?? 'application/octet-stream',
                        'Access-Control-Allow-Origin' => '*',
                        'Access-Control-Allow-Headers' => 'authorization,CONTENT-TYPE,X-Requested-With',
                        'Access-Control-Allow-Methods' => 'POST, GET',
                        'ETag' => 'W/"opaque,tag"',
                        'Expires', 'Last-Modified' => 'Sun, 06 Nov 1994 08:49:37 GMT',
                        'Cache-Control' => 'public, max-age=60',
                        'Link' => '<https://example.org/a,b>; rel="api-catalog"',
                        default => self::fail('Uncovered Core header rule.'),
                    }];
                } elseif ($rule->name === 'Content-Type') {
                    $headers['content-type'][0] .= '; ' . $rule->parameter . '="' . $rule->values[0] . '"';
                }
            }

            self::check($standard, $headers);
        }

        self::check(Standard::Jwks, ['content-type' => ['APPLICATION/JSON']]);
        self::check(Standard::DidWeb, ['content-type' => ['application/did+ld+json'], 'access-control-allow-origin' => ['*']]);
        self::check(Standard::Security, [], ['error.content-type.missing']);
        self::check(Standard::Security, ['content-type' => ['text/plain']], ['error.content-type.charset.missing']);
        self::check(Standard::Security, ['content-type' => ['Text/PLAIN; note="x;y,z"; CHARSET="UtF-8"']]);
        self::check(Standard::Security, ['content-type' => ['text/plain;charset=utf-8;Charset=utf-8']], ['error.content-type.invalid']);
        self::check(Standard::Security, ['content-type' => ['text/plain;charset=ascii']], ['error.content-type.charset.mismatch']);
        self::check(Standard::MtaSts, ['content-type' => ['text/plain;charset=US-ASCII']]);
        self::check(Standard::MtaSts, [], ['warning.content-type.missing']);
        self::check(Standard::DntPolicy, []);
        self::check(Standard::Gpc, ['content-type' => ['application/json,application/json']], ['error.content-type.invalid']);
        self::check(Standard::Gpc, ['content-type' => ['application/json', 'application/json']], ['error.content-type.duplicate']);
    }

    public function testListsAndOpenValues(): void
    {
        if (!class_exists(ResponseHeaderPolicy::class)) {
            self::markTestSkipped('Core has no Wire header API.');
        }

        $json = ['content-type' => ['application/json']];
        $agent = $json + ['etag' => ['"tag"']];
        self::check(Standard::AgentCard, $json, ['warning.cache-control.missing', 'warning.etag.missing']);
        self::check(Standard::AgentCard, $agent + ['cache-control' => ['x="a\",max-age=42"']], ['warning.cache-control.max-age.missing']);
        self::check(Standard::AgentCard, $agent + ['cache-control' => ['x="a,b"', 'MAX-AGE="42"']]);
        self::check(Standard::AgentCard, $agent + ['cache-control' => ['max-age=3', 'MAX-age=4']], ['warning.cache-control.invalid']);
        self::check(Standard::AgentCard, $agent + ['cache-control' => ['max-age=-1']], ['warning.cache-control.max-age.invalid']);
        self::check(Standard::AgentCard, $json + ['cache-control' => ['max-age=10'], 'etag' => ['bad'], 'last-modified' => ['bad']], [
            'warning.etag.invalid', 'warning.last-modified.invalid',
        ]);
        $matrix = $json + ['access-control-allow-origin' => ['*'], 'access-control-allow-methods' => ['POST', 'GET']];
        self::check(Standard::MatrixClient, $matrix + ['access-control-allow-headers' => ['Authorization', 'content-type, X-REQUESTED-WITH']]);
        self::check(Standard::MatrixClient, $matrix + ['access-control-allow-headers' => ['Authorization, Content-Type']], [
            'warning.access-control-allow-headers.mismatch',
        ]);
        self::check(Standard::MatrixClient, $json + [
            'access-control-allow-origin' => ['*', '*'], 'access-control-allow-methods' => ['get'], 'access-control-allow-headers' => ['"bad"'],
        ], ['warning.access-control-allow-origin.duplicate', 'warning.access-control-allow-methods.mismatch', 'warning.access-control-allow-headers.invalid']);
        $type = 'application/linkset+json; profile="https://example.org/a,b https://www.rfc-editor.org/info/rfc9727"';
        self::check(Standard::ApiCatalog, ['content-type' => [$type]]);
        self::check(Standard::ApiCatalog, ['content-type' => [strtoupper($type)]], ['warning.content-type.profile.mismatch']);
        self::check(Standard::ApiCatalog, ['content-type' => [$type], 'link' => ['<private>; title="a,b"']], ['unverified.link']);
    }

    /**
     * @param array<string, list<string>> $headers
     * @param list<string> $codes
     */
    private static function check(Standard $standard, array $headers, array $codes = []): void
    {
        $report = WireHeaders::assess(ResponseHeaderPolicy::forStandard($standard), new Response(200, $headers, ''));
        self::assertSame(['outcome' => explode('.', $codes[0] ?? 'ok')[0], 'codes' => $codes], $report, $standard->value);
    }
}
