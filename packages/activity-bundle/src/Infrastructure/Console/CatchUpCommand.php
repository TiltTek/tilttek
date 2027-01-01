<?php

declare(strict_types=1);

namespace Tilttek\ActivityBundle\Infrastructure\Console;

use Symfony\Component\Console\Attribute\Argument;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Formatter\OutputFormatter;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Throwable;
use Tilttek\Activity\Exception\UnknownProjection;
use Tilttek\Activity\Projection\Projections;
use Tilttek\Activity\Projection\Projector;

/**
 * Hands each projection, or those named, the entries of the journal it has not seen: the task a scheduler runs when
 * the projections are not kept up to date live, and the repair after a projection failed. One that fails does not hold
 * back the others; the command names it and ends with an error.
 */
#[AsCommand('tilttek:activity:catch-up', 'Hands the projections the activity they have not read')]
final readonly class CatchUpCommand
{
    public function __construct(
        private Projector $projector,
        private Projections $projections,
    ) {
    }

    /**
     * @param list<string> $projections
     */
    public function __invoke(
        SymfonyStyle $io,
        #[Argument('The projections to catch up; all of them when none is named')]
        array $projections = [],
    ): int {
        try {
            $selected = [] === $projections ? $this->projections->all() : array_map($this->projections->get(...), $projections);
        } catch (UnknownProjection $unknownProjection) {
            $io->error($unknownProjection->getMessage());

            return Command::FAILURE;
        }

        $status = Command::SUCCESS;

        foreach ($selected as $projection) {
            try {
                $io->writeln(AppliedEntries::line($projection->name(), $this->projector->catchUp($projection)));
            } catch (Throwable $throwable) {
                $io->writeln(\sprintf('%s: failed with %s.', $projection->name(), $throwable::class));
                // Only when asked for: the message may hold a member's data.
                $io->writeln(OutputFormatter::escape($throwable->getMessage()), OutputInterface::VERBOSITY_VERBOSE);
                $status = Command::FAILURE;
            }
        }

        return $status;
    }
}
