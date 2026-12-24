<?php

declare(strict_types=1);

namespace Tilttek\TableSafetyBundle\Tests\Unit\Infrastructure\Store;

use DateTimeImmutable;
use Phil\Resource\ResourceReference;
use PHPUnit\Framework\TestCase;
use Tilttek\TableSafety\Boundary;
use Tilttek\TableSafety\ConsentChecklist;
use Tilttek\TableSafety\ConsentLevel;
use Tilttek\TableSafety\Contract\FeedbackStore;
use Tilttek\TableSafety\Contract\ParticipationStore;
use Tilttek\TableSafety\Contract\SignalStore;
use Tilttek\TableSafety\Contract\TableStore;
use Tilttek\TableSafety\Feedback\Feedback;
use Tilttek\TableSafety\Feedback\StarsAndWishes;
use Tilttek\TableSafety\LinesAndVeils;
use Tilttek\TableSafety\Participation;
use Tilttek\TableSafety\SafetyTool;
use Tilttek\TableSafety\SessionZero\Answers;
use Tilttek\TableSafety\SessionZero\Templates;
use Tilttek\TableSafety\Signal\Audience;
use Tilttek\TableSafety\Signal\Signal;
use Tilttek\TableSafety\Signal\SignalKind;
use Tilttek\TableSafety\TableSettings;

/**
 * What every implementation of the four stores does, run against each.
 */
abstract class StoresTestCase extends TestCase
{
    abstract protected function tables(): TableStore;

    abstract protected function participations(): ParticipationStore;

    abstract protected function signals(): SignalStore;

    abstract protected function feedback(): FeedbackStore;

    public function testATableKeepsItsSettings(): void
    {
        $store = $this->tables();
        $table = ResourceReference::of('table', '7');
        $settings = new TableSettings([SafetyTool::XCard], true, Audience::GameMaster, ['clowns' => 'Clowns'], Templates::get('online'));

        self::assertNull($store->settings($table));

        $store->save($table, TableSettings::defaults());
        $store->save($table, $settings);
        $store->save(ResourceReference::of('table', '8'), TableSettings::defaults());

        self::assertEquals($settings, $store->settings($table));
        self::assertEquals(TableSettings::defaults(), $store->settings(ResourceReference::of('table', '8')));

        $store->remove($table);
        $store->remove(ResourceReference::of('table', '9'));

        self::assertNull($store->settings($table));
        self::assertNotNull($store->settings(ResourceReference::of('table', '8')));
    }

    public function testAParticipationIsKeptReplacedAndRemoved(): void
    {
        $store = $this->participations();
        $first = $this->participation('7', 'ana', LinesAndVeils::none()->with('gore', Boundary::Veil));
        $second = $this->participation('7', 'ana', LinesAndVeils::none()->with('gore', Boundary::Line), ConsentChecklist::none()->with('war', ConsentLevel::Red), new Answers(['tone' => 'dark', 'pillars' => ['combat'], 'own-1' => 'snacks'], ['own-1' => ['prompt' => 'What to bring?', 'options' => ['snacks' => 'Snacks']]]));

        self::assertNull($store->find($first->table, $first->participant));

        $store->save($first);
        $store->save($second);

        self::assertEquals($second->placed(1, 1), $store->find($first->table, $first->participant));
        self::assertEquals(new DateTimeImmutable('2026-11-12 17:30:00 UTC'), $store->find($first->table, $first->participant)?->firstAnsweredAt);
        self::assertEquals(new DateTimeImmutable('2026-11-12 18:00:00 UTC'), $store->find($first->table, $first->participant)?->updatedAt);
        self::assertNull($store->find(ResourceReference::of('table', '8'), $first->participant));
        self::assertNull($store->find($first->table, ResourceReference::of('member', 'bo')));

        $store->remove($first->table, ResourceReference::of('member', 'bo'));
        self::assertNotNull($store->find($first->table, $first->participant));

        $store->remove($first->table, $first->participant);
        self::assertNull($store->find($first->table, $first->participant));
    }

