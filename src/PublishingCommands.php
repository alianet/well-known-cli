<?php

declare(strict_types=1);

namespace Alianet\WellKnownCli;

use Alianet\WellKnown\Capability\PublicationMode;
use Alianet\WellKnown\Capability\ResourceCatalog;
use Alianet\WellKnown\Document\Configuration;
use Alianet\WellKnown\Document\InvalidDocument;
use Alianet\WellKnown\Document\Standard;
use Alianet\WellKnown\Document\ValidationIssue;
use Alianet\WellKnown\Document\ValidationProfile;
use Alianet\WellKnown\Http\Ashrae;
use Alianet\WellKnown\Http\Coap;
use Alianet\WellKnown\Http\CoapEap;
use Alianet\WellKnown\Http\Dots;
use Alianet\WellKnown\Http\Edhoc;
use Alianet\WellKnown\Http\Masque;
use Alianet\WellKnown\Http\Origin;
use Alianet\WellKnown\Publication\AssessmentStatus;
use Alianet\WellKnown\Publication\UnsupportedPublication;
use Alianet\WellKnown\StaticPublishing\Change;
use Alianet\WellKnown\StaticPublishing\ChangeKind;
use Alianet\WellKnown\StaticPublishing\FilesystemGenerator;
use Alianet\WellKnown\StaticPublishing\PublicationFailed;
use Alianet\WellKnown\StaticPublishing\PublicationPlan;
use InvalidArgumentException;
use Symfony\Component\Console\Application;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\ConsoleOutputInterface;
use Symfony\Component\Console\Output\OutputInterface;

final class PublishingCommands
{
    public function register(Application $application): void
    {
        $application->addCommands([
            $this->withValidationProfile($this->command('validate', 'Validate enabled documents, redirects and service targets.'))
                ->addOption('services', null, InputOption::VALUE_REQUIRED, 'File mapping service suffixes to upstream origins.')
                ->addOption('origin', null, InputOption::VALUE_REQUIRED, 'Configured public origin to assess.')
                ->addOption('mode', null, InputOption::VALUE_REQUIRED, 'Assess static or dynamic publication.', 'static')
                ->addOption('strict', null, InputOption::VALUE_NONE, 'Fail on validation warnings.'),
            $this->withValidationProfile($this->command('render', 'Print an enabled document.'))
                ->addArgument('id', InputArgument::REQUIRED, 'Endpoint identifier.'),
            $this->publicationCommand('generate', 'Publish configured documents.')
                ->addOption('only', null, InputOption::VALUE_REQUIRED | InputOption::VALUE_IS_ARRAY, 'Endpoint ID.')
                ->addOption('dry-run', null, InputOption::VALUE_NONE, 'Preview changes without writing.')
                ->addOption('diff', null, InputOption::VALUE_NONE, 'Preview changes with SHA-256 hashes.')
                ->addOption('check', null, InputOption::VALUE_NONE, 'Fail if publication changes are pending.')
                ->addOption('force', null, InputOption::VALUE_NONE, 'Requires force support in core.'),
            $this->publicationCommand('clean', 'Remove stale files owned by the generator.')
                ->addOption('dry-run', null, InputOption::VALUE_NONE, 'Preview cleanup without writing.'),
            $this->publicationCommand('status', 'Show pending publication and cleanup changes.'),
        ]);
    }

    /** @internal */
    public static function assessmentMode(InputInterface $input): string
    {
        $mode = $input->getOption('mode');
        if ($mode !== 'static' && $mode !== 'dynamic') {
            throw new InvalidArgumentException('Expected static or dynamic assessment mode.');
        }

        return $mode;
    }

    private function command(string $name, string $description): Command
    {
        return (new Command($name))
            ->setDescription($description)
            ->addOption('config', null, InputOption::VALUE_REQUIRED, 'Path to the local configuration file.')
            ->setCode(fn(InputInterface $input, OutputInterface $output): int => $this->run($name, $input, $output));
    }

