<?php

declare(strict_types=1);

namespace Tilttek\LegacyCampaign\Tests\Unit;

use Closure;
use DateTimeImmutable;
use Override;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Tilttek\LegacyCampaign\CampaignState;
use Tilttek\LegacyCampaign\ChangeKind;
use Tilttek\LegacyCampaign\Condition;
use Tilttek\LegacyCampaign\Element;
use Tilttek\LegacyCampaign\Envelope;
use Tilttek\LegacyCampaign\Exception\InvalidLegacyCampaign;
use Tilttek\LegacyCampaign\Exception\LegacyConflict;
use Tilttek\LegacyCampaign\Internal\Guard;
use Tilttek\LegacyCampaign\LegacyCampaign;
use Tilttek\LegacyCampaign\Occasion;
use Tilttek\LegacyCampaign\PermanentChange;
use Tilttek\LegacyCampaign\Perspective;
use Tilttek\LegacyCampaign\Sticker;
use Tilttek\LegacyCampaign\Store\InMemoryLegacyCampaignStore;

/**
 * The weeks of a campaign, and the steps a table forgot and catches up.
 */
#[CoversClass(LegacyCampaign::class)]
#[CoversClass(CampaignState::class)]
#[CoversClass(Occasion::class)]
#[CoversClass(Condition::class)]
#[CoversClass(Guard::class)]
final class CalendarTest extends TestCase
{
    private InMemoryLegacyCampaignStore $store;

    private LegacyCampaign $campaign;

    #[Override]
    protected function setUp(): void
    {
        $this->store = new InMemoryLegacyCampaignStore();
        $this->campaign = new LegacyCampaign($this->store);
        $this->campaign->addElement(new Element('city', 'c', 'city', 'Port Alder', true));
        $this->campaign->addElement(new Element('vault', 'c', 'place', 'The vault'));
    }

    public function testWeeksStartOneAtATime(): void
    {
        self::assertSame(0, $this->campaign->state('c')->week());
        self::assertSame(0, $this->campaign->sheet('c', Perspective::Players)->week);

        $occasion = $this->at('2026-12-01', 'Snow.');
        $changes = $this->campaign->startNextWeek('c', $occasion);

        self::assertCount(1, $changes);
        self::assertSame([1, ChangeKind::WeekStarted, 'c', 1, null], [$changes[0]->sequence, $changes[0]->kind, $changes[0]->subject, $changes[0]->week, $changes[0]->cause]);
        self::assertSame($occasion, $changes[0]->occasion);
        self::assertSame(1, $this->campaign->state('c')->week());

        $this->campaign->startNextWeek('c', $this->at('2026-12-01'));
        $this->campaign->destroy('city', $this->at('2026-12-02'));
        self::assertSame(2, $this->campaign->state('c')->week(), 'Another change leaves the calendar where it is.');
        self::assertSame(2, $this->campaign->sheet('c', Perspective::GameMaster)->jsonSerialize()['week']);
    }

    public function testAnEnvelopeWaitsForItsWeek(): void
    {
        $this->campaign->addEnvelope(new Envelope('second', 'c', 'Open in week 3', Condition::week(3), unlocks: ['vault']));
        $this->campaign->addEnvelope(new Envelope('first', 'c', 'Open in week 3 too', Condition::week(3)));

        $this->campaign->startNextWeek('c', $this->at('2026-12-01'));
        self::assertCount(1, $this->campaign->startNextWeek('c', $this->at('2026-12-02')));

        self::assertSame(
            [[3, 'c', null, 3], [4, 'second', 3, null], [5, 'vault', 4, null], [6, 'first', 5, null]],
            $this->lines($this->campaign->startNextWeek('c', $this->at('2026-12-03'))),
        );
    }

    public function testAWeekCombinesWithTheOtherConditions(): void
    {
        $this->campaign->addEnvelope(new Envelope('both', 'c', 'L', Condition::allOf(Condition::week(2), Condition::unlocked('vault'))));
        $this->campaign->addEnvelope(new Envelope('either', 'c', 'L', Condition::anyOf(Condition::week(1), Condition::unlocked('vault'))));

        self::assertSame([[1, 'c', null, 1], [2, 'either', 1, null]], $this->lines($this->campaign->startNextWeek('c', $this->at('2026-12-01'))));
        self::assertCount(1, $this->campaign->startNextWeek('c', $this->at('2026-12-01')));
        self::assertSame([[4, 'vault', null, null], [5, 'both', 4, null]], $this->lines($this->campaign->unlock('vault', $this->at('2026-12-01'))));
    }

    public function testAWeekReachedBeforeTheSealingOpensAtTheNextChangeOrByHand(): void
    {
        $this->campaign->startNextWeek('c', $this->at('2026-12-01'));
        $this->campaign->addEnvelope(new Envelope('hand', 'c', 'L', Condition::week(1)));
        self::assertFalse($this->campaign->state('c')->isOpened('hand'));
        self::assertSame([[2, 'hand', null, null]], $this->lines($this->campaign->open('hand', $this->at('2026-12-01'))));

        $this->campaign->addEnvelope(new Envelope('next', 'c', 'L', Condition::week(1)));
        self::assertSame([[3, 'city', null, null], [4, 'next', 3, null]], $this->lines($this->campaign->destroy('city', $this->at('2026-12-01'))));
    }

    public function testAnEnvelopeAloneIsEnoughForACalendar(): void
    {
        $this->campaign->addEnvelope(new Envelope('alone', 'd', 'L', Condition::week(1)));

        self::assertCount(2, $this->campaign->startNextWeek('d', $this->at('2026-12-01')));
    }

