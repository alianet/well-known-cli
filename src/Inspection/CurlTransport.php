<?php

declare(strict_types=1);

namespace Alianet\WellKnownCli\Inspection;

use CurlHandle;

final class CurlTransport
{
    public const int MAX_BODY = 262144;
    public const int MAX_HEADERS = 16384;

    public function fetch(string $url, string $host, string $ip, int $milliseconds): Response
    {
        $curl = curl_init($url);
        if ($curl === false) {
            throw new InspectionException('transport_error');
        }

        $headers = [];
        $headerBytes = 0;
        $body = '';
        $limitExceeded = false;
        $address = str_contains($ip, ':') ? '[' . $ip . ']' : $ip;
        $options = [
            \CURLOPT_PROTOCOLS => \CURLPROTO_HTTPS,
            \CURLOPT_FOLLOWLOCATION => false,
            \CURLOPT_PROXY => '',
            \CURLOPT_PRE_PROXY => '',
            \CURLOPT_HTTP_CONTENT_DECODING => false,
            \CURLOPT_RESOLVE => [$host . ':443:' . $address],
            \CURLOPT_SSL_VERIFYPEER => true,
            \CURLOPT_SSL_VERIFYHOST => 2,
            \CURLOPT_TIMEOUT_MS => $milliseconds,
            \CURLOPT_CONNECTTIMEOUT_MS => min($milliseconds, 2000),
            \CURLOPT_NOSIGNAL => true,
            \CURLOPT_HTTPHEADER => ['Accept-Encoding: identity'],
            \CURLOPT_HEADERFUNCTION => static function (
                // phpcs:ignore SlevomatCodingStandard.Functions.UnusedParameter.UnusedParameter -- Required by cURL.
                CurlHandle $handle,
                string $line,
            ) use (
                &$headers,
                &$headerBytes,
                &$limitExceeded,
            ): int {
                $length = \strlen($line);
                $headerBytes += $length;
                if ($headerBytes > self::MAX_HEADERS) {
                    $limitExceeded = true;

                    return 0;
                }

                self::collectHeader($headers, $line);

                return $length;
            },
            \CURLOPT_WRITEFUNCTION => static function (
                // phpcs:ignore SlevomatCodingStandard.Functions.UnusedParameter.UnusedParameter -- Required by cURL.
                CurlHandle $handle,
                string $chunk,
            ) use (
                &$body,
                &$limitExceeded,
            ): int {
                if (\strlen($body) + \strlen($chunk) > self::MAX_BODY) {
                    $limitExceeded = true;

                    return 0;
                }

                $body .= $chunk;

                return \strlen($chunk);
            },
        ];

        if (!curl_setopt_array($curl, $options) || curl_exec($curl) === false) {
            throw new InspectionException($limitExceeded ? 'response_limit' : 'transport_error');
        }

        $peer = curl_getinfo($curl, \CURLINFO_PRIMARY_IP);
        $expected = @inet_pton($ip);
        $actual = @inet_pton($peer);
        if ($expected === false || $actual === false || $expected !== $actual) {
            throw new InspectionException('peer_mismatch');
        }

        $status = curl_getinfo($curl, \CURLINFO_RESPONSE_CODE);

        return new Response($status, $headers, $body);
    }

    /** @param array<string, list<string>> $headers */
    private static function collectHeader(array &$headers, string $line): void
    {
        if (str_starts_with($line, 'HTTP/')) {
            $headers = [];

            return;
        }

        if (!str_contains($line, ':')) {
            return;
        }

        [$name, $value] = explode(':', $line, 2);
        $headers[strtolower($name)][] = trim($value);
    }
}