    private function publicationCommand(string $name, string $description): Command
    {
        return $this->withValidationProfile($this->command($name, $description))
            ->addOption('origin', null, InputOption::VALUE_REQUIRED, 'Configured public origin for the publication.')
            ->addOption('output', null, InputOption::VALUE_REQUIRED, 'Canonical public root directory.')
            ->addOption('state-dir', null, InputOption::VALUE_REQUIRED, 'Canonical private state directory.');
    }

    private function withValidationProfile(Command $command): Command
    {
        return $command->addOption(
            'validation-profile',
            null,
            InputOption::VALUE_REQUIRED,
            'Core publication profile (strict, development or testing).',
            ValidationProfile::Strict->value,
        );
    }

    private static function validationProfile(InputInterface $input): ValidationProfile
    {
        return ValidationProfile::tryFrom(self::requiredOption($input, 'validation-profile'))
            ?? throw new InvalidArgumentException('Unknown validation profile.');
    }

    private function run(string $name, InputInterface $input, OutputInterface $output): int
    {
        $errors = $output instanceof ConsoleOutputInterface ? $output->getErrorOutput() : $output;

        try {
            return $this->runCommand($name, $input, $output, $errors);
        } catch (UnsupportedPublication $exception) {
            self::writeIssue($errors, $exception->id, $exception->issue);

            return ExitCode::InvalidInput->value;
        } catch (ConfigurationException|InvalidArgumentException $exception) {
            $errors->writeln($exception->getMessage(), OutputInterface::OUTPUT_RAW);

            return $exception instanceof InvalidDocument ? ExitCode::Failure->value : ExitCode::InvalidInput->value;
        } catch (PublicationFailed $exception) {
            $errors->writeln($exception->getMessage(), OutputInterface::OUTPUT_RAW);
            self::writeChanges($errors, $exception->applied, 'applied ');
            self::writeChanges($errors, $exception->conflicts);

            return ExitCode::Failure->value;
        }
    }

    private function runCommand(
        string $name,
        InputInterface $input,
        OutputInterface $output,
        OutputInterface $errors,
    ): int {
        self::rejectForce($name, $input);
        $settings = (new ConfigurationLoader())->load(self::requiredOption($input, 'config'));
        $configuration = Configuration::fromArray($settings);

        return match ($name) {
            'validate' => $this->validate($configuration, $input, $errors),
            'render' => $this->render($configuration, $input, $output),
            default => $this->publish($name, $input, $output, $configuration, $settings),
        };
    }

    private static function rejectForce(string $name, InputInterface $input): void
    {
        if ($name !== 'generate' || $input->getOption('force') !== true) {
            return;
        }

        throw new InvalidArgumentException('The core filesystem generator does not support --force.');
    }

    private function validate(Configuration $configuration, InputInterface $input, OutputInterface $errors): int
    {
        $profile = self::validationProfile($input);
        $origin = self::validationOrigin($input);
        $warnings = false;
        if ($input->getOption('services') !== null) {
            $services = ServerCommand::services($input->getOption('services'));
            (new ServerSnippet(services: $services))->withProfile($profile)->validateServices(
                $origin ?? throw new InvalidArgumentException('Service validation requires --origin.'),
            );
            if (isset($services['coap'])) {
                $errors->writeln(Coap::NOTICE);
            }
            if (isset($services['ashrae'])) {
                $errors->writeln(Ashrae::NOTICE);
            }
            foreach (array_keys($services) as $id) {
                $issue = ResourceCatalog::get($id)?->publicationOriginIssue(Origin::fromString($origin), $profile);
                if ($issue === null) {
                    continue;
                }
                self::writeIssue($errors, $id, $issue);
                $warnings = true;
            }
        }
        $mode = self::assessmentMode($input);
        return self::assess($configuration, $input, $errors, $profile, $origin, $mode, $warnings);
    }

