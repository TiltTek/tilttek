<?php

declare(strict_types=1);

namespace Tilttek\ProgressionBundle\Infrastructure\Console;

use DateMalformedStringException;
use DateTimeImmutable;
use DateTimeZone;
use Phil\Resource\InvalidResource;
use Phil\Resource\ResourceReference;
use Symfony\Component\Console\Attribute\Argument;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Attribute\Option;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Style\SymfonyStyle;
use Tilttek\Progression\Exception\InvalidProgression;
use Tilttek\Progression\Progression;
use Tilttek\Progression\Streak\Excuse;

/**
 * Excuses an outage or a closure, so that the streaks do not break over it: `tilttek:progression:excuse outage-12-12
 * "2026-12-12 22:00" "2026-12-13 03:00" --streak=daily`, the moments in UTC unless they name their timezone, every
 * member's unless `--member=member:42` names some; with `--lift`, takes back the excuse of the key. Without an
 * argument, lists the excuses.
 */
#[AsCommand('tilttek:progression:excuse', 'Excuses a stretch of time, so that the streaks do not break over it.')]
final readonly class ExcuseCommand
{
    public function __construct(
        private Progression $progression,
    ) {
    }

    /**
     * @param list<string> $streak
     * @param list<string> $member
     */
    public function __invoke(
        SymfonyStyle $io,
        #[Argument('What the site calls the excuse.')]
        ?string $key = null,
        #[Argument('When it starts, such as "2026-12-12 22:00".')]
        ?string $from = null,
        #[Argument('When it ends, excluded.')]
        ?string $until = null,
        #[Option('A streak it excuses; every streak when none is named.')]
        array $streak = [],
        #[Option('A member it excuses, such as "member:42"; every member when none is named.')]
        array $member = [],
        #[Option('Take back the excuse of the key.')]
        bool $lift = false,
    ): int {
        if (null === $key) {
            $utc = new DateTimeZone('UTC');
            $io->table(['Key', 'From (UTC)', 'Until (UTC)', 'Streaks', 'Members'], array_map(
                static fn (Excuse $excuse): array => [
                    $excuse->key,
                    $excuse->from->setTimezone($utc)->format('Y-m-d H:i'),
                    $excuse->until->setTimezone($utc)->format('Y-m-d H:i'),
                    [] === $excuse->streaks ? '*' : implode(', ', $excuse->streaks),
                    [] === $excuse->members ? '*' : \count($excuse->members),
                ],
                $this->progression->excuses(),
            ));

            return Command::SUCCESS;
        }

        if ($lift) {
            $lifted = $this->progression->lift($key);
            $io->writeln($lifted ? \sprintf('The excuse "%s" is lifted.', $key) : \sprintf('There is no excuse "%s".', $key));

            return $lifted ? Command::SUCCESS : Command::FAILURE;
        }

        try {
            $excuse = new Excuse($key, $this->moment($from), $this->moment($until), $streak, array_map(ResourceReference::fromString(...), $member));
        } catch (InvalidProgression|InvalidResource|DateMalformedStringException $invalid) {
            $io->error($invalid->getMessage());

            return Command::FAILURE;
        }

        if (!$this->progression->excuse($excuse)) {
            $io->error(\sprintf('An excuse "%s" is already kept.', $key));

            return Command::FAILURE;
        }

        $io->writeln(\sprintf('The excuse "%s" is kept.', $key));

        return Command::SUCCESS;
    }

    /**
     * @throws DateMalformedStringException
     */
    private function moment(?string $moment): DateTimeImmutable
    {
        if (null === $moment || '' === trim($moment)) {
            throw new DateMalformedStringException('An excuse needs when it starts and when it ends.');
        }

        return new DateTimeImmutable($moment, new DateTimeZone('UTC'));
    }
}
