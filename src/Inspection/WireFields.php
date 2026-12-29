<?php

declare(strict_types=1);

namespace Alianet\WellKnownCli\Inspection;

use DateTimeImmutable;

/** HTTP field preparation for the recipient policy. No publication normalization. */
final class WireFields
{
    private const string TOKEN = "[!#$%&'*+.^_\x60|~0-9A-Za-z-]++";
    private const string QUOTED = '"(?:[^"\\\\\x00-\x08\x0a-\x1f\x7f]++|\\\\[\t\x20-\x7e\x80-\xff])*+"';

    /**
     * @param list<string> $lines
     * @return list<string>|string Parsed values or a fixed finding.
     */
    public static function read(string $field, ?string $parameter, array $lines): array|string
    {
        if ($lines === []) {
            return $parameter === null ? 'missing' : 'skip';
        }

        $value = trim($lines[0], " \t");
        $list = \in_array($field, ['cache-control', 'access-control-allow-methods', 'access-control-allow-headers', 'link'], true);
        if (!$list && \count($lines) !== 1) {
            return $parameter === null ? 'duplicate' : 'skip';
        }

        return self::parse($field, $parameter, $value, $lines);
    }

    /**
     * @param list<string> $lines
     * @return list<string>|string
     */
    private static function parse(string $field, ?string $parameter, string $value, array $lines): array|string
    {
        return match ($field) {
            'content-type' => self::media($value, $parameter),
            'cache-control' => self::cache(implode(',', $lines), $parameter),
            'access-control-allow-methods', 'access-control-allow-headers' => self::tokens(implode(',', $lines)),
            'access-control-allow-origin' => self::origin($value),
            'link' => self::links(implode(',', $lines)),
            default => self::validator($field, $value),
        };
    }

    /** @return list<string>|string */
    private static function validator(string $field, string $value): array|string
    {
        return match ($field) {
            'etag' => preg_match('/\A(?:W\/)?"[\x21\x23-\x7e\x80-\xff]*"\z/', $value) === 1 ? [$value] : 'invalid',
            'expires', 'last-modified' => self::date($value),
            default => 'unverified',
        };
    }

    /** @return list<string>|string */
    private static function media(string $value, ?string $parameter): array|string
    {
        $type = self::TOKEN . '/' . self::TOKEN;
        if (preg_match('@\A(' . $type . ')[ \t]*@', $value, $match) !== 1) {
            return $parameter === null ? 'invalid' : 'skip';
        }

        $params = self::members($value, \strlen($match[0]), true);
        if ($params === null) {
            return $parameter === null ? 'invalid' : 'skip';
        }
        if ($parameter === null) {
            return [$match[1]];
        }
        if (!isset($params[$parameter])) {
            return 'missing';
        }

        return self::parameter($parameter, $params[$parameter]);
    }

    /** @return list<string>|string */
    private static function parameter(string $parameter, string $actual): array|string
    {
        if ($parameter === 'charset') {
            return self::token($actual) ? [$actual] : 'invalid';
        }

        $profiles = explode(' ', $actual);
        foreach ($profiles as $uri) {
            if (preg_match('/\A[a-zA-Z][a-zA-Z0-9+.-]*:[^\x00-\x20"<>\\\\\x7f-\xff]+\z/', $uri) !== 1) {
                return 'invalid';
            }
        }

        return $profiles;
    }

    /** @return list<string>|string */
    private static function cache(string $value, ?string $parameter): array|string
    {
        $directives = self::members(',' . $value, 0, false);
        if ($directives === null || $directives === []) {
            return $parameter === null ? 'invalid' : 'skip';
        }
        if ($parameter === null) {
            return array_map(strval(...), array_keys($directives));
        }
        if (!\array_key_exists($parameter, $directives)) {
            return 'missing';
        }

        $age = $directives[$parameter];

        return $age !== null && preg_match('/\A[0-9]+\z/', $age) === 1 ? [$age] : 'invalid';
    }

    /** @return array<string, string|null>|null */
    private static function members(string $value, int $offset, bool $media): ?array
    {
        $separator = $media ? ';' : ',';
        $argument = '=(' . self::TOKEN . '|' . self::QUOTED . ')';
        $pattern = '@\G' . $separator . '[ \t]*(?:(' . self::TOKEN . ')'
            . ($media ? $argument : '(?:' . $argument . ')?') . '[ \t]*)?@';
        $members = [];
        while ($offset < \strlen($value)) {
            if (preg_match($pattern, $value, $match, 0, $offset) !== 1) {
                return null;
            }

            $offset += \strlen($match[0]);
            if (!isset($match[1])) {
                continue;
            }

            $key = strtolower($match[1]);
            if (\array_key_exists($key, $members)) {
                return null;
            }

            $raw = $match[2] ?? null;
            $members[$key] = self::decode($raw);
        }

        return $members;
    }

    private static function decode(?string $raw): ?string
    {
        return $raw !== null && str_starts_with($raw, '"')
            ? preg_replace('/\\\\(.)/s', '$1', substr($raw, 1, -1)) : $raw;
    }

    /**
     * Recognize simple relation links including Core's catalog publication.
     * Leave extended parameters and other forms explicitly unverified.
     *
     * @return list<string>|string
     */
    private static function links(string $value): array|string
    {
        $pattern = '@\G[ \t]*(<[^<>\x00-\x20"\x7f]++>[ \t]*;[ \t]*rel=(?:"[a-z][a-z0-9.-]*"|[a-z][a-z0-9.-]*))[ \t]*,@i';
        $offset = 0;
        $links = [];
        $value .= ',';
        while ($offset < \strlen($value)) {
            if (preg_match($pattern, $value, $match, 0, $offset) !== 1) {
                return 'unverified';
            }

            $offset += \strlen($match[0]);
            $links[] = $match[1];
        }

        return $links;
    }

    /** @return list<string>|string */
    private static function tokens(string $value): array|string
    {
        $tokens = [];
        foreach (explode(',', $value) as $part) {
            $token = trim($part, " \t");
            if ($token === '') {
                continue;
            }
            if (!self::token($token)) {
                return 'invalid';
            }

            $tokens[] = $token;
        }

        return $tokens === [] ? 'invalid' : $tokens;
    }

    private static function token(string $value): bool
    {
        return preg_match('@\A' . self::TOKEN . '\z@', $value) === 1;
    }

    /** @return list<string>|string */
    private static function origin(string $value): array|string
    {
        if ($value === '*' || $value === 'null') {
            return [$value];
        }

        return preg_match('~\Ahttps?://(?:[a-zA-Z0-9.-]+|\[[0-9a-fA-F:]+\])(?::[0-9]+)?\z~', $value) === 1
            && filter_var($value, \FILTER_VALIDATE_URL) !== false ? [$value] : 'invalid';
    }

    /** @return list<string>|string */
    private static function date(string $value): array|string
    {
        if (str_contains($value, "\0")) {
            return 'invalid';
        }

        $format = 'D, d M Y H:i:s \G\M\T';
        $date = DateTimeImmutable::createFromFormat($format, $value);

        return $date !== false && $date->format($format) === $value ? [$value] : 'invalid';
    }
}
