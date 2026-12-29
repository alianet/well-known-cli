<?php

declare(strict_types=1);

namespace Alianet\WellKnownCli\Inspection;

use Alianet\WellKnown\Wire\HeaderRequirement;
use Alianet\WellKnown\Wire\HeaderRule;
use Alianet\WellKnown\Wire\ResponseHeaderPolicy;

final class WireHeaders
{
    /** @return array{outcome: string, codes: list<string>} */
    public static function assess(ResponseHeaderPolicy $policy, Response $response): array
    {
        $codes = [];
        $outcome = 'ok';
        foreach ($policy->rules as $rule) {
            $code = self::finding($rule, $response);
            if ($code === null) {
                continue;
            }

            $codes[] = $code;
            $outcome = match (true) {
                $outcome === 'error', str_starts_with($code, 'error.') => 'error',
                $outcome === 'unverified', str_starts_with($code, 'unverified.') => 'unverified',
                default => 'warning',
            };
        }

        return ['outcome' => $outcome, 'codes' => $codes];
    }

    private static function finding(HeaderRule $rule, Response $response): ?string
    {
        $field = strtolower($rule->name);
        $id = $field . ($rule->parameter === null ? '' : '.' . $rule->parameter);
        if (!\in_array($id, [
            'content-type', 'content-type.charset', 'content-type.profile', 'cache-control', 'cache-control.max-age',
            'access-control-allow-origin', 'access-control-allow-methods', 'access-control-allow-headers',
            'etag', 'expires', 'last-modified', 'link',
        ], true)) {
            return 'unverified.unknown';
        }

        $actual = WireFields::read($field, $rule->parameter, $response->values($field));
        if (\is_array($actual)) {
            if ($rule->matchesValues($actual)) {
                return null;
            }

            $actual = 'mismatch';
        }
        if ($actual === 'skip' || ($actual === 'missing' && $rule->requirement === HeaderRequirement::Optional)) {
            return null;
        }
        if ($actual === 'unverified') {
            return 'unverified.' . $id;
        }

        $severity = $rule->requirement === HeaderRequirement::Required ? 'error' : 'warning';

        return $severity . '.' . $id . '.' . $actual;
    }
}
