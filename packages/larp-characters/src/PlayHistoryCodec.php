<?php

declare(strict_types=1);

namespace Tilttek\LarpCharacters;

use DateTimeImmutable;
use DateTimeInterface;
use Tilttek\LarpCharacters\Exception\InvalidLarpCharacters;

/**
 * The stored form of a LARP résumé, with the consent and its moment, so that a résumé read back is shared exactly as
 * its owner chose.
 *
 * ```
 * ['version' => 1, 'owner' => 'marie', 'sharing' => 'organisers', 'teams' => ['passes'],
 *  'consentedAt' => '2026-12-16T20:00:00+00:00' | null,
 *  'records' => [['game' => 'Passes', 'year' => 2026, 'role' => 'player', 'character' => 'Aldric' | null, 'hidden' => false]]]
 * ```
 */
final readonly class PlayHistoryCodec
{
    public const int VERSION = 1;

    private const array KEYS = ['version', 'owner', 'sharing', 'teams', 'consentedAt', 'records'];

    private const array RECORD_KEYS = ['game', 'year', 'role', 'character', 'hidden'];

    /**
     * @return array{version: int, owner: string, sharing: string, teams: list<string>, consentedAt: ?string, records: list<array{game: string, year: int, role: string, character: ?string, hidden: bool}>}
     */
    public function toArray(PlayHistory $history): array
    {
        return [
            'version' => self::VERSION,
            'owner' => $history->owner,
            'sharing' => $history->sharing->value,
            'teams' => $history->teams,
            'consentedAt' => $history->consentedAt?->format(DateTimeInterface::ATOM),
            'records' => array_map(static fn (PlayRecord $record): array => [
                'game' => $record->game,
                'year' => $record->year,
                'role' => $record->role->value,
                'character' => $record->character,
                'hidden' => $record->hidden,
            ], $history->records),
        ];
    }

    /**
     * @param array<mixed> $data
     *
     * @throws InvalidLarpCharacters when the form is not one this version writes, or holds a value out of its shape
     */
    public function fromArray(array $data): PlayHistory
    {
        Stored::keys($data, self::KEYS, 'history');

        if (self::VERSION !== $data['version']) {
            throw InvalidLarpCharacters::at('version', \sprintf('the stored form is version %d.', self::VERSION));
        }

        $owner = Stored::string($data['owner'], 'owner');
        $sharing = Sharing::tryFrom(Stored::string($data['sharing'], 'sharing')) ?? throw InvalidLarpCharacters::at('sharing', 'nobody, organisers or everyone.');
        $teams = Stored::strings($data['teams'], 'teams');
        $consentedAt = $this->moment(Stored::nullableString($data['consentedAt'], 'consentedAt'));
        $records = [];

        foreach (Stored::list($data['records'], 'records') as $index => $record) {
            $records[] = $this->record($record, \sprintf('records[%d]', $index));
        }

        return Stored::wrapped('history', static fn (): PlayHistory => PlayHistory::restored($owner, $records, $sharing, $teams, $consentedAt));
    }

    private function record(mixed $data, string $place): PlayRecord
    {
        $data = Stored::map($data, $place);
        Stored::keys($data, self::RECORD_KEYS, $place);
        $game = Stored::string($data['game'], $place.'.game');
        $year = Stored::int($data['year'], $place.'.year');
        $role = PlayRole::tryFrom(Stored::string($data['role'], $place.'.role')) ?? throw InvalidLarpCharacters::at($place.'.role', 'player, non-player or organiser.');
        $character = Stored::nullableString($data['character'], $place.'.character');
        $hidden = \is_bool($data['hidden']) ? $data['hidden'] : throw InvalidLarpCharacters::at($place.'.hidden', 'true or false.');

        return Stored::wrapped($place, static fn (): PlayRecord => new PlayRecord($game, $year, $role, $character, $hidden));
    }

    private function moment(?string $moment): ?DateTimeImmutable
    {
        if (null === $moment) {
            return null;
        }

        $parsed = DateTimeImmutable::createFromFormat(DateTimeInterface::ATOM, $moment);

        return false !== $parsed && $parsed->format(DateTimeInterface::ATOM) === $moment ? $parsed : throw InvalidLarpCharacters::at('consentedAt', 'a moment such as 2026-12-16T20:00:00+00:00.');
    }
}
