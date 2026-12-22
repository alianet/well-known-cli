<?php

declare(strict_types=1);

namespace Alianet\WellKnownCli;

use Alianet\WellKnown\Document\Configuration;
use Alianet\WellKnown\Document\InvalidDocument;
use Alianet\WellKnown\Document\ValidationProfile;
use Alianet\WellKnown\StaticPublishing\PublicationPlan;
use InvalidArgumentException;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\ConsoleOutputInterface;
use Symfony\Component\Console\Output\OutputInterface;

final class ServerCommand extends Command
{
    public function __construct()
    {
        parent::__construct('server-config');

        $this->setDescription('Print a virtual host snippet for documents, redirects and services.')
            ->addArgument('server', InputArgument::REQUIRED, 'apache or nginx')
            ->addOption('config', null, InputOption::VALUE_REQUIRED, 'Path to the local configuration file.')
            ->addOption('services', null, InputOption::VALUE_REQUIRED, 'File mapping service suffixes to upstream origins.')
            ->addOption('origin', null, InputOption::VALUE_REQUIRED, 'Configured public origin for the publication.')
            ->addOption(
                'validation-profile',
                null,
                InputOption::VALUE_REQUIRED,
                'Validation profile: strict, development or testing.',
                ValidationProfile::Strict->value,
            )
            ->addOption('legacy-security-redirect', null, InputOption::VALUE_NONE, 'Redirect /security.txt.');
    }

    /** @return array<string, mixed> */
    public static function services(mixed $file): array
    {
        if ($file === null) {
            return [];
        }
        if (!\is_string($file)) {
            throw new InvalidArgumentException('Expected a services file.');
        }

        return (new ConfigurationLoader())->load($file);
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        try {
            $config = $input->getOption('config');
            $origin = $input->getOption('origin');
            $profile = $input->getOption('validation-profile');
            $server = $input->getArgument('server');
            if (!\is_string($config) || $config === '' || !\is_string($origin) || !\is_string($server)) {
                throw new InvalidArgumentException('Provide a server, --config and --origin.');
            }

            $validationProfile = \is_string($profile) ? ValidationProfile::tryFrom($profile) : null;
            if ($validationProfile === null) {
                throw new InvalidArgumentException('Unknown validation profile.');
            }

            $configuration = Configuration::fromArray((new ConfigurationLoader())->load($config));
            $plan = PublicationPlan::fromConfiguration($configuration, $origin, profile: $validationProfile);
            $snippet = (new ServerSnippet(
                PublicationChecks::redirects($configuration, $origin, $validationProfile),
                self::services($input->getOption('services')),
            ))->withProfile($validationProfile)->render(
                $server,
                $plan,
                $input->getOption('legacy-security-redirect') === true,
            );
        } catch (ConfigurationException|InvalidArgumentException $exception) {
            $errors = $output instanceof ConsoleOutputInterface ? $output->getErrorOutput() : $output;
            $errors->writeln($exception->getMessage(), OutputInterface::OUTPUT_RAW);

            return $exception instanceof InvalidDocument ? ExitCode::Failure->value : ExitCode::InvalidInput->value;
        }

        $output->write($snippet, false, OutputInterface::OUTPUT_RAW);

        return ExitCode::Success->value;
    }
}
