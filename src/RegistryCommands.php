<?php

declare(strict_types=1);

namespace Alianet\WellKnownCli;

use Alianet\WellKnown\Capability\ResourceCapability;
use Alianet\WellKnown\Capability\ResourceCatalog;
use Alianet\WellKnown\Document\Standard;
use Alianet\WellKnown\Http\Ashrae;
use Alianet\WellKnown\Http\Brski;
use Alianet\WellKnown\Http\Coap;
use Alianet\WellKnown\Http\Masque;
use Alianet\WellKnown\Http\Mercure;
use Alianet\WellKnown\Http\Thread;
use Alianet\WellKnown\Registry\Entry;
use Alianet\WellKnown\Registry\Registry;
use InvalidArgumentException;
use Symfony\Component\Console\Application;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Command\ListCommand;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\ConsoleOutputInterface;
use Symfony\Component\Console\Output\OutputInterface;

final class RegistryCommands
{
    /**
     * @var array<string, list<ResourceCapability>>
     */
    private array $resources = [];

    public function register(Application $application): void
    {
        $commands = new ListCommand();
        $commands->setName('commands');
        $application->addCommands([
            $commands,
            $this->command('list', 'List registered suffixes and vendor extensions.'),
            $this->command('describe', 'Describe a catalog suffix or a concrete resource.', 'id')
                ->addOption('capability', null, InputOption::VALUE_NONE, 'Look up a concrete resource ID.'),
            $this->command('search', 'Search catalog suffixes.', 'term'),
            $this->command('init', 'Print a disabled configuration or its JSON Schema.')
                ->addOption('full', null, InputOption::VALUE_NONE, 'Include all configurable documents and redirects.')
                ->addOption('profile', null, InputOption::VALUE_REQUIRED, 'Use a named profile.')
                ->addOption('schema', null, InputOption::VALUE_NONE, 'Print the disabled template schema.')
                ->addOption('authoring-schema', null, InputOption::VALUE_NONE, 'Print the editable authoring schema.'),
            $this->command('profile', 'List profiles or print a disabled profile configuration.', 'name'),
        ]);
        $application->setDefaultCommand('commands');
    }

    private function command(string $name, string $description, ?string $argument = null): Command
    {
        $command = (new Command($name))
            ->setDescription($description)
            ->addOption('format', null, InputOption::VALUE_REQUIRED, 'Output format.')
            ->setCode(fn(InputInterface $input, OutputInterface $output): int => $this->run($name, $input, $output));
        if ($argument !== null) {
            $command->addArgument($argument, $name === 'profile' ? InputArgument::OPTIONAL : InputArgument::REQUIRED);
        }

        return $command;
    }

    private function run(string $name, InputInterface $input, OutputInterface $output): int
    {
        try {
            $format = $input->getOption('format');
            $body = match ($name) {
                'init' => $this->init($input, $format),
                'profile' => $this->profile($input, $format),
                'describe' => $input->getOption('capability') === true
                    ? $this->capability($input->getArgument('id'), $format)
                    : $this->describe(Registry::default(), $input->getArgument('id'), $format),
                default => $this->catalog($name, $input, $format),
            };
        } catch (InvalidArgumentException $exception) {
            $errors = $output instanceof ConsoleOutputInterface ? $output->getErrorOutput() : $output;
            $errors->writeln($exception->getMessage(), OutputInterface::OUTPUT_RAW);

            return ExitCode::InvalidInput->value;
        }

        $output->write($body, false, OutputInterface::OUTPUT_RAW);

        return ExitCode::Success->value;
    }

    private function catalog(string $name, InputInterface $input, mixed $format): string
    {
        self::checkFormat($format, 'text', 'json');
        $registry = Registry::default();
        $entries = $registry->all();
        if ($name === 'search') {
            $term = $input->getArgument('term');
            if (!\is_string($term) || trim($term) === '') {
                throw new InvalidArgumentException('Search term must not be blank.');
            }

            $entries = $registry->search($term);
        }

        if ($format === 'json') {
            return self::json(array_map($this->row(...), $entries));
        }

        if ($name === 'list') {
            $lines = [];
            foreach ($entries as $entry) {
                $row = $this->row($entry);
                $lines[] = implode("\t", [
                    $entry->suffix,
                    $row['implementationLevel'],
                    implode(', ', $row['corePublicationModes']),
                    implode(', ', $row['basePaths']),
                    $row['applicationRequirement'] ?? '',
                ]);
            }

            return implode("\n", $lines) . "\n";
        }

        return $entries === [] ? '' : implode("\n", array_column($entries, 'suffix')) . "\n";
    }

