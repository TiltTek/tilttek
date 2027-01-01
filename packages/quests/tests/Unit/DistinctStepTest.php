<?php

declare(strict_types=1);

namespace Tilttek\Quests\Tests\Unit;

use DateTimeImmutable;
use Phil\Resource\ResourceReference;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tilttek\Activity\Activity;
use Tilttek\Quests\Contribution;
use Tilttek\Quests\Exception\InvalidQuest;
use Tilttek\Quests\Marker;
use Tilttek\Quests\Progress\ProgressCalculator;
use Tilttek\Quests\Progress\QuestProgress;
use Tilttek\Quests\Quest;
use Tilttek\Quests\QuestKind;
use Tilttek\Quests\Scope;
use Tilttek\Quests\Step;
use Tilttek\Quests\StepMeasure;

#[CoversClass(Step::class)]
#[CoversClass(ProgressCalculator::class)]
final class DistinctStepTest extends TestCase
{
    public function testAValueCountsOnceForEachMemberAtItsFirstMoment(): void
    {
        $progress = $this->calculate(3, [
            $this->at('1', 'hall', '10:00'),
            $this->at('1', 'hall', '11:00'),
            $this->at('2', 'hall', '12:00'),
            $this->at('2', null, '12:30'),
            $this->at('1', 'garden', '13:00'),
            $this->at('1', 'attic', '14:00'),
        ]);

        // Two members at the same place bring two, as their first visits did.
        self::assertSame(4, $progress->steps[0]->value);
        self::assertEquals(new DateTimeImmutable('2027-03-05 13:00:00 UTC'), $progress->steps[0]->doneAt);
        self::assertSame(['member:1', 'member:2'], $progress->members);
    }

    public function testTheSameValueAgainBringsNothing(): void
    {
        self::assertSame(1, $this->calculate(2, [$this->at('1', 'hall', '10:00'), $this->at('1', 'hall', '11:00')])->steps[0]->value);
    }

    public function testAnActivityWithoutTheValueIsNotAccepted(): void
    {
        $step = new Step('places', new Scope(['attendance.recorded']), 2, StepMeasure::Distinct, new Marker(['place']));
        $at = new DateTimeImmutable('2027-03-05 10:00:00 UTC');

        self::assertTrue($step->accepts(Activity::of('a', 'member:1', 'attendance.recorded', $at, context: ['place' => 'hall'])));
        self::assertFalse($step->accepts(Activity::of('b', 'member:1', 'attendance.recorded', $at)));
        self::assertFalse($step->accepts(Activity::of('c', 'member:1', 'game.played', $at, context: ['place' => 'hall'])));
    }

    /**
     * @return iterable<string, array{StepMeasure, ?Marker}>
     */
    public static function incomplete(): iterable
    {
        yield 'different values of nothing' => [StepMeasure::Distinct, null];
        yield 'a count by place' => [StepMeasure::Count, new Marker(['place'])];
        yield 'a total by place' => [StepMeasure::Total, new Marker(['place'])];
    }

    #[DataProvider('incomplete')]
    public function testTheMeasureAndTheEntriesGoTogether(StepMeasure $measure, ?Marker $by): void
    {
        $this->expectExceptionObject(InvalidQuest::because('A step that counts different values says what tells them apart, and no other does; "places" is not so.'));
        new Step('places', new Scope(['a.b']), 2, $measure, $by);
    }

    /**
     * @param list<Contribution> $contributions
     */
    private function calculate(int $target, array $contributions): QuestProgress
    {
        return ProgressCalculator::calculate(new Quest('q', [new Step('places', new Scope(['attendance.recorded']), $target, StepMeasure::Distinct, new Marker(['place']))], QuestKind::Community), $contributions);
    }

    private function at(string $member, ?string $mark, string $time): Contribution
    {
        return new Contribution('q', 'places', ResourceReference::of('member', $member), $member.$time, 1, new DateTimeImmutable('2027-03-05 '.$time.':00 UTC'), $mark);
    }
}
