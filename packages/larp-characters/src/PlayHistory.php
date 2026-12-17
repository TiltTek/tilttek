<?php

declare(strict_types=1);

namespace Tilttek\LarpCharacters;

use DateTimeImmutable;
use Tilttek\LarpCharacters\Exception\InvalidLarpCharacters;

/**
 * A person's LARP résumé: the games they played, wrote or ran, read by nobody else until they consent, then by the teams
 * of the games they name or by everyone, and never the records they hide. The consent keeps its moment and is taken
 * back at once. It is immutable: each `with…()`, `sharedWith…()` or `private()` gives a new résumé.
 */
final readonly class PlayHistory
{
    public const int MAX_RECORDS = 500;

    public const int MAX_TEAMS = 50;

    /**
     * @param list<PlayRecord> $records
     * @param list<string>     $teams   the games whose teams read the résumé under `Sharing::Organisers`
     */
    private function __construct(
        public string $owner,
        public array $records,
        public Sharing $sharing,
        public array $teams,
        public ?DateTimeImmutable $consentedAt,
    ) {
    }

    /**
     * A résumé nobody else reads yet.
     *
     * @throws InvalidLarpCharacters when the owner is not an identifier
     */
    public static function of(string $owner): self
    {
        return new self(Text::identifier($owner, 'An owner identifier'), [], Sharing::Nobody, [], null);
    }

    /**
     * @param list<PlayRecord> $records
     * @param list<string>     $teams
     *
     * @throws InvalidLarpCharacters when the owner or a game is not an identifier, there are too many records or teams,
     *                               or the sharing does not match its teams and moment
     */
    public static function restored(string $owner, array $records, Sharing $sharing, array $teams, ?DateTimeImmutable $consentedAt): self
    {
        $history = self::of($owner)->withRecords(...$records);

        return match ($sharing) {
            Sharing::Nobody => [] === $teams && !$consentedAt instanceof DateTimeImmutable ? $history : throw InvalidLarpCharacters::because('A résumé nobody else reads names no team and no consent.'),
            Sharing::Organisers => $history->sharedWithTeamsOf($consentedAt ?? throw InvalidLarpCharacters::because('A shared résumé keeps the moment of the consent.'), ...$teams),
            Sharing::Everyone => [] === $teams ? $history->sharedWithEveryone($consentedAt ?? throw InvalidLarpCharacters::because('A shared résumé keeps the moment of the consent.')) : throw InvalidLarpCharacters::because('A résumé shared with everyone names no team.'),
        };
    }

    /**
     * The records in place of those it held, newest year first, the order given kept within a year.
     *
     * @throws InvalidLarpCharacters when there are more than `MAX_RECORDS` records
     */
    public function withRecords(PlayRecord ...$records): self
    {
        if (\count($records) > self::MAX_RECORDS) {
            throw InvalidLarpCharacters::because(\sprintf('A résumé holds %d records at most.', self::MAX_RECORDS));
        }

        usort($records, static fn (PlayRecord $a, PlayRecord $b): int => $b->year <=> $a->year);

        return new self($this->owner, $records, $this->sharing, $this->teams, $this->consentedAt);
    }

    /**
     * @throws InvalidLarpCharacters when the résumé holds `MAX_RECORDS` records already
     */
    public function withRecord(PlayRecord $record): self
    {
        return $this->withRecords(...[...$this->records, $record]);
    }

    /**
     * The teams of these games read the résumé, from the moment of the consent; the teams named before are not kept.
     *
     * @throws InvalidLarpCharacters when no game is given, a game is not an identifier, or there are more than
     *                               `MAX_TEAMS`
     */
    public function sharedWithTeamsOf(DateTimeImmutable $consentedAt, string ...$games): self
    {
        if ([] === $games || \count($games) > self::MAX_TEAMS) {
            throw InvalidLarpCharacters::because(\sprintf('A résumé is shared with the teams of 1 to %d games.', self::MAX_TEAMS));
        }

        $teams = array_values(array_unique(array_map(static fn (string $game): string => Text::identifier($game, 'A game identifier'), $games)));

        return new self($this->owner, $this->records, Sharing::Organisers, $teams, $consentedAt);
    }

    public function sharedWithEveryone(DateTimeImmutable $consentedAt): self
    {
        return new self($this->owner, $this->records, Sharing::Everyone, [], $consentedAt);
    }

    /**
     * The consent taken back: nobody else reads the résumé any more.
     */
    public function private(): self
    {
        return new self($this->owner, $this->records, Sharing::Nobody, [], null);
    }

    /**
     * The records the reader sees: every one to the owner; to the others, none without consent, and never a hidden one.
     *
     * @return list<PlayRecord>
     */
    public function readBy(Reader $reader): array
    {
        if ($reader->person === $this->owner) {
            return $this->records;
        }

        $allowed = match ($this->sharing) {
            Sharing::Nobody => false,
            Sharing::Organisers => null !== $reader->team && \in_array($reader->team, $this->teams, true),
            Sharing::Everyone => true,
        };

        return $allowed ? array_values(array_filter($this->records, static fn (PlayRecord $record): bool => !$record->hidden)) : [];
    }
}
