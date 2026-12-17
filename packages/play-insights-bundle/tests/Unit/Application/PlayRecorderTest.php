<?php

declare(strict_types=1);

namespace Tilttek\PlayInsightsBundle\Tests\Unit\Application;

use DateTimeImmutable;
use DateTimeZone;
use Override;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Clock\MockClock;
use Tilttek\PlayInsightsBundle\Application\PlayRecorder;
use Tilttek\PlayInsightsBundle\Domain\Exception\InvalidTally;
use Tilttek\PlayInsightsBundle\Domain\Tally;
use Tilttek\PlayInsightsBundle\Domain\TallyKind;
use Tilttek\PlayInsightsBundle\Infrastructure\Memory\InMemoryTallyStore;

#[CoversClass(PlayRecorder::class)]
final class PlayRecorderTest extends TestCase
{
    private InMemoryTallyStore $store;

    private PlayRecorder $recorder;

    #[Override]
    protected function setUp(): void
    {
        $this->store = new InMemoryTallyStore();
        // 03:00 UTC is still the evening before in Toronto.
        $this->recorder = new PlayRecorder($this->store, new MockClock('2026-12-17 03:00:00', 'UTC'), new DateTimeZone('America/Toronto'));
    }

    public function testTheStepsAreCountedOnTheDayOfTheTimeZone(): void
    {
        $this->recorder->stepStarted('hunt', 'lair');
        $this->recorder->stepStarted('hunt', 'lair');
        $this->recorder->stepSucceeded('hunt', 'lair');
        $this->recorder->stepFailed('hunt', 'lair');

        self::assertSame([
            '2026-12-16 hunt lair failed 1',
            '2026-12-16 hunt lair started 2',
            '2026-12-16 hunt lair succeeded 1',
        ], $this->written(TallyKind::QuestStep));
    }

    public function testAMomentGivenIsCountedOnItsDay(): void
    {
        $at = new DateTimeImmutable('2026-12-20 12:00:00', new DateTimeZone('UTC'));
        $this->recorder->stepStarted('q', 's', $at);
        $this->recorder->stepSucceeded('q', 's', $at);
        $this->recorder->stepFailed('q', 's', $at);
        $this->recorder->badgeUnlocked('first', $at);
        $this->recorder->levelReached('warrior', 3, $at);
        $this->recorder->diceRolled('d6', 3, $at);

        self::assertSame(['2026-12-20 q s failed 1', '2026-12-20 q s started 1', '2026-12-20 q s succeeded 1'], $this->written(TallyKind::QuestStep));
        self::assertSame(['2026-12-20 first 1'], $this->written(TallyKind::Badge));
        self::assertSame(['2026-12-20 warrior 3 1'], $this->written(TallyKind::Level));
        self::assertSame(['2026-12-20 d6 3'], $this->written(TallyKind::Die));
    }

    public function testBadgesLevelsAndDiceOnTheDayOfTheClock(): void
    {
        $this->recorder->badgeUnlocked('first');
        $this->recorder->levelReached('warrior', 1);
        $this->recorder->diceRolled('d20');
        $this->recorder->diceRolled('d20', PlayRecorder::MAX_DICE);

        self::assertSame(['2026-12-16 first 1'], $this->written(TallyKind::Badge));
        self::assertSame(['2026-12-16 warrior 1 1'], $this->written(TallyKind::Level));
        self::assertSame(['2026-12-16 d20 1001'], $this->written(TallyKind::Die));
    }

    public function testNoDiceIsNotARoll(): void
    {
        $this->expectExceptionObject(InvalidTally::because('a roll counts from 1 to 1000 dice, not 0'));

        $this->recorder->diceRolled('d6', 0);
    }

    public function testAPoolLargerThanTheLimitIsAMistake(): void
    {
        $this->expectExceptionObject(InvalidTally::because('a roll counts from 1 to 1000 dice, not 1001'));

        $this->recorder->diceRolled('d6', 1001);
    }

    /**
     * @return list<string>
     */
    private function written(TallyKind $kind): array
    {
        return array_map(static fn (Tally $tally): string => implode(' ', array_filter([$tally->day, $tally->key->name, $tally->key->part, $tally->key->outcomeColumn(), (string) $tally->count], static fn (string $column): bool => '' !== $column)), $this->store->between($kind, '0000-01-01', '9999-12-31'));
    }
}
