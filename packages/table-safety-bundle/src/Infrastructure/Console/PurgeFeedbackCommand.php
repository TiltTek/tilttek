<?php

declare(strict_types=1);

namespace Tilttek\TableSafetyBundle\Infrastructure\Console;

use Psr\Clock\ClockInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Attribute\Option;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Style\SymfonyStyle;
use Tilttek\TableSafety\Contract\FeedbackStore;

/**
 * Deletes the stars and wishes last given before the retention the configuration sets, or the one given: they serve
 * the next sessions of a table, and are not kept beyond them.
 */
#[AsCommand(name: 'tilttek:table-safety:purge-feedback', description: 'Deletes the stars and wishes older than the retention')]
final readonly class PurgeFeedbackCommand
{
    public function __construct(
        private FeedbackStore $feedback,
        private ClockInterface $clock,
        private string $retention,
    ) {
    }

    public function __invoke(SymfonyStyle $io, #[Option('How long the stars and wishes are kept, such as "180 days"')] ?string $retention = null): int
    {
        $retention ??= $this->retention;

        if (1 !== preg_match(PurgeSignalsCommand::RETENTION, $retention)) {
            $io->error('The retention is a number and a unit, such as "180 days".');

            return Command::INVALID;
        }

        $before = $this->clock->now()->modify('-'.$retention);
        $io->success(\sprintf('%d stars and wishes given before %s deleted.', $this->feedback->purge($before), $before->format(\DATE_ATOM)));

        return Command::SUCCESS;
    }
}
