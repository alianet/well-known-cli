<?php

declare(strict_types=1);

namespace Alianet\WellKnownCli\Inspection;

final class DnsResolver
{
    /** @return list<string> */
    public function resolve(string $host, int $milliseconds): array
    {
        // The system resolver can block past the inspection deadline. Run it in a killable child.
        $code = <<<'PHP'
            $records = @dns_get_record($argv[1] . '.', DNS_A | DNS_AAAA);
            if ($records === false || count($records) > 64) {
                exit(1);
            }
            $addresses = [];
            foreach ($records as $record) {
                $address = $record['ip'] ?? $record['ipv6'] ?? null;
                if (is_string($address)) {
                    $addresses[] = $address;
                }
            }
            echo json_encode($addresses, JSON_THROW_ON_ERROR);
            PHP;
        $deadline = hrtime(true) + $milliseconds * 1000000;
        $process = @proc_open([\PHP_BINARY, '-n', '-r', $code, '--', $host], [1 => ['pipe', 'w']], $pipes);
        if (!\is_resource($process)) {
            throw new InspectionException('dns_failure');
        }

        $pipe = $pipes[1];
        try {
            if (!stream_set_blocking($pipe, false)) {
                throw new InspectionException('dns_failure');
            }

            $data = '';
            while (!feof($pipe)) {
                $remaining = intdiv($deadline - hrtime(true), 1000);
                if ($remaining <= 0) {
                    throw new InspectionException('time_limit');
                }

                $read = [$pipe];
                $write = $except = null;
                $ready = @stream_select($read, $write, $except, intdiv($remaining, 1000000), $remaining % 1000000);
                if ($ready === false) {
                    throw new InspectionException('dns_failure');
                }

                if ($ready === 0) {
                    throw new InspectionException('time_limit');
                }

                $chunk = fread($pipe, 4096);
                if ($chunk === false || \strlen($data . $chunk) > 4096) {
                    throw new InspectionException('dns_failure');
                }

                $data .= $chunk;
            }

            return self::decodeAddresses($data);
        } finally {
            fclose($pipe);
            proc_terminate($process, 9);
            proc_close($process);
        }
    }

    /** @return list<string> */
    private static function decodeAddresses(string $data): array
    {
        $addresses = json_decode($data, true);
        if (!\is_array($addresses) || !array_is_list($addresses)) {
            throw new InspectionException('dns_failure');
        }

        $result = [];
        foreach ($addresses as $address) {
            if (!\is_string($address)) {
                throw new InspectionException('dns_failure');
            }

            $result[] = $address;
        }

        return $result;
    }
}
