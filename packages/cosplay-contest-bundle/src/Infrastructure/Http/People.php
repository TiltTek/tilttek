<?php

declare(strict_types=1);

namespace Tilttek\CosplayContestBundle\Infrastructure\Http;

use Symfony\Contracts\Translation\TranslatorInterface;
use Tilttek\CosplayContest\Entry;
use Tilttek\CosplayContestBundle\Application\Contract\ContestantDirectory;
use Tilttek\CosplayContestBundle\Application\Show;

/**
 * The names of the members a page shows, asked once for all of them.
 */
final readonly class People
{
    public function __construct(
        private ContestantDirectory $directory,
        private TranslatorInterface $translator,
    ) {
    }

    /**
     * @param list<string> $members
     *
     * @return array<string, string> a name for each, even one the application no longer names
     */
    public function names(array $members): array
    {
        $members = array_values(array_unique($members));
        $names = [] === $members ? [] : $this->directory->names($members);
        $unnamed = $this->translator->trans('people.unnamed', [], Screens::DOMAIN);
        $all = [];

        foreach ($members as $member) {
            $all[$member] = $names[$member] ?? $unnamed;
        }

        return $all;
    }

    /**
     * The names of everybody in a contest: its contestants and its judges.
     *
     * @return array<string, string>
     */
    public function of(Show $show): array
    {
        return $this->names(array_merge(
            ...array_map(static fn (Entry $entry): array => $entry->contestants, $show->registrations->all()),
            ...array_values($show->judges),
        ));
    }
}