    private static function assess(
        Configuration $configuration,
        InputInterface $input,
        OutputInterface $errors,
        ValidationProfile $profile,
        ?string $origin,
        string $mode,
        bool $warnings,
    ): int {
        $documentValid = $accepted = true;
        $strictChecksPassed = !$warnings;
        $results = PublicationChecks::assessments($configuration, $origin, PublicationMode::from($mode), $profile);
        foreach ($results as $id => $result) {
            foreach ($result->issues as $issue) {
                self::writeIssue($errors, $id, $issue);
            }

            if ($result->mode !== PublicationMode::Redirect) {
                $documentValid = $documentValid && $result->document === AssessmentStatus::Accepted;
            }

            $accepted = $accepted && ($origin === null
                ? $result->document === AssessmentStatus::Accepted
                : $result->publication === AssessmentStatus::Accepted);
            $strictChecksPassed = $strictChecksPassed && $result->strictLocalChecks === AssessmentStatus::Accepted;
            $warnings = $warnings || $result->hasWarnings();
        }

        if ($origin !== null) {
            $errors->writeln('Publication mode: ' . $mode);
            self::writeValidationSummary($errors, $profile, $documentValid, $accepted, $strictChecksPassed);
        }

        return $accepted && ($input->getOption('strict') !== true || !$warnings)
            ? ExitCode::Success->value : ExitCode::Failure->value;
    }

    private static function validationOrigin(InputInterface $input): ?string
    {
        if ($input->getOption('origin') === null) {
            return null;
        }

        $origin = self::requiredOption($input, 'origin');
        Origin::fromString($origin);

        return $origin;
    }

    private static function writeValidationSummary(
        OutputInterface $errors,
        ValidationProfile $profile,
        bool $documentValid,
        bool $accepted,
        bool $strictChecksPassed,
    ): void {
        $errors->writeln([
            'Document validity: ' . ($documentValid ? 'valid' : 'invalid'),
            'Environment acceptance (' . $profile->value . '): ' . ($accepted ? 'accepted' : 'rejected'),
            'Standards compliance: ' . ($strictChecksPassed ? 'unverified' : 'failed local checks'),
            'Production readiness: unverified',
        ], OutputInterface::OUTPUT_RAW);
    }

    private static function writeIssue(OutputInterface $output, string $id, ValidationIssue $issue): void
    {
        $output->writeln(
            \sprintf('%s %s %s %s %s [%s]', $issue->severity->value, $id, $issue->path, $issue->code, $issue->message, $issue->reference),
            OutputInterface::OUTPUT_RAW,
        );
    }

    private function render(Configuration $configuration, InputInterface $input, OutputInterface $output): int
    {
        $id = $input->getArgument('id');
        if ($id === 'masque' && class_exists(Masque::class)) {
            throw new InvalidArgumentException(Masque::NOTICE);
        }
        if ($id === 'dots' && class_exists(Dots::class)) {
            throw new InvalidArgumentException(Dots::NOTICE);
        }
        if ($id === 'edhoc' && class_exists(Edhoc::class)) {
            throw new InvalidArgumentException(Edhoc::NOTICE);
        }
        if ($id === 'coap-eap' && class_exists(CoapEap::class)) {
            throw new InvalidArgumentException(CoapEap::NOTICE);
        }
        if ($id === 'coap' && class_exists(Coap::class)) {
            throw new InvalidArgumentException(Coap::NOTICE);
        }
        if (\is_string($id) && isset($configuration->routes[$id])) {
            throw new InvalidArgumentException('Redirects have no document body. Use server-config.');
        }

        if (!\is_string($id) || !isset($configuration->documents[$id])) {
            throw new InvalidArgumentException('Select a configured and enabled endpoint.');
        }

        $document = Standard::from($id)->render(
            $configuration->documents[$id],
            profile: self::validationProfile($input),
        );
        $output->write($document->body, false, OutputInterface::OUTPUT_RAW);

        return ExitCode::Success->value;
    }