    public function testATableListsItsParticipations(): void
    {
        $store = $this->participations();
        $store->save($this->participation('7', 'cy'));
        $store->save($this->participation('7', 'ana'));
        $store->save($this->participation('8', 'bo'));

        $participants = array_map(static fn (Participation $participation): string => $participation->participant->toString(), $store->ofTable(ResourceReference::of('table', '7')));

        self::assertSame(['member:ana', 'member:cy'], $participants);
        self::assertSame([], $store->ofTable(ResourceReference::of('table', '9')));
    }

    public function testAParticipantIsFoundAndErasedAtEveryTable(): void
    {
        $store = $this->participations();
        $store->save($this->participation('7', 'ana'));
        $store->save($this->participation('8', 'ana'));
        $store->save($this->participation('8', 'bo'));

        $ana = ResourceReference::of('member', 'ana');

        $tables = array_map(static fn (Participation $participation): string => $participation->table->toString(), $store->ofParticipant($ana));
        sort($tables);

        self::assertSame(['table:7', 'table:8'], $tables);
        self::assertSame(2, $store->eraseParticipant($ana));
        self::assertSame([], $store->ofParticipant($ana));
        self::assertSame(0, $store->eraseParticipant($ana));
        self::assertCount(1, $store->ofTable(ResourceReference::of('table', '8')));
    }

    public function testSignalsAreKeptInTheOrderTheyWereRaised(): void
    {
        $store = $this->signals();
        $table = ResourceReference::of('table', '7');
        $late = $this->signal('7', SignalKind::Pause, '20:05');
        $early = $this->signal('7', SignalKind::XCard, '20:00', 'ana');
        $store->add($late);
        $store->add($early);
        $store->add($this->signal('8', SignalKind::XCard, '20:01'));

        self::assertEquals([$early, $late], $store->recent($table));
        self::assertEquals([$late], $store->recent($table, new DateTimeImmutable('2026-11-12 20:00:00 UTC')));
        self::assertEquals([$late], $store->recent($table, null, 1));
        self::assertSame([], $store->recent($table, new DateTimeImmutable('2026-11-12 20:05:00 UTC')));
        self::assertSame([], $store->recent(ResourceReference::of('table', '9')));
    }

    public function testTheLastCheckInIsReadWithoutItsAnswers(): void
    {
        $store = $this->signals();
        $table = ResourceReference::of('table', '7');
        $second = new DateTimeImmutable('2026-11-12 20:00:10.200000 UTC');
        $first = new Signal(Signal::newId(), $table, SignalKind::CheckIn, Audience::Table, $second);
        $last = new Signal(Signal::newId(), $table, SignalKind::CheckIn, Audience::Table, $second->modify('+300 milliseconds'));
        $answer = static fn (SignalKind $kind, Signal $checkIn, string $after): Signal => new Signal(Signal::newId(), $table, $kind, Audience::Table, $second->modify($after), checkIn: $checkIn->id);

        $store->add($last);
        $store->add($first);
        $store->add($this->signal('8', SignalKind::CheckIn, '20:20'));

        // Answers to the first check-in, one of them kept after the last check-in was asked, in the same second.
        $store->add($answer(SignalKind::NotOkay, $first, '+100 milliseconds'));
        $store->add($answer(SignalKind::NotOkay, $first, '+500 milliseconds'));
        $store->add($this->signal('7', SignalKind::Unsure, '19:59'));

        for ($i = 0; $i < 7; ++$i) {
            $store->add($answer(0 === $i % 3 ? SignalKind::Unsure : SignalKind::AllGood, $last, \sprintf('+%d seconds', $i + 1)));
        }

        self::assertNull($store->lastCheckIn(ResourceReference::of('table', '9')));
        self::assertSame($last->id, $store->lastCheckIn($table)?->id);
        self::assertSame(SignalKind::CheckIn, $store->lastCheckIn(ResourceReference::of('table', '8'))?->kind);
        $counts = $store->countAnswers($table, $last->id);
        ksort($counts);
        self::assertSame([SignalKind::AllGood->value => 4, SignalKind::Unsure->value => 3], $counts);
        self::assertSame([SignalKind::NotOkay->value => 2], $store->countAnswers($table, $first->id));
        self::assertSame([], $store->countAnswers(ResourceReference::of('table', '8'), $last->id));
        self::assertSame($last->id, $store->recent($table)[\count($store->recent($table)) - 1]->checkIn);
    }