    public function testNoJournalBeginsForACampaignThatHoldsNothing(): void
    {
        try {
            $this->campaign->startNextWeek('mistyped', $this->at('2026-12-01'));
            self::fail('A week starts for an empty campaign.');
        } catch (LegacyConflict $legacyConflict) {
            self::assertSame('The campaign "mistyped" holds no element and no envelope yet.', $legacyConflict->getMessage());
        }

        self::assertSame([], $this->store->journal('mistyped'));
        $this->refused(fn (): mixed => $this->campaign->startNextWeek('a b', $this->at('2026-12-01')), 'The identifier of a campaign is 1 to 128');
    }

    public function testAWeekIsDatedAfterTheLastChange(): void
    {
        $this->campaign->destroy('city', $this->at('2026-12-02'));

        $this->refused(fn (): mixed => $this->campaign->startNextWeek('c', $this->at('2026-12-01')), 'A change is dated at or after the last one of its journal.');
        self::assertCount(1, $this->store->journal('c'));
    }

    public function testAMistakenFutureDateBlocksEarlierChanges(): void
    {
        $this->campaign->startNextWeek('c', $this->at('2062-12-01'));

        $this->refused(fn (): mixed => $this->campaign->destroy('city', $this->at('2026-12-25')), 'A change is dated at or after the last one of its journal.');
        self::assertCount(1, $this->store->journal('c'));
    }

    public function testTheCalendarHoldsAThousandWeeks(): void
    {
        $occasion = $this->at('2026-12-01');
        $this->store->append([new PermanentChange('c', 1, ChangeKind::WeekStarted, 'c', $occasion, week: 999)]);

        self::assertSame(1_000, $this->campaign->startNextWeek('c', $occasion)[0]->week);
        $this->refused(fn (): mixed => $this->campaign->startNextWeek('c', $occasion), 'A week of the calendar is numbered from 1 to 1000.');
        self::assertSame(1_000, Condition::week(1_000)->week);
        self::assertSame(1, Condition::week(1)->week);

        foreach ([0, 1_001] as $week) {
            $this->refused(static fn (): mixed => Condition::week($week), 'A week of the calendar is numbered from 1 to 1000.');
        }
    }

    public function testThePlayersReadTheWeeksButNotTheConditionThatWaitsForOne(): void
    {
        // The element bears the identifier of the campaign, and is still in the box.
        $this->campaign->addElement(new Element('c', 'c', 'item', 'The secret'));
        $this->campaign->addEnvelope(new Envelope('later', 'c', 'Sealed', Condition::week(9)));
        $this->campaign->startNextWeek('c', $this->at('2026-12-01'));
        $this->campaign->destroy('c', $this->at('2026-12-01'));

        self::assertSame([[1, 'c', null, 1]], $this->lines($this->campaign->journal('c', Perspective::Players)));
        self::assertNull($this->campaign->sheet('c', Perspective::Players)->envelopes[0]->condition);
    }

    public function testAForgottenStepIsCaughtUpByItsFirstLineOnly(): void
    {
        $this->campaign->addElement(new Element('king', 'c', 'npc', 'The king', true));
        $this->campaign->addEnvelope(new Envelope('found', 'c', 'L', Condition::unlocked('vault'), unlocks: ['vault']));
        $this->campaign->addEnvelope(new Envelope('week', 'c', 'L', Condition::week(1)));
        $this->campaign->addEnvelope(new Envelope('hand', 'c', 'L', Condition::manual()));

        $late = new Occasion(new DateTimeImmutable('2026-12-10 UTC'), 'member-gm', 'session-9', 'Forgotten.', 'session-7');

        foreach ([
            $this->campaign->unlock('vault', $late),
            $this->campaign->startNextWeek('c', $late),
            $this->campaign->mark('king', new Sticker('scarred'), $late),
            $this->campaign->destroy('king', $late),
            $this->campaign->open('hand', $late),
        ] as $changes) {
            self::assertSame($late, $changes[0]->occasion);

            foreach (\array_slice($changes, 1) as $consequence) {
                self::assertFalse($consequence->occasion->isCatchUp());
                self::assertSame('session-9', $consequence->occasion->session);
            }
        }

        self::assertCount(7, $this->campaign->journal('c', Perspective::GameMaster));
    }

    public function testACatchUpNamesAnotherSession(): void
    {
        $at = new DateTimeImmutable('2026-12-10 UTC');

        self::assertFalse(new Occasion($at, 'm', 's1')->isCatchUp());
        $late = new Occasion($at, 'm', dueSession: 's1');
        self::assertTrue($late->isCatchUp());
        self::assertSame('s1', $late->dueSession);
        self::assertNull($late->forConsequences()->dueSession);
        $this->refused(static fn (): mixed => new Occasion($at, 'm', 's1', '', 's1'), 'A change caught up was due in another session than the one it happens in.');
        $this->refused(static fn (): mixed => new Occasion($at, 'm', 's1', '', 's 2'), 'The identifier of a session is');
    }

    /**
     * @param list<PermanentChange> $changes
     *
     * @return list<array{int, string, int|null, int|null}>
     */
    private function lines(array $changes): array
    {
        return array_map(static fn (PermanentChange $change): array => [$change->sequence, $change->subject, $change->cause, $change->week], $changes);
    }

    private function at(string $when, string $note = ''): Occasion
    {
        return new Occasion(new DateTimeImmutable($when.' UTC'), 'member-gm', 'session-9', $note);
    }

    /**
     * @param Closure(): mixed $make
     * @param non-empty-string $message
     */
    private function refused(Closure $make, string $message): void
    {
        try {
            $make();
            self::fail('Accepted: '.$message);
        } catch (InvalidLegacyCampaign $invalidLegacyCampaign) {
            self::assertStringStartsWith($message, $invalidLegacyCampaign->getMessage());
        }
    }
}
