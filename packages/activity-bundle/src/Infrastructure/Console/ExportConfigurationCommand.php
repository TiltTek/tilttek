<?php

declare(strict_types=1);

namespace Tilttek\ActivityBundle\Infrastructure\Console;

use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Output\OutputInterface;
use Tilttek\Activity\Verbs;
use Tilttek\ActivityBundle\Infrastructure\Configuration\ActivityConfiguration;
use Tilttek\ActivityBundle\Infrastructure\Webhook\WebhookSubscription;

/**
 * Writes the site's verbs, rules and subscriptions as a configuration file, for another site to import.
 */
#[AsCommand('tilttek:activity:export-configuration', 'Writes the declared verbs, their rules and the webhook subscriptions as JSON')]
final readonly class ExportConfigurationCommand
{
    /**
     * @param list<WebhookSubscription> $subscriptions
     */
    public function __construct(
        private Verbs $verbs,
        private array $subscriptions = [],
    ) {
    }

    public function __invoke(OutputInterface $output): int
    {
        $output->write(ActivityConfiguration::of($this->verbs, $this->subscriptions)->toJson(), false, OutputInterface::OUTPUT_RAW);

        return Command::SUCCESS;
    }
}
