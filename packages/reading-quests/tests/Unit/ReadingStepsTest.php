<?php

declare(strict_types=1);

namespace Tilttek\ReadingQuests\Tests\Unit;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Tilttek\Activity\Activity;
use Tilttek\Quests\Exception\InvalidQuest;
use Tilttek\Quests\StepMeasure;
use Tilttek\ReadingQuests\Exception\InvalidReadingQuest;
use Tilttek\ReadingQuests\ReadingSteps;
use Tilttek\ReadingQuests\ReadingUnit;
use Tilttek\ReadingQuests\ReadingVerbs;
use Tilttek\ReadingQuests\Tests\Unit\Fixture\Shelf;

#[CoversClass(ReadingSteps::class)]
final class ReadingStepsTest extends TestCase
{
    /**
     * @param array<string, bool|int|string> $context
     */
    private function activity(string $verb, int $quantity = 1, array $context = []): Activity
    {
        return Activity::of('k', Shelf::READER, $verb, Shelf::now(), 'book:rulebook', $quantity, $context);
    }

    public function testStartAcceptsAFirstPositionOfAMatchingBook(): void
    {
        $step = ReadingSteps::start('open', ['genre' => 'rpg']);

        self::assertSame('open', $step->code);
        self::assertSame(1, $step->target);
        self::assertSame(StepMeasure::Count, $step->measure);
        self::assertTrue($step->accepts($this->activity(ReadingVerbs::STARTED, context: ['genre' => 'rpg'])));
        self::assertFalse($step->accepts($this->activity(ReadingVerbs::STARTED, context: ['genre' => 'novel'])));
        self::assertFalse($step->accepts($this->activity(ReadingVerbs::FINISHED, context: ['genre' => 'rpg'])));
    }

    public function testFinishCountsBooks(): void
    {
        $step = ReadingSteps::finish('three-local', 3, ['author_region' => 'qc']);

        self::assertSame(3, $step->target);
        self::assertSame(StepMeasure::Count, $step->measure);
        self::assertTrue($step->accepts($this->activity(ReadingVerbs::FINISHED, context: ['author_region' => 'qc', 'system' => 'x'])));
        self::assertFalse($step->accepts($this->activity(ReadingVerbs::FINISHED)));
        self::assertSame(1, ReadingSteps::finish('one')->target);
        self::assertTrue(ReadingSteps::finish('any')->accepts($this->activity(ReadingVerbs::FINISHED)));
    }

    public function testReadTotalsTheAmountOfItsUnit(): void
    {
        $step = ReadingSteps::read('pages', 300, ReadingUnit::Pages, ['supplement' => true]);

        self::assertSame(300, $step->target);
        self::assertSame(StepMeasure::Total, $step->measure);
        self::assertTrue($step->accepts($this->activity(ReadingVerbs::READ, 40, ['supplement' => true, 'unit' => 'pages'])));
        self::assertSame(40, $step->valueOf($this->activity(ReadingVerbs::READ, 40, ['supplement' => true, 'unit' => 'pages'])));
        self::assertFalse($step->accepts($this->activity(ReadingVerbs::READ, 40, ['supplement' => true, 'unit' => 'minutes'])));
        self::assertFalse($step->accepts($this->activity(ReadingVerbs::READ, 40, ['unit' => 'pages'])));
        self::assertTrue(ReadingSteps::read('minutes', 60, ReadingUnit::Minutes)->accepts($this->activity(ReadingVerbs::READ, 5, ['unit' => 'minutes'])));
    }

    public function testTheFactsOfAStepAreChecked(): void
    {
        $this->expectException(InvalidReadingQuest::class);
        $this->expectExceptionMessageIsOrContains('The step "pages" cannot set the fact "unit"');

        ReadingSteps::read('pages', 300, ReadingUnit::Pages, ['unit' => 'minutes']);
    }

    public function testTheFactsOfACountedStepAreChecked(): void
    {
        $this->expectException(InvalidReadingQuest::class);
        $this->expectExceptionMessageIsOrContains('The step "open" has a fact out of shape');

        ReadingSteps::start('open', ['Genre' => 'rpg']);
    }

    public function testAStepCodeIsCheckedByTheQuests(): void
    {
        $this->expectException(InvalidQuest::class);

        ReadingSteps::finish('Three Books', 3);
    }
}
