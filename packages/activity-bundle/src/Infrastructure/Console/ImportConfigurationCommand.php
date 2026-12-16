<?php

declare(strict_types=1);

namespace Tilttek\ActivityBundle\Infrastructure\Console;

use InvalidArgumentException;
use Symfony\Component\Console\Attribute\Argument;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Attribute\Option;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Style\SymfonyStyle;
use Tilttek\Activity\Verbs;
use Tilttek\ActivityBundle\Infrastructure\Configuration\ActivityConfiguration;
use Tilttek\ActivityBundle\Infrastructure\Webhook\WebhookSubscription;

/**
 * Reads a configuration another site exported, says how it differs from this site's, and gives the bundle's
 * configuration that declares the same. The verbs and rules live in the application's configuration files, deployed
 * with its code: the command writes none of them.
 */
#[AsCommand('tilttek:activity:import-configuration', "Compares an exported configuration with this site's and gives the YAML that declares it")]
final readonly class ImportConfigurationCommand
{
    /**
     * @param list<WebhookSubscription> $subscriptions
     */
    public function __construct(
        private Verbs $verbs,
        private array $subscriptions = [],
    ) {
    }

    public function __invoke(
        SymfonyStyle $io,
        #[Argument('The file tilttek:activity:export-configuration wrote')]
        string $file,
        #[Option('Fail when the file declares something else than this site')]
        bool $check = false,
    ): int {
        $json = is_file($file) && is_readable($file) ? file_get_contents($file, length: ActivityConfiguration::MAX_BYTES + 1) : false;

        if (false === $json) {
            $io->error(\sprintf('The file "%s" cannot be read.', $file));

            return Command::FAILURE;
        }

        try {
            $imported = ActivityConfiguration::fromJson($json);
        } catch (InvalidArgumentException $invalidArgumentException) {
            $io->error($invalidArgumentException->getMessage());

            return Command::FAILURE;
        }

        $differences = ActivityConfiguration::of($this->verbs, $this->subscriptions)->differences($imported);

        if ([] === $differences) {
            $io->success('This site declares the same verbs, rules and subscriptions.');

            return Command::SUCCESS;
        }

        $io->listing($differences);

        try {
            $yaml = $imported->toYaml();
        } catch (InvalidArgumentException $invalidArgumentException) {
            $io->error($invalidArgumentException->getMessage());

            return Command::FAILURE;
        }

        $io->writeln('To declare the same, in config/packages/tilttek_activity.yaml:');
        $io->newLine();
        $io->writeln($yaml, SymfonyStyle::OUTPUT_RAW);

        return $check ? Command::FAILURE : Command::SUCCESS;
    }
}
