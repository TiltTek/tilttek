<?php

declare(strict_types=1);

namespace Tilttek\LarpCharacters\Tests\Unit;

use DateTimeImmutable;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tilttek\LarpCharacters\Exception\InvalidLarpCharacters;
use Tilttek\LarpCharacters\PlayHistory;
use Tilttek\LarpCharacters\PlayHistoryCodec;
use Tilttek\LarpCharacters\PlayRecord;
use Tilttek\LarpCharacters\PlayRole;

#[CoversClass(PlayHistoryCodec::class)]
#[CoversClass(PlayHistory::class)]
final class PlayHistoryCodecTest extends TestCase
{
    /**
     * @return array<string, mixed>
     */
    private function stored(): array
    {
        return [
            'version' => 1,
            'owner' => 'marie',
            'sharing' => 'organisers',
            'teams' => ['passes', 'embers'],
            'consentedAt' => '2026-12-16T20:00:00+00:00',
            'records' => [
                ['game' => 'Mountains', 'year' => 2026, 'role' => 'organiser', 'character' => null, 'hidden' => false],
                ['game' => 'Passes', 'year' => 2024, 'role' => 'player', 'character' => 'Aldric', 'hidden' => true],
            ],
        ];
    }

    public function testTheFormIsReadBackAsWritten(): void
    {
        $codec = new PlayHistoryCodec();
        $history = $codec->fromArray($this->stored());

        self::assertSame($this->stored(), $codec->toArray($history));
        self::assertEquals(new DateTimeImmutable('2026-12-16T20:00:00+00:00'), $history->consentedAt);
        self::assertEquals(new PlayRecord('Passes', 2024, PlayRole::Player, 'Aldric', true), $history->records[1]);
    }

    public function testEveryoneAndNobodyAreReadBack(): void
    {
        $codec = new PlayHistoryCodec();
        $everyone = ['version' => 1, 'owner' => 'marie', 'sharing' => 'everyone', 'teams' => [], 'consentedAt' => '2026-12-16T20:00:00+00:00', 'records' => []];
        $nobody = ['version' => 1, 'owner' => 'marie', 'sharing' => 'nobody', 'teams' => [], 'consentedAt' => null, 'records' => []];

        self::assertSame($everyone, $codec->toArray($codec->fromArray($everyone)));
        self::assertSame($nobody, $codec->toArray($codec->fromArray($nobody)));
        self::assertSame(['version' => 1, 'owner' => 'sam', 'sharing' => 'nobody', 'teams' => [], 'consentedAt' => null, 'records' => []], $codec->toArray(PlayHistory::of('sam')));
    }

    /**
     * @return iterable<string, array{array<string, mixed>, string}>
     */
    public static function refusals(): iterable
    {
        $record = ['game' => 'P', 'year' => 2024, 'role' => 'player', 'character' => null, 'hidden' => false];

        yield 'unknown key' => [['extra' => 1], 'history: the keys are'];
        yield 'version' => [['version' => 2], 'version: the stored form is version 1.'];
        yield 'owner' => [['owner' => 3], 'owner: a text.'];
        yield 'bad owner' => [['owner' => ''], 'history: An owner identifier'];
        yield 'sharing' => [['sharing' => 'friends'], 'sharing: nobody, organisers or everyone.'];
        yield 'teams' => [['teams' => 'passes'], 'teams: a list.'];
        yield 'moment' => [['consentedAt' => '2026-12-16 20:00'], 'consentedAt: a moment such as'];
        yield 'moment overflow' => [['consentedAt' => '2026-02-30T20:00:00+00:00'], 'consentedAt: a moment such as'];
        yield 'records' => [['records' => ['a' => $record]], 'records: a list.'];
        yield 'record' => [['records' => ['P']], 'records[0]: a map.'];
        yield 'record key' => [['records' => [['game' => 'P']]], 'records[0]: the keys are'];
        yield 'year' => [['records' => [['year' => '2024'] + $record]], 'records[0].year: a whole number.'];
        yield 'role' => [['records' => [$record, ['role' => 'gm'] + $record]], 'records[1].role: player, non-player or organiser.'];
        yield 'role type' => [['records' => [['role' => 3] + $record]], 'records[0].role: a text.'];
        yield 'game' => [['records' => [['game' => null] + $record]], 'records[0].game: a text.'];
        yield 'character' => [['records' => [['character' => 1] + $record]], 'records[0].character: a text.'];
        yield 'hidden' => [['records' => [['hidden' => 1] + $record]], 'records[0].hidden: true or false.'];
        yield 'bad year' => [['records' => [['year' => 1] + $record]], 'records[0]: The year of a résumé record'];
        yield 'shared without moment' => [['consentedAt' => null], 'history: A shared résumé keeps the moment of the consent.'];
        yield 'everyone without moment' => [['sharing' => 'everyone', 'teams' => [], 'consentedAt' => null], 'history: A shared résumé keeps the moment'];
        yield 'everyone with teams' => [['sharing' => 'everyone'], 'history: A résumé shared with everyone names no team.'];
        yield 'nobody with teams' => [['sharing' => 'nobody', 'consentedAt' => null], 'history: A résumé nobody else reads names no team and no consent.'];
        yield 'nobody with consent' => [['sharing' => 'nobody', 'teams' => []], 'history: A résumé nobody else reads'];
        yield 'organisers without team' => [['teams' => []], 'history: A résumé is shared with the teams of 1 to 50 games.'];
    }

    /**
     * @param array<string, mixed> $change
     */
    #[DataProvider('refusals')]
    public function testAFormOutOfItsShapeIsRefused(array $change, string $message): void
    {
        $this->expectException(InvalidLarpCharacters::class);
        $this->expectExceptionMessageIsOrContains($message);

        new PlayHistoryCodec()->fromArray($change + $this->stored());
    }
}