    private function describe(Registry $registry, mixed $id, mixed $format): string
    {
        self::checkFormat($format, 'text', 'json');
        $entry = \is_string($id) ? $registry->get($id) : null;
        if ($entry === null) {
            if (\is_string($id) && ResourceCatalog::get($id) !== null) {
                throw new InvalidArgumentException('Unknown catalog suffix. Try describe ' . $id . ' --capability.');
            }

            throw new InvalidArgumentException('Unknown catalog suffix.');
        }

        return self::describeRow($this->row($entry), $format);
    }

    private function capability(mixed $id, mixed $format): string
    {
        self::checkFormat($format, 'text', 'json');
        $capability = \is_string($id) ? ResourceCatalog::get($id) : null;
        if ($capability === null) {
            throw new InvalidArgumentException('Unknown concrete resource ID.');
        }

        return self::describeRow([
            'id' => $capability->id,
            'applicationRequirement' => self::requirement($capability->id),
            'basePath' => $capability->basePath,
            'pathStrategy' => $capability->pathStrategy->value,
            'classification' => $capability->classification,
            'registrationSuffix' => $capability->registrationSuffix,
            'specificationVersion' => $capability->specificationVersion,
            'specificationReference' => $capability->specificationReference,
            'implementationLevel' => $capability->implementationLevel,
            'authoringCoverage' => $capability->authoringCoverage,
            'consumerLevel' => $capability->consumerLevel->value,
            'corePublicationModes' => array_column($capability->publicationModes(), 'value'),
            'mediaType' => $capability->mediaType,
            'httpMethods' => $capability->httpMethods(),
        ], $format);
    }

    /** @param array<string, string|list<string>|null> $row */
    private static function describeRow(array $row, mixed $format): string
    {
        if ($format === 'json') {
            return self::json($row);
        }

        $lines = [];
        foreach ($row as $key => $value) {
            if ($value === null || $value === '') {
                continue;
            }

            $lines[] = $key . ': ' . (\is_array($value) ? implode(', ', $value) : $value);
        }

        return implode("\n", $lines) . "\n";
    }

    private static function requirement(string $id): ?string
    {
        if ($id === 'mercure' && class_exists(Mercure::class)) {
            return Mercure::NOTICE . ' Delegate the exact hub path via server-config --services.';
        }
        if ($id === 'masque' && class_exists(Masque::class)) {
            return Masque::NOTICE . ' Delegate HTTP/1.1 via server-config --services.';
        }
        if ($id === 'coap' && class_exists(Coap::class)) {
            return Coap::NOTICE . ' Delegate the HTTP GET handshake via server-config --services.';
        }
        if ($id === 'ashrae' && class_exists(Ashrae::class)) {
            return Ashrae::NOTICE . ' Delegate GET via server-config --services.';
        }
        if ($id === 'thread' && class_exists(Thread::class)) {
            return Thread::NOTICE . ' For HTTP only, delegate the exact path via server-config --services.';
        }
        return CoapOnly::notice($id) ?? self::providerRequirement($id);
    }

    private static function providerRequirement(string $id): ?string
    {
        if ($id === 'cyclic-trigger') {
            return 'Proxy POST {} (application/json) to an application provider via server-config --services. Check fault even on HTTP 200.';
        }
        if ($id === 'looking-glass') {
            return 'Proxy Looking Glass v1 GET/HEAD via server-config --services to an HTTPS application provider. '
                . 'The application authorizes diagnostics and returns application/json (JSend).';
        }
        if ($id === 'idp-proxy') {
            return 'Proxy WebRTC GET/HEAD via server-config --services to an HTTPS application provider. '
                . 'Use upstream and protocols (default only if omitted). Serve trusted text/javascript without request interpolation.';
        }
        if ($id === 'hoba') {
            return 'Proxy HOBA POST register, logout and getchal via server-config --services to an HTTPS application provider. '
                . 'Registration uses application/x-www-form-urlencoded with pub. Never cache challenges.';
        }
        if ($id === 'est') {
            return 'Proxy EST via server-config --services to an HTTPS application provider. GET/HEAD cacerts and csrattrs, '
                . 'POST simpleenroll and simplereenroll (application/pkcs10). Optional CA labels. CoAP is external.';
        }
        if ($id === 'cmp') {
            return 'Proxy CMP POST (application/pkixcmp) to an application provider via server-config --services. Profiles use /p/{name}.';
        }
        if ($id === 'brski' && class_exists(Brski::class)) {
            return 'Delegate BRSKI operations via server-config --services. The application provider validates artifacts and decides vouchers. '
                . 'Only requestvoucher supports redirect.';
        }

        return self::lookupRequirement($id);
    }

