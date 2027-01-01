<?php

declare(strict_types=1);

namespace Tilttek\Tournament\Event;

/**
 * The tournament is over, with its winner and its podium: the moment for a celebration. Without a champion — the final
 * forfeited by both sides, or everyone gone —, the winner is null and the podium empty. It carries identifiers only, and
 * comes again after a correction that changes the podium, with the podium it replaces: what was given for that one stays
 * given, and `displaced()` tells an organiser whom to look at.
 *
 * The library returns it to the caller, who dispatches it: a listener is idempotent, keyed by `key()`.
 */
final readonly class TournamentFinished
{
    /**
     * @param list<string>  $podium   the winner first, then the next places
     * @param ?list<string> $replaced the podium told before, when a correction changed it; null the first time, or when
     *                                the same podium is told again
     */
    public function __construct(
        public string $tournament,
        public ?string $winner,
        public array $podium,
        public ?array $replaced = null,
    ) {
    }

    /**
     * The participants of the podium replaced who are no longer at their place, who may hold a prize it gave them.
     *
     * @return list<string>
     */
    public function displaced(): array
    {
        return array_values(array_diff_assoc($this->replaced ?? [], $this->podium));
    }

    /** The same each time this podium is told again. */
    public function key(): string
    {
        return \sprintf('%s/finished/%s', $this->tournament, implode(',', $this->podium));
    }
}
