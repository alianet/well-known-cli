<?php

declare(strict_types=1);

namespace Alianet\WellKnownCli\Inspection;

final readonly class Response
{
    /** @param array<string, list<string>> $headers */
    public function __construct(public int $status, private array $headers, public string $body) {}

    /** @return list<string> */
    public function values(string $name): array
    {
        return $this->headers[$name] ?? [];
    }

    public function header(string $name): ?string
    {
        $values = $this->values($name);

        return \count($values) === 1 ? $values[0] : null;
    }
}