    public function testTheRecentSignalsAreTheLastHundredByDefault(): void
    {
        $store = $this->signals();
        $table = ResourceReference::of('table', '7');

        for ($i = 0; $i < 101; ++$i) {
            $store->add(new Signal(Signal::newId(), $table, SignalKind::Pause, Audience::Table, new DateTimeImmutable('2026-11-12 20:00:00 UTC')->modify(\sprintf('+%d seconds', $i))));
        }

        $recent = $store->recent($table);

        self::assertCount(100, $recent);
        self::assertEquals(new DateTimeImmutable('2026-11-12 20:00:01 UTC'), $recent[0]->raisedAt);
        self::assertEquals(new DateTimeImmutable('2026-11-12 20:01:40 UTC'), $recent[99]->raisedAt);
    }

    public function testTheRecentSignalsOfAnAudienceAreLeftOutBeforeTheLimit(): void
    {
        $store = $this->signals();
        $table = ResourceReference::of('table', '7');
        $public = $this->signal('7', SignalKind::XCard, '20:00');
        $discreet = [];

        foreach (['20:01', '20:02', '20:03'] as $at) {
            $discreet[] = new Signal(Signal::newId(), $table, SignalKind::OpenDoor, Audience::GameMaster, new DateTimeImmutable('2026-11-12 '.$at.':00 UTC'));
        }

        foreach ([$public, ...$discreet] as $signal) {
            $store->add($signal);
        }

        $store->add($this->signal('8', SignalKind::Pause, '20:04'));

        self::assertEquals([$public], $store->recent($table, null, 2, Audience::Table));
        self::assertEquals([$public], $store->recent($table, new DateTimeImmutable('2026-11-12 19:59:00 UTC'), 1, Audience::Table));
        self::assertSame([], $store->recent($table, new DateTimeImmutable('2026-11-12 20:00:00 UTC'), 5, Audience::Table));
        self::assertEquals(\array_slice($discreet, 1), $store->recent($table, null, 2));
        self::assertEquals($discreet, $store->recent($table, null, 5, Audience::GameMaster));
    }

    public function testTheAlertsNotSeenAreReadOldestFirst(): void
    {
        $store = $this->signals();
        $table = ResourceReference::of('table', '7');
        $first = $this->signal('7', SignalKind::XCard, '20:00');
        $seen = $this->signal('7', SignalKind::Pause, '20:01');
        $second = new Signal(Signal::newId(), $table, SignalKind::NotOkay, Audience::GameMaster, new DateTimeImmutable('2026-11-12 20:02:00 UTC'));
        $third = $this->signal('7', SignalKind::OpenDoor, '20:05');

        foreach ([$third, $seen, $first, $second] as $signal) {
            $store->add($signal);
        }

        $store->add($this->signal('7', SignalKind::CheckIn, '20:03'));
        $store->add($this->signal('7', SignalKind::AllGood, '20:04'));
        $store->add($elsewhere = $this->signal('8', SignalKind::XCard, '20:03'));
        $store->acknowledge($table, $seen->id, new DateTimeImmutable('2026-11-12 20:06:00 UTC'));

        self::assertEquals([$first, $second, $third], $store->unacknowledged($table, 10));
        self::assertEquals([$first], $store->unacknowledged($table, 1));
        self::assertEquals([$second, $third], $store->unacknowledged($table, 5, $first->id));
        self::assertEquals([$second], $store->unacknowledged($table, 1, $seen->id));
        self::assertSame([], $store->unacknowledged($table, 5, $third->id));
        self::assertEquals([$first, $second, $third], $store->unacknowledged($table, 5, 'gone'));
        self::assertEquals([$first, $second, $third], $store->unacknowledged($table, 5, $elsewhere->id));
        self::assertSame(3, $store->countUnacknowledged($table));
        self::assertSame([], $store->unacknowledged(ResourceReference::of('table', '9'), 5));
        self::assertSame(0, $store->countUnacknowledged(ResourceReference::of('table', '9')));
    }

