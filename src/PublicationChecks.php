<?php

declare(strict_types=1);

namespace Alianet\WellKnownCli;

use Alianet\WellKnown\Capability\PublicationMode;
use Alianet\WellKnown\Configuration\RedirectRoute;
use Alianet\WellKnown\Document\Configuration;
use Alianet\WellKnown\Document\ValidationProfile;
use Alianet\WellKnown\Publication\AssessmentStatus;
use Alianet\WellKnown\Publication\PublicationAssessment;
use Alianet\WellKnown\Publication\PublicationAssessor;
use DateTimeImmutable;
use InvalidArgumentException;

/** @internal */
final class PublicationChecks
{
    /** @return iterable<string, PublicationAssessment> */
    public static function assessments(
        Configuration $configuration,
        ?string $origin,
        PublicationMode $mode,
        ValidationProfile $profile,
    ): iterable {
        $now = new DateTimeImmutable();
        foreach ($configuration->documents as $id => $document) {
            yield $id => PublicationAssessor::document($document, $origin, $mode, $profile, $now);
        }

        // Without an origin Core has already checked the route structure and target.
        if ($origin === null) {
            return;
        }

        foreach (self::routes($configuration) as $id => $redirect) {
            yield $id => $redirect->assess($origin, $profile);
        }
    }

    /** @return array<string, RedirectRoute> Paths relative to the public root. */
    public static function redirects(
        Configuration $configuration,
        string $origin,
        ValidationProfile $profile = ValidationProfile::Strict,
    ): array {
        $paths = [];
        foreach (self::routes($configuration) as $id => $redirect) {
            $result = $redirect->assess($origin, $profile);
            if ($result->publication !== AssessmentStatus::Accepted || $result->path === null) {
                throw new InvalidArgumentException($id . ': ' . ($result->issues[0]->message ?? 'Invalid redirect.'));
            }

            $paths[substr($result->path, 1)] = $redirect;
        }

        return $paths;
    }

    /** @return array<string, RedirectRoute> */
    private static function routes(Configuration $configuration): array
    {
        return class_exists(RedirectRoute::class) ? $configuration->routes : [];
    }
}