    /** @param array<string, mixed> $settings */
    private function publish(
        string $name,
        InputInterface $input,
        OutputInterface $output,
        Configuration $configuration,
        array $settings,
    ): int {
        $origin = self::requiredOption($input, 'origin');
        $generator = new FilesystemGenerator(
            self::requiredOption($input, 'output'),
            self::requiredOption($input, 'state-dir'),
        );
        $selected = $name === 'generate' ? $input->getOption('only') : [];
        if (\is_array($selected) && $selected !== []) {
            $configuration = self::selectEndpoints($selected, $settings, $configuration);
        }

        $plan = PublicationPlan::fromConfiguration($configuration, $origin, profile: self::validationProfile($input));
        $check = $name === 'generate' && $input->getOption('check') === true;
        $diff = $name === 'generate' && $input->getOption('diff') === true;
        $changes = self::publicationChanges($generator, $plan, $name, $input, $check || $diff, $selected !== []);

        self::writeChanges($output, $changes, hashes: $diff);
        return self::publicationExitCode($changes, $check);
    }

    /**
     * @param array<array-key, mixed> $selected
     * @param array<string, mixed> $settings
     */
    private static function selectEndpoints(array $selected, array $settings, Configuration $configuration): Configuration
    {
        $endpoints = $settings['endpoints'] ?? [];
        $filtered = [];
        foreach ($selected as $id) {
            if (!\is_string($id) || !isset($configuration->documents[$id]) || !\is_array($endpoints)) {
                throw new InvalidArgumentException('--only requires configured and enabled endpoint IDs.');
            }

            $filtered[$id] = $endpoints[$id] ?? null;
        }

        return Configuration::fromArray(['endpoints' => $filtered]);
    }

    /** @return array<int, Change> */
    private static function publicationChanges(
        FilesystemGenerator $generator,
        PublicationPlan $plan,
        string $name,
        InputInterface $input,
        bool $preview,
        bool $filtered,
    ): array {
        if ($preview || $name === 'status' || $input->getOption('dry-run') === true) {
            return self::previewChanges($generator, $plan, $name, $filtered);
        }

        return $name === 'clean' ? $generator->clean($plan) : $generator->generate($plan);
    }

    /** @return array<int, Change> */
    private static function previewChanges(
        FilesystemGenerator $generator,
        PublicationPlan $plan,
        string $name,
        bool $filtered,
    ): array {
        $changes = $generator->diff($plan);
        // A filtered plan makes other manifest entries look stale. They are outside --only.
        return match (true) {
            $name === 'generate' && $filtered => array_filter(
                $changes,
                static fn(Change $change): bool => isset($plan->files[$change->path]),
            ),
            $name === 'clean' => array_filter($changes, static fn(Change $change): bool => $change->desiredHash === null),
            default => $changes,
        };
    }

    /** @param array<int, Change> $changes */
    private static function publicationExitCode(array $changes, bool $check): int
    {
        foreach ($changes as $change) {
            if ($change->kind === ChangeKind::Conflict || $check) {
                return ExitCode::Failure->value;
            }
        }

        return ExitCode::Success->value;
    }

    private static function requiredOption(InputInterface $input, string $name): string
    {
        $value = $input->getOption($name);
        if (!\is_string($value) || trim($value) === '') {
            throw new InvalidArgumentException('Provide --' . $name . '.');
        }

        return $value;
    }

    /** @param array<int, Change> $changes */
    private static function writeChanges(
        OutputInterface $output,
        array $changes,
        string $prefix = '',
        bool $hashes = false,
    ): void {
        foreach ($changes as $change) {
            $line = $prefix . $change->kind->value . ' ' . $change->path;
            if ($hashes) {
                $line .= \sprintf(
                    ' recorded=%s current=%s desired=%s',
                    $change->recordedHash ?? '-',
                    $change->currentHash ?? '-',
                    $change->desiredHash ?? '-',
                );
            }

            $output->writeln($line, OutputInterface::OUTPUT_RAW);
        }
    }
}