    public function testASignalIsAcknowledgedOnce(): void
    {
        $store = $this->signals();
        $table = ResourceReference::of('table', '7');
        $signal = $this->signal('7', SignalKind::XCard, '20:00');
        $store->add($signal);
        $at = new DateTimeImmutable('2026-11-12 20:01:00 UTC');

        self::assertNull($store->acknowledge(ResourceReference::of('table', '8'), $signal->id, $at));
        self::assertNull($store->acknowledge($table, Signal::newId(), $at));

        $seen = $store->acknowledge($table, $signal->id, $at);

        self::assertEquals($signal->acknowledge($at), $seen);
        self::assertEquals([$signal->acknowledge($at)], $store->recent($table));
        self::assertNull($store->acknowledge($table, $signal->id, new DateTimeImmutable('2026-11-12 20:02:00 UTC')));
        self::assertEquals([$signal->acknowledge($at)], $store->recent($table));
    }

    public function testAParticipantsNameIsTakenOffTheirSignals(): void
    {
        $store = $this->signals();
        $ana = ResourceReference::of('member', 'ana');
        $named = $this->signal('7', SignalKind::XCard, '20:00', 'ana');
        $other = $this->signal('8', SignalKind::OpenDoor, '20:01', 'ana');
        $bo = $this->signal('7', SignalKind::Pause, '20:02', 'bo');
        $anonymous = $this->signal('7', SignalKind::Rewind, '20:03');

        foreach ([$named, $other, $bo, $anonymous] as $signal) {
            $store->add($signal);
        }

        $ids = array_map(static fn (Signal $signal): string => $signal->id, $store->ofParticipant($ana));
        sort($ids);
        $expected = [$named->id, $other->id];
        sort($expected);

        self::assertSame($expected, $ids);
        self::assertSame(2, $store->forgetParticipant($ana));
        self::assertSame([], $store->ofParticipant($ana));
        self::assertSame(0, $store->forgetParticipant($ana));
        self::assertEquals([$named->anonymous(), $bo, $anonymous], $store->recent(ResourceReference::of('table', '7')));
        self::assertEquals([$other->anonymous()], $store->recent(ResourceReference::of('table', '8')));
    }

    public function testOldSignalsArePurged(): void
    {
        $store = $this->signals();
        $table = ResourceReference::of('table', '7');
        $old = $this->signal('7', SignalKind::XCard, '19:00');
        $edge = $this->signal('7', SignalKind::Pause, '20:00');
        $other = $this->signal('8', SignalKind::Pause, '19:00');

        foreach ([$old, $edge, $other] as $signal) {
            $store->add($signal);
        }

        self::assertSame(2, $store->purge(new DateTimeImmutable('2026-11-12 20:00:00 UTC')));
        self::assertEquals([$edge], $store->recent($table));
        self::assertSame([], $store->recent(ResourceReference::of('table', '8')));
        self::assertSame(0, $store->purge(new DateTimeImmutable('2026-11-12 20:00:00 UTC')));
    }

    public function testFeedbackIsKeptBySession(): void
    {
        $store = $this->feedback();
        $table = ResourceReference::of('table', '7');
        $first = $this->feedbackOf('7', 's1', 'cy', ['a']);
        $replaced = $this->feedbackOf('7', 's1', 'cy', ['b'], ['c']);
        $ana = $this->feedbackOf('7', 's1', 'ana', ['d']);
        $store->save($first);
        $store->save($replaced);
        $store->save($ana);
        $store->save($this->feedbackOf('7', 's2', 'ana', ['e']));
        $store->save($this->feedbackOf('8', 's1', 'ana', ['f']));

        self::assertEquals([$ana->placed(2), $replaced->placed(1)], $store->ofSession($table, 's1'));
        self::assertSame([], $store->ofSession($table, 's3'));
    }

    public function testFeedbackKeepsTheMomentOfItsFirstStarsAndWishes(): void
    {
        $store = $this->feedback();
        $feedback = new Feedback(ResourceReference::of('table', '7'), 's1', ResourceReference::of('member', 'ana'), new StarsAndWishes(['a']), new DateTimeImmutable('2026-11-12 20:05:00 UTC'), new DateTimeImmutable('2026-11-12 20:00:00 UTC'));
        $store->save($feedback);

        self::assertEquals([$feedback->placed(1)], $store->ofSession(ResourceReference::of('table', '7'), 's1'));
        self::assertEquals([$feedback->placed(1)], $store->ofParticipant(ResourceReference::of('member', 'ana')));
    }

