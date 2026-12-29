<?php

declare(strict_types=1);

namespace Alianet\WellKnownCli;

use Alianet\WellKnown\Capability\PublicationMode;
use Alianet\WellKnown\Capability\RegistryCoverage;
use Alianet\WellKnown\Capability\ResourceCatalog;
use Alianet\WellKnown\Document\Configuration;
use Alianet\WellKnown\Document\Standard;
use Alianet\WellKnown\Document\ValidationProfile;
use Alianet\WellKnown\Http\Origin;
use Alianet\WellKnown\Publication\AssessmentStatus;
use Alianet\WellKnown\Publication\PublicationAssessment;
use Alianet\WellKnown\Registry\Entry;
use Alianet\WellKnown\Registry\Registry;
use Alianet\WellKnown\StaticPublishing\PublicationPlan;
use Alianet\WellKnownCli\Inspection\Inspector;
use Alianet\WellKnownCli\Inspection\WireInspection;
use InvalidArgumentException;
use JsonException;
use Symfony\Component\Console\Application;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Helper\QuestionHelper;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\ConsoleOutputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Question\Question;
use Symfony\Component\Yaml\Yaml;

final readonly class WizardCommands
{
    public function __construct(private ?Inspector $inspector = null) {}

    public function register(Application $application): void
    {
        $inspect = $this->command('inspect', 'Check configured documents and redirects over HTTPS.')
            ->addArgument('origin', InputArgument::REQUIRED)
            ->addOption('wire', null, InputOption::VALUE_NONE, 'Assess final document bytes and headers with Core Wire.')
            ->addOption('configured-only', null, InputOption::VALUE_NONE, 'Limit checks to configured endpoints.')
            ->addOption(
                'optional',
                null,
                InputOption::VALUE_REQUIRED | InputOption::VALUE_IS_ARRAY,
                'Optional endpoint ID.',
            );
        $commands = [
            $inspect,
            $this->command('doctor', 'Check the local environment and optionally validate configuration.')
                ->addOption('origin', null, InputOption::VALUE_REQUIRED, 'Configured public origin to assess.')
                ->addOption('mode', null, InputOption::VALUE_REQUIRED, 'Assess static or dynamic publication.', 'static')
                ->addOption('validation-profile', null, InputOption::VALUE_REQUIRED, 'Core profile.', 'strict')
                ->addOption('strict', null, InputOption::VALUE_NONE, 'Fail on validation warnings.'),
            $this->command('registry:info', 'Summarize the bundled registry.', false),
            $this->command('config:diff', 'Compare two local configuration files.')
                ->addArgument('candidate', InputArgument::REQUIRED),
            $this->command('config:upgrade', 'Preview adding missing definitions in their disabled state.'),
            $this->endpointCommand('configure', 'Preview endpoint settings supplied as JSON.')
                ->addOption('settings', null, InputOption::VALUE_REQUIRED, 'JSON mapping of fields to set.'),
            $this->endpointCommand('enable', 'Preview enabling a configured endpoint.'),
            $this->endpointCommand('disable', 'Preview disabling an endpoint.'),
        ];
        $application->addCommands($commands);
    }

    private function endpointCommand(string $name, string $description): Command
    {
        return $this->command($name, $description)->addArgument('id', InputArgument::REQUIRED);
    }

    private function command(string $name, string $description, bool $config = true): Command
    {
        $command = (new Command($name))
            ->setDescription($description)
            ->addOption('format', null, InputOption::VALUE_REQUIRED, 'Output format (text or json).', 'text');
        if ($config) {
            $command->addOption('config', null, InputOption::VALUE_REQUIRED, 'Local configuration file.');
        }

        return $command->setCode(
            fn(InputInterface $input, OutputInterface $output): int => $this->run($command, $name, $input, $output),
        );
    }

    private function run(Command $command, string $name, InputInterface $input, OutputInterface $output): int
    {
        $errors = $output instanceof ConsoleOutputInterface ? $output->getErrorOutput() : $output;
        try {
            $format = self::outputFormat($input);

            [$report, $success] = match ($name) {
                'registry:info' => [$this->registryInfo(), true],
                'doctor' => $this->doctor($input),
                'inspect' => $this->inspect($input),
                default => [$this->preview($command, $name, $input, $errors), true],
            };
            self::writeReport($output, $report, $format);

            return $success ? ExitCode::Success->value : ExitCode::Failure->value;
        } catch (ConfigurationException|InvalidArgumentException|JsonException $exception) {
            $errors->writeln($exception->getMessage(), OutputInterface::OUTPUT_RAW);

            return ExitCode::InvalidInput->value;
        }
    }

    private static function outputFormat(InputInterface $input): string
    {
        $format = $input->getOption('format');
        if ($format !== 'text' && $format !== 'json') {
            throw new InvalidArgumentException('Expected an output format of text or json.');
        }

        return $format;
    }

    /** @param array<string, mixed> $report */
    private static function writeReport(OutputInterface $output, array $report, string $format): void
    {
        if ($format === 'json') {
            $output->writeln(self::json($report), OutputInterface::OUTPUT_RAW);

            return;
        }

        foreach ($report as $field => $value) {
            $output->writeln($field . ' ' . self::json($value), OutputInterface::OUTPUT_RAW);
        }
    }

    /** @return array{array<string, mixed>, bool} */
    private function inspect(InputInterface $input): array
    {
        $origin = $input->getArgument('origin');
        if (!\is_string($origin)) {
            throw new InvalidArgumentException('Specify an HTTPS origin.');
        }

        $configuration = Configuration::fromArray($this->load($input->getOption('config')));
        if (isset($configuration->documents['http-opportunistic'])) {
            throw new InvalidArgumentException('HTTPS inspection cannot verify http-opportunistic over an HTTP alternative service.');
        }

        $plan = PublicationPlan::fromConfiguration($configuration, $origin);
        $redirects = PublicationChecks::redirects($configuration, $origin);
        $optionalPaths = self::optionalPaths($input, $configuration);
        $wire = $input->getOption('wire') === true ? WireInspection::fromConfiguration($configuration) : null;
        $rows = $plan->files === [] && $redirects === []
            ? [] : ($this->inspector ?? Inspector::native())->inspectEndpoints($plan, $optionalPaths, $redirects, $wire);
        $success = array_diff(array_column($rows, 'result'), ['ok', 'missing_optional']) === [];
        $reports = array_column($rows, 'wire');
        $outcomes = array_column($reports, 'outcome');
        $headers = array_column(array_column($reports, 'headers'), 'outcome');
        $success = $success && array_diff($headers, ['ok', 'warning', 'not_applicable']) === [];
        $success = $success && array_diff($outcomes, ['parsed', 'opaque', 'not_applicable']) === [];

        return [['origin' => $plan->origin, 'endpoints' => $rows], $success];
    }

    /** @return list<string> */
    private static function optionalPaths(InputInterface $input, Configuration $configuration): array
    {
        $optional = $input->getOption('optional');
        $paths = [];
        foreach (\is_array($optional) ? $optional : [] as $id) {
            if (!\is_string($id) || (!isset($configuration->documents[$id]) && !isset($configuration->routes[$id]))) {
                throw new InvalidArgumentException('Optional endpoints must be configured and enabled.');
            }

            // PublicationPlan has already rejected non-root discovery identifiers.
            $paths[] = substr(ResourceCatalog::get($id)->basePath ?? '', 1);
        }

        return $paths;
    }

    /** @return array{array<string, mixed>, bool} */
    private function doctor(InputInterface $input): array
    {
        $path = $input->getOption('config');
        $report = [
            'php' => \PHP_VERSION,
            'httpsInspection' => Inspector::available(),
            'yaml' => class_exists(Yaml::class),
            'configuration' => 'not_checked',
            'invalidEndpoints' => [],
        ];
        if ($path === null) {
            return [$report, true];
        }

        [$configuration, $issues, $assessments, $warnings] = $this->doctorAssessment($input, $path);
        $report['configuration'] = $configuration;
        $report['invalidEndpoints'] = $issues;
        if ($assessments !== null) {
            $report['assessments'] = $assessments;
        }

        return [$report, $issues === [] && ($input->getOption('strict') !== true || !$warnings)];
    }

    /** @return array{string, list<string>, ?list<PublicationAssessment>, bool} */
    private function doctorAssessment(InputInterface $input, mixed $path): array
    {
        $configuration = Configuration::fromArray($this->load($path));
        $origin = $input->getOption('origin');
        if ($origin !== null) {
            $origin = \is_string($origin) ? $origin : '';
            Origin::fromString($origin);
        }

        $mode = PublishingCommands::assessmentMode($input);
        $profile = $input->getOption('validation-profile');
        $profile = (\is_string($profile) ? ValidationProfile::tryFrom($profile) : null)
            ?? throw new InvalidArgumentException('Unknown validation profile.');
        return self::assessEndpoints($configuration, $origin, PublicationMode::from($mode), $profile);
    }

    /** @return array{string, list<string>, list<PublicationAssessment>, bool} */
    private static function assessEndpoints(
        Configuration $configuration,
        ?string $origin,
        PublicationMode $mode,
        ValidationProfile $profile,
    ): array {
        $issues = [];
        $assessments = [];
        $warnings = false;
        foreach (PublicationChecks::assessments($configuration, $origin, $mode, $profile) as $id => $assessment) {
            $assessments[] = $assessment;
            $warnings = $warnings || $assessment->hasWarnings();
            $status = $origin === null ? $assessment->document : $assessment->publication;
            if ($status === AssessmentStatus::Accepted) {
                continue;
            }

            $issues[] = $id;
        }

        return [$issues === [] ? 'valid' : 'invalid', $issues, $assessments, $warnings];
    }

    /** @return array<string, mixed> */
    private function registryInfo(): array
    {
        $registry = Registry::default();
        $entries = $registry->all();
        $vendors = \count(array_filter($entries, static fn(Entry $entry): bool => $entry->status === null));
        $coverage = RegistryCoverage::forRegistry($registry);

        return [
            'ianaEntries' => $coverage->total,
            'handledEntries' => $coverage->handled,
            'missingEntries' => $coverage->missing,
            'vendorEntries' => $vendors,
            'catalogLevel' => Entry::SUPPORT_LEVEL,
            'staticDefinitions' => \count(Standard::cases()),
        ];
    }

    /** @return array<string, mixed> */
    private function preview(Command $command, string $name, InputInterface $input, OutputInterface $errors): array
    {
        $before = $this->load($input->getOption('config'));
        if ($name === 'config:diff') {
            $after = $this->load($input->getArgument('candidate'));

            return ['changes' => self::diff($before, $after)];
        }

        $after = $before;
        $endpoints = \array_key_exists('endpoints', $before) ? $before['endpoints'] : [];
        if (!\is_array($endpoints)) {
            throw new InvalidArgumentException('Expected an endpoints mapping.');
        }

        if ($name === 'config:upgrade') {
            $template = new ConfigurationTemplate([...ResourceCatalog::staticDocuments(), ...Profile::Redirects->definitions()]);
            $endpoints += (array) $template->data()['endpoints'];
        } else {
            $endpoints = $this->updateEndpoint($command, $name, $input, $errors, $endpoints);
        }

        $after['endpoints'] = $endpoints;

        return ['changes' => self::diff($before, $after), 'written' => false];
    }

    /**
     * @param array<array-key, mixed> $endpoints
     * @return array<array-key, mixed>
     */
    private function updateEndpoint(
        Command $command,
        string $name,
        InputInterface $input,
        OutputInterface $errors,
        array $endpoints,
    ): array {
        $id = $input->getArgument('id');
        $resource = \is_string($id) ? ResourceCatalog::get($id) : null;
        if ($resource === null || $resource->publicationModes() === []) {
            throw new InvalidArgumentException('Unknown configurable endpoint.');
        }

        $id = $resource->id;
        $existing = \array_key_exists($id, $endpoints) ? $endpoints[$id] : ['enabled' => false];
        if (!\is_array($existing)) {
            throw new InvalidArgumentException('Expected an endpoint settings mapping.');
        }

        $updated = match ($name) {
            'configure' => array_replace($existing, $this->settings($command, $input, $errors, $resource->specificationReference)),
            default => array_replace($existing, ['enabled' => $name === 'enable']),
        };
        if (\in_array(PublicationMode::Redirect, $resource->publicationModes(), true)) {
            $updated += ['mode' => 'redirect'];
        }

        self::validateUpdate($id, $updated);

        $endpoints[$id] = $updated;

        return $endpoints;
    }

    /** @param array<array-key, mixed> $updated */
    private static function validateUpdate(string $id, array $updated): void
    {
        $document = Configuration::fromArray(['endpoints' => [$id => $updated]])->documents[$id] ?? null;
        if ($document === null || Standard::from($id)->validate($document)->isValid()) {
            return;
        }

        throw new InvalidArgumentException('The proposed enabled endpoint failed core validation.');
    }

    /** @return array<array-key, mixed> */
    private function settings(
        Command $command,
        InputInterface $input,
        OutputInterface $errors,
        string $reference,
    ): array {
        $value = $input->getOption('settings');
        if ($value === null && $input->isInteractive()) {
            $question = new Question('Enter a JSON settings object. Reference ' . $reference . "\n");
            $helper = $command->getHelper('question');
            if ($helper instanceof QuestionHelper) {
                $value = $helper->ask($input, $errors, $question);
            }
        }

        if (!\is_string($value) || !str_starts_with(ltrim($value), '{')) {
            throw new InvalidArgumentException('Supply a JSON object with --settings.');
        }

        $settings = json_decode($value, true, flags: \JSON_THROW_ON_ERROR);
        if (!\is_array($settings) || \array_key_exists('enabled', $settings) || \array_key_exists('mode', $settings)) {
            throw new InvalidArgumentException(
                'Supply endpoint fields only. Use enable or disable to change activation.',
            );
        }

        return $settings;
    }

    /** @return array<string, mixed> */
    private function load(mixed $path): array
    {
        if (!\is_string($path) || $path === '') {
            throw new InvalidArgumentException('Specify a local configuration file.');
        }

        return (new ConfigurationLoader())->load($path);
    }

    /**
     * @param array<array-key, mixed> $before
     * @param array<array-key, mixed> $after
     * @param list<int|string> $parent
     * @return list<array<string, mixed>>
     */
    private static function diff(array $before, array $after, array $parent = []): array
    {
        if (\count($parent) > 64) {
            throw new InvalidArgumentException('Configuration is too deeply nested to compare.');
        }

        $changes = [];
        foreach (array_keys($before + $after) as $key) {
            $path = [...$parent, $key];
            if (!\array_key_exists($key, $before)) {
                $changes[] = ['operation' => 'add', 'path' => $path, 'value' => $after[$key]];
            } elseif (!\array_key_exists($key, $after)) {
                $changes[] = ['operation' => 'remove', 'path' => $path];
            } elseif ($before[$key] !== $after[$key]) {
                if (
                    \is_array($before[$key]) && \is_array($after[$key])
                    && !array_is_list($before[$key]) && !array_is_list($after[$key])
                ) {
                    array_push($changes, ...self::diff($before[$key], $after[$key], $path));
                } else {
                    $changes[] = ['operation' => 'replace', 'path' => $path, 'value' => $after[$key]];
                }
            }
        }

        return $changes;
    }

    private static function json(mixed $value): string
    {
        return json_encode($value, \JSON_THROW_ON_ERROR | \JSON_UNESCAPED_SLASHES);
    }
}