    private static function lookupRequirement(string $id): ?string
    {
        if ($id === 'stun-key') {
            return 'Proxy GET/HEAD with service and name via server-config --services. Require mutual TLS and an application provider '
                . 'that authorizes the certificate and returns application/json with no-store. Disable logging and buffering.';
        }
        if ($id === 'ohttp-gateway') {
            return 'Proxy GET/HEAD (Accept: application/ohttp-keys) and POST (message/ohttp-req to message/ohttp-res) '
                . 'via server-config --services. The application provider handles encryption and sends no-store.';
        }
        if ($id === 'ni') {
            return 'Proxy GET/HEAD via server-config --services to an application provider that verifies the digest or redirects safely.';
        }
        if ($id === 'pki-validation') {
            return 'Proxy GET/HEAD via server-config --services to an application provider serving text/plain CA proofs by origin and filename.';
        }
        if ($id === 'genid') {
            return 'Proxy GET/HEAD RDF Skolem IRI lookups via server-config --services to an application provider. Unknown IDs return 404.';
        }
        return self::challengeRequirement($id);
    }

    private static function challengeRequirement(string $id): ?string
    {
        if ($id === 'appspecific') {
            return 'Map each lowercase reverse DNS name to an application provider via server-config --services.';
        }
        if ($id === 'acme-challenge') {
            return 'HTTP-01 requires an application provider or a delegated upstream via server-config --services.';
        }

        return $id === 'webfinger' ? 'WebFinger requires an application provider for resource queries.' : null;
    }

    /**
     * @return array{implementationLevel: string, corePublicationModes: list<string>, basePaths: list<string>,
     *     applicationRequirement: ?string, ...<string, string|null>}
     */
    private function row(Entry $entry): array
    {
        $definition = Standard::tryFrom($entry->suffix);

        $paths = [];
        $modes = [];
        $level = Entry::SUPPORT_LEVEL;
        if ($this->resources === []) {
            foreach (ResourceCatalog::all() as $resource) {
                $this->resources[$resource->registrationSuffix ?? $resource->id][] = $resource;
            }
        }

        foreach ($this->resources[$entry->suffix] ?? [] as $resource) {
            $paths[] = $resource->basePath;
            $level = max($level, $resource->implementationLevel);
            array_push($modes, ...array_column($resource->publicationModes(), 'value'));
        }

        return [
            'implementationLevel' => $level,
            'corePublicationModes' => array_values(array_unique($modes)),
            'basePaths' => $paths,
            'applicationRequirement' => self::requirement($entry->suffix),
            'suffix' => $entry->suffix,
            'category' => $entry->category->value,
            'status' => $entry->status?->value,
            'reference' => $entry->reference,
            'controller' => $entry->controller,
            'relatedInformation' => $entry->relatedInformation,
            'dateRegistered' => $entry->dateRegistered,
            'dateModified' => $entry->dateModified,
            'catalogLevel' => Entry::SUPPORT_LEVEL,
            'staticDocumentReference' => $definition?->reference(),
        ];
    }

    private function init(InputInterface $input, mixed $format): string
    {
        $full = $input->getOption('full') === true;
        $profile = $input->getOption('profile');
        if ($full === ($profile !== null)) {
            throw new InvalidArgumentException('Specify exactly one of --full or --profile.');
        }

        $definitions = $full
            ? [...ResourceCatalog::staticDocuments(), ...Profile::Redirects->definitions()]
            : self::findProfile($profile)->definitions();
        $template = new ConfigurationTemplate($definitions);
        if ($input->getOption('authoring-schema') === true) {
            self::checkFormat($format, 'json');
            if ($input->getOption('schema') === true) {
                throw new InvalidArgumentException('Choose one schema export.');
            }

            return self::json($template->authoringSchema());
        }

        if ($input->getOption('schema') === true) {
            self::checkFormat($format, 'json');

            return self::json($template->schema());
        }

        return $this->template($template, $format);
    }

    private function profile(InputInterface $input, mixed $format): string
    {
        $name = $input->getArgument('name');
        if ($name !== null) {
            return $this->template(new ConfigurationTemplate(self::findProfile($name)->definitions()), $format);
        }

        self::checkFormat($format, 'text', 'json');
        $profiles = array_column(Profile::cases(), 'value');

        return $format === 'json' ? self::json($profiles) : implode("\n", $profiles) . "\n";
    }

    private function template(ConfigurationTemplate $template, mixed $format): string
    {
        self::checkFormat($format, 'yaml', 'json');

        return $format === 'json' ? self::json($template->data()) : $template->yaml();
    }

    private static function findProfile(mixed $name): Profile
    {
        $profile = \is_string($name) ? Profile::tryFrom($name) : null;

        return $profile ?? throw new InvalidArgumentException('Unknown configuration profile.');
    }

    private static function checkFormat(mixed $format, string ...$allowed): void
    {
        if ($format !== null && !\in_array($format, $allowed, true)) {
            throw new InvalidArgumentException('Expected an output format of ' . implode(' or ', $allowed) . '.');
        }
    }

    /** @param array<array-key, mixed> $data */
    private static function json(array $data): string
    {
        return json_encode($data, \JSON_THROW_ON_ERROR | \JSON_PRETTY_PRINT | \JSON_UNESCAPED_SLASHES) . "\n";
    }
}