    public function testAFeedbackKeepsItsPlaceAndANewOneTakesTheNext(): void
    {
        $store = $this->feedback();
        $table = ResourceReference::of('table', '7');
        $places = static function (string $session = 's1') use ($store, $table): array {
            $places = [];

            foreach ($store->ofSession($table, $session) as $feedback) {
                $places[$feedback->isVacated() ? 'vacated' : $feedback->participant->id] = $feedback->place;
            }

            ksort($places);

            return $places;
        };

        // All of the same second, and the last to arrive the first by reference.
        foreach (['bo', 'cy', 'dee', 'ana'] as $participant) {
            $store->save($this->feedbackOf('7', 's1', $participant, ['a']));
        }

        $store->save($this->feedbackOf('7', 's2', 'dee', ['a']));
        $store->save($this->feedbackOf('7', 's1', 'bo', ['b']));

        self::assertSame(['ana' => 4, 'bo' => 1, 'cy' => 2, 'dee' => 3], $places());
        self::assertSame(['dee' => 1], $places('s2'));

        $store->eraseParticipant(ResourceReference::of('member', 'ana'));
        $store->save($this->feedbackOf('7', 's1', 'ana', ['again']));

        self::assertSame(['ana' => 5, 'bo' => 1, 'cy' => 2, 'dee' => 3, 'vacated' => 4], $places());
    }

    public function testAParticipationHasAPlaceInEachSummaryItAnswers(): void
    {
        $store = $this->participations();
        $places = static function (string $table = '7') use ($store): array {
            $places = [];

            foreach ($store->ofTable(ResourceReference::of('table', $table)) as $participation) {
                $places[$participation->participant->id] = [$participation->agreementPlace, $participation->pactPlace];
            }

            return $places;
        };
        $zero = new Answers(['tone' => 'dark']);

        $store->save($this->participation('7', 'cy', LinesAndVeils::none(), null, $zero));
        $store->save($this->participation('7', 'bo'));
        $store->save($this->participation('7', 'ana', LinesAndVeils::none(), ConsentChecklist::none()->with('war', ConsentLevel::Red), $zero));
        $store->save($this->participation('8', 'dee', null, null, $zero));

        self::assertSame(['ana' => [2, 2], 'bo' => [1, null], 'cy' => [null, 1]], $places());
        self::assertSame(['dee' => [1, 1]], $places('8'));

        $store->save($this->participation('7', 'cy', null, null, $zero));
        $store->save($this->participation('7', 'ana', null, null, Answers::none()));
        $store->save($this->participation('7', 'bo', null, null, $zero));

        self::assertSame(['ana' => [2, null], 'bo' => [1, 2], 'cy' => [3, 1]], $places());
    }

    public function testOldFeedbackIsPurged(): void
    {
        $store = $this->feedback();
        $at = static fn (string $moment): DateTimeImmutable => new DateTimeImmutable('2026-11-12 '.$moment.' UTC');
        $given = static fn (string $session, string $moment): Feedback => new Feedback(ResourceReference::of('table', '7'), $session, ResourceReference::of('member', 'ana'), new StarsAndWishes(['The heist']), $at($moment), $at('19:00:00'));
        $store->save($given('s1', '20:00:00'));
        $store->save($given('s2', '21:00:00'));
        $store->save($given('s3', '22:00:00'));

        self::assertSame(1, $store->purge($at('21:00:00')));
        self::assertSame(['s2', 's3'], array_map(static fn (Feedback $feedback): string => $feedback->session, $store->ofParticipant(ResourceReference::of('member', 'ana'))));
        self::assertSame(0, $store->purge($at('21:00:00')));
    }

