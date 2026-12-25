<?php

declare(strict_types=1);

namespace Tilttek\SessionSchedulerBundle\Infrastructure\Console;

use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Style\SymfonyStyle;
use Tilttek\SessionSchedulerBundle\Application\Reminders;

/**
 * Hands over the reminders due. The schedule `tilttek_session_scheduler` of Symfony Scheduler runs it, or a cron.
 */
#[AsCommand(name: self::NAME, description: 'Hands over the reminders of the sessions that come')]
final readonly class RemindCommand
{
    public const string NAME = 'tilttek:session-scheduler:remind';

    public function __construct(
        private Reminders $reminders,
    ) {
    }

    public function __invoke(SymfonyStyle $io): int
    {
        $io->success(\sprintf('%d reminder(s) handed over.', $this->reminders->sendDue()));

        return Command::SUCCESS;
    }
}
