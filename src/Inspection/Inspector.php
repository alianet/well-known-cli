<?php

declare(strict_types=1);

namespace Alianet\WellKnownCli\Inspection;

use Alianet\WellKnown\Document\RenderedDocument;
use Alianet\WellKnown\StaticPublishing\PublicationPlan;
use Closure;
use InvalidArgumentException;

final readonly class Inspector
{
    private const int MAX_REDIRECTS = 3;
    private const int MAX_ENDPOINTS = 32;
    private const int BUDGET_MS = 10000;

    /**
     * @param Closure(string, int): list<string> $resolve
     * @param Closure(string, string, string, int): Response $fetch
     */
    public function __construct(private Closure $resolve, private Closure $fetch) {}

    public static function native(): self
    {
        if (!self::available()) {
            throw new InvalidArgumentException(
                'HTTPS inspection requires ext-curl and process pipes on a Unix-like system.',
            );
        }

        return new self((new DnsResolver())->resolve(...), (new CurlTransport())->fetch(...));
    }

    public static function available(): bool
    {
        return \PHP_OS_FAMILY !== 'Windows' && \function_exists('curl_init') && \function_exists('proc_open');
    }

    /**
     * @param list<string> $optionalPaths
     * @return list<array{path: string, result: string, status: ?int}>
     */
    public function inspect(PublicationPlan $plan, array $optionalPaths): array
    {
        $host = substr($plan->origin, \strlen('https://'));
        if (
            preg_match('/\A(?:[a-z0-9-]+\.)+[a-z][a-z0-9-]*\z/D', $host) !== 1
            || \count($plan->files) > self::MAX_ENDPOINTS
        ) {
            throw new InvalidArgumentException('Expected a qualified HTTPS hostname and at most 32 endpoints.');
        }

        $deadline = hrtime(true) + self::BUDGET_MS * 1000000;
        $rows = [];
        foreach ($plan->files as $path => $expected) {
            $status = null;
            try {
                $response = $this->request($plan->origin, $host, '/' . $path, $deadline);
                $status = $response->status;
                $result = self::compareResponse($response, $expected, \in_array($path, $optionalPaths, true));
            } catch (InspectionException $exception) {
                $result = $exception->getMessage();
            }

            $rows[] = ['path' => '/' . $path, 'result' => $result, 'status' => $status];
        }

        return $rows;
    }

    private static function compareResponse(Response $response, RenderedDocument $expected, bool $optional): string
    {
        return match (true) {
            \in_array($response->status, [404, 410], true) && $optional => 'missing_optional',
            $response->status !== 200 => 'unexpected_status',
            self::mediaType($response->header('content-type') ?? '') !== self::mediaType($expected->mediaType) => 'mime_mismatch',
            $response->body !== $expected->body => 'content_mismatch',
            default => 'ok',
        };
    }

    /** @return array{string, array<string, string>}|null */
    private static function mediaType(string $value): ?array
    {
        $parts = preg_split('/;(?=(?:[^"\\\\]*"[^"\\\\]*")*[^"\\\\]*$)/', $value);
        if ($parts === false) {
            return null;
        }

        $type = strtolower(trim(array_shift($parts) ?? ''));
        if (preg_match('~\\A[a-z0-9!#$&^_.+-]+/[a-z0-9!#$&^_.+-]+\\z~D', $type) !== 1) {
            return null;
        }

        $parameters = [];
        // RFC 9110 section 5.6.6 permits empty parameter slots.
        $parts = array_filter($parts, static fn(string $part): bool => trim($part, " \t") !== '');
        foreach ($parts as $part) {
            if (preg_match('/\\A[ \t]*([a-zA-Z0-9_-]+)[ \t]*=[ \t]*("[^"\\r\\n]*"|[^ \t";=]+)[ \t]*\\z/D', $part, $match) !== 1) {
                return null;
            }

            $name = strtolower($match[1]);
            if (isset($parameters[$name])) {
                return null;
            }

            $parameter = trim($match[2], '"');
            $parameters[$name] = $name === 'charset' ? strtolower($parameter) : $parameter;
        }

        ksort($parameters);

        return [$type, $parameters];
    }

    private function request(string $origin, string $host, string $path, int $deadline): Response
    {
        $url = $origin . $path;
        $hop = 0;
        while (true) {
            $address = $this->resolveAddress($host, $deadline);
            $response = ($this->fetch)($url, $host, $address, self::remaining($deadline));
            if (\strlen($response->body) > CurlTransport::MAX_BODY) {
                throw new InspectionException('response_limit');
            }

            if (!\in_array($response->status, [301, 302, 303, 307, 308], true)) {
                return $response;
            }

            if ($hop >= self::MAX_REDIRECTS) {
                throw new InspectionException('redirect_limit');
            }

            $location = $response->header('location') ?? '';
            $target = str_starts_with($location, $origin . '/') ? substr($location, \strlen($origin)) : $location;
            if (
                \strlen($target) > 2048
                || preg_match('#\A/(?!/)[A-Za-z0-9._~/-]*(?:\?[A-Za-z0-9._~=&/-]*)?\z#D', $target) !== 1
            ) {
                throw new InspectionException('unsafe_redirect');
            }

            $url = $origin . $target;
            ++$hop;
        }
    }

    private function resolveAddress(string $host, int $deadline): string
    {
        $addresses = ($this->resolve)($host, min(self::remaining($deadline), 2000));
        if ($addresses === []) {
            throw new InspectionException('dns_failure');
        }

        foreach ($addresses as $address) {
            if (
                $address === '168.63.129.16'
                || filter_var($address, \FILTER_VALIDATE_IP, \FILTER_FLAG_GLOBAL_RANGE) === false
                || (str_contains($address, ':') ? !self::publicIpv6($address) : (int) $address >= 224)
            ) {
                throw new InspectionException('unsafe_address');
            }
        }

        return $addresses[0];
    }

    private static function remaining(int $deadline): int
    {
        $milliseconds = intdiv($deadline - hrtime(true), 1000000);
        if ($milliseconds <= 0) {
            throw new InspectionException('time_limit');
        }

        return $milliseconds;
    }

    private static function publicIpv6(string $address): bool
    {
        $binary = inet_pton($address);
        if ($binary === false) {
            return false;
        }

        // Permit global unicast, excluding 2001::/23 special-use and 2002::/16 6to4.
        return (\ord($binary[0]) & 0xe0) === 0x20
            && !($binary[0] === "\x20" && $binary[1] === "\x01" && \ord($binary[2]) < 2)
            && !str_starts_with($binary, "\x20\x02");
    }
}
