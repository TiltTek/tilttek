<?php

declare(strict_types=1);

namespace Tilttek\WestMarches;

use DateTimeImmutable;
use Tilttek\WestMarches\Exception\InvalidWestMarches;
use Tilttek\WestMarches\Internal\Guard;

/**
 * The report every outing owes the group before it counts: what happened, what each character brought back, the regions
 * found on the way, and the notes the game masters keep for one another.
 */
final readonly class OutingReport
{
    public const int MAX_SUMMARY_BYTES = 20_000;

    public const int MAX_NOTES_BYTES = 10_000;

    public const int MAX_DISCOVERED = 64;

    public string $summary;

    /** @var list<string> */
    public array $discovered;

    public string $notes;

    /**
     * @param string                 $gameMaster the game master who ran the outing
     * @param string                 $summary    what the players read, line feeds allowed; a "\r\n" is kept as "\n"
     * @param list<CharacterOutcome> $outcomes   one per character of the party
     * @param list<string>           $discovered the regions found, each once, in their order
     * @param string                 $notes      for the game masters only: what the players have not learned yet, on the same terms
     * @param int                    $revision   how many times the store has saved it: 0 for a report not kept yet
     *
     * @throws InvalidWestMarches when a value is out of its shape or its bounds
     */
    public function __construct(
        public string $outing,
        public string $gameMaster,
        public DateTimeImmutable $playedAt,
        string $summary,
        public array $outcomes,
        array $discovered = [],
        string $notes = '',
        public int $revision = 0,
    ) {
        Guard::identifier($outing, 'an outing');
        Guard::identifier($gameMaster, 'a game master');
        $this->summary = Guard::text($summary, self::MAX_SUMMARY_BYTES, 'The summary of a report', lines: true);
        $this->notes = Guard::text($notes, self::MAX_NOTES_BYTES, 'The notes of a report', blank: true, lines: true);
        Guard::range($revision, 0, \PHP_INT_MAX, 'The revision of a report');

        $characters = array_map(static fn (CharacterOutcome $outcome): string => $outcome->character, $outcomes);

        if ([] === $outcomes || \count($outcomes) > Outing::MAX_PARTY || array_unique($characters) !== $characters) {
            throw InvalidWestMarches::because(\sprintf('A report gives 1 to %d outcomes, one per character.', Outing::MAX_PARTY));
        }

        if (\count($discovered) > self::MAX_DISCOVERED) {
            throw InvalidWestMarches::because(\sprintf('A report names %d regions at most.', self::MAX_DISCOVERED));
        }

        foreach ($discovered as $region) {
            Guard::identifier($region, 'a region');
        }

        $this->discovered = array_values(array_unique($discovered));
    }

    public function outcome(string $character): ?CharacterOutcome
    {
        return array_find($this->outcomes, static fn (CharacterOutcome $outcome): bool => $outcome->character === $character);
    }

    /** The report as the players read it: without the notes of the game masters. */
    public function forPlayers(): self
    {
        return new self($this->outing, $this->gameMaster, $this->playedAt, $this->summary, $this->outcomes, $this->discovered, revision: $this->revision);
    }

    /** The report with the texts given; the outcomes and the regions found, already counted, never change. */
    public function corrected(?string $summary = null, ?string $notes = null): self
    {
        return new self($this->outing, $this->gameMaster, $this->playedAt, $summary ?? $this->summary, $this->outcomes, $this->discovered, $notes ?? $this->notes, $this->revision + 1);
    }
}
