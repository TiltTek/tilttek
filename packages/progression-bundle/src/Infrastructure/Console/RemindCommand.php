<?php

declare(strict_types=1);

namespace Tilttek\ProgressionBundle\Infrastructure\Console;

use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Style\SymfonyStyle;
use Tilttek\Progression\Progression;

/**
 * Tells the members who asked for it that their streak is in danger, once a day, at the time they chose in their own
 * day: `tilttek:progression:remind`, from the scheduler, once an hour.
 */
#[AsCommand('tilttek:progression:remind', 'Tells the members who asked for it that their streak is in danger.')]
final readonly class RemindCommand
{
    public function __construct(
        private Progression $progression,
    ) {
    }

    public function __invoke(SymfonyStyle $io): int
    {
        $io->writeln(\sprintf('%d members were reminded.', $this->progression->remind()));

        return Command::SUCCESS;
    }
}