    public function testAParticipantsFeedbackIsFoundAndErased(): void
    {
        $store = $this->feedback();
        $ana = ResourceReference::of('member', 'ana');
        $store->save($this->feedbackOf('7', 's1', 'ana', ['a']));
        $store->save($this->feedbackOf('7', 's2', 'ana', ['b']));
        $store->save($this->feedbackOf('8', 's1', 'ana', ['c']));
        $store->save($this->feedbackOf('7', 's1', 'bo', ['d']));

        $stars = array_map(static fn (Feedback $feedback): string => $feedback->starsAndWishes->stars[0], $store->ofParticipant($ana));
        sort($stars);

        self::assertSame(['a', 'b', 'c'], $stars);
        self::assertSame(3, $store->eraseParticipant($ana));
        self::assertSame([], $store->ofParticipant($ana));
        self::assertSame(0, $store->eraseParticipant($ana));
        self::assertSame([], $store->ofSession(ResourceReference::of('table', '7'), 's2'));

        $places = $store->ofSession(ResourceReference::of('table', '7'), 's1');
        self::assertCount(2, $places);
        $vacated = array_find($places, static fn (Feedback $feedback): bool => $feedback->isVacated());
        self::assertNotNull($vacated);
        self::assertTrue($vacated->starsAndWishes->isEmpty());
        self::assertSame(1, $vacated->place);
        self::assertEquals([$this->feedbackOf('7', 's1', 'ana', ['a'])->firstGivenAt, $vacated->firstGivenAt], [$vacated->firstGivenAt, $vacated->givenAt]);

        self::assertSame(1, $store->eraseParticipant(ResourceReference::of('member', 'bo')));
        self::assertSame([], $store->ofSession(ResourceReference::of('table', '7'), 's1'));
    }

    public function testThePurgeLeavesAVacatedPlaceWhileTheSessionHoldsALaterFeedback(): void
    {
        $store = $this->feedback();
        $table = ResourceReference::of('table', '7');
        $at = static fn (string $moment): DateTimeImmutable => new DateTimeImmutable('2026-11-12 '.$moment.' UTC');
        $given = static fn (string $session, string $participant, string $moment): Feedback => new Feedback($table, $session, ResourceReference::of('member', $participant), new StarsAndWishes(['The heist']), $at($moment), $at('19:00:00'));
        $named = static fn (array $places): array => array_values(array_filter(array_map(static fn (Feedback $feedback): string => $feedback->participant->toString(), $places), static fn (string $participant): bool => !str_starts_with($participant, 'vacated:')));
        $store->save($given('s1', 'ana', '20:00:00'));
        $store->save($given('s1', 'bo', '20:30:00'));
        $store->save($given('s1', 'cy', '22:00:00'));
        $store->save($given('s2', 'bo', '22:00:00'));

        self::assertSame(1, $store->purge($at('20:30:00')));
        self::assertSame(0, $store->purge($at('20:30:00')));
        self::assertCount(3, $store->ofSession($table, 's1'));
        self::assertSame(['member:bo', 'member:cy'], $named($store->ofSession($table, 's1')));

        self::assertSame(1, $store->purge($at('21:00:00')));
        self::assertCount(3, $store->ofSession($table, 's1'));
        self::assertCount(1, $store->ofSession($table, 's2'));

        self::assertSame(2, $store->purge($at('23:00:00')));
        self::assertSame([], $store->ofSession($table, 's1'));
        self::assertSame([], $store->ofSession($table, 's2'));
    }

    protected function participation(string $table, string $participant, ?LinesAndVeils $linesAndVeils = null, ?ConsentChecklist $consent = null, ?Answers $answers = null): Participation
    {
        return new Participation(
            ResourceReference::of('table', $table),
            ResourceReference::of('member', $participant),
            $linesAndVeils ?? LinesAndVeils::none()->with('gore', Boundary::Line),
            $consent ?? ConsentChecklist::none(),
            $answers ?? Answers::none(),
            new DateTimeImmutable('2026-11-12 18:00:00 UTC'),
            new DateTimeImmutable('2026-11-12 17:30:00 UTC'),
        );
    }

    protected function signal(string $table, SignalKind $kind, string $at, ?string $by = null): Signal
    {
        return new Signal(Signal::newId(), ResourceReference::of('table', $table), $kind, Audience::Table, new DateTimeImmutable('2026-11-12 '.$at.':00 UTC'), null === $by ? null : ResourceReference::of('member', $by));
    }

    /**
     * @param list<string> $stars
     * @param list<string> $wishes
     */
    protected function feedbackOf(string $table, string $session, string $participant, array $stars, array $wishes = []): Feedback
    {
        return new Feedback(ResourceReference::of('table', $table), $session, ResourceReference::of('member', $participant), new StarsAndWishes($stars, $wishes), new DateTimeImmutable('2026-11-12 23:00:00 UTC'));
    }
}
