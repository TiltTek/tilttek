<?php

declare(strict_types=1);

namespace Tilttek\PlayInsightsBundle\Tests\Unit\Infrastructure;

use PHPUnit\Framework\TestCase;
use Tilttek\PlayInsightsBundle\Application\Contract\TallyStore;
use Tilttek\PlayInsightsBundle\Domain\StepOutcome;
use Tilttek\PlayInsightsBundle\Domain\Tally;
use Tilttek\PlayInsightsBundle\Domain\TallyKey;
use Tilttek\PlayInsightsBundle\Domain\TallyKind;

/**
 * What every store of the counts does.
 */
abstract class TallyStoreTestCase extends TestCase
{
    abstract protected function store(): TallyStore;

    public function testAddingToAKeyOnADaySumsTheCounts(): void
    {
        $store = $this->store();
        $store->add(TallyKey::die('d6'), '2026-12-10', 3);
        $store->add(TallyKey::die('d6'), '2026-12-10', 4);

        self::assertEquals([new Tally(TallyKey::die('d6'), '2026-12-10', 7)], $store->between(TallyKind::Die, '2026-12-10', '2026-12-10'));
    }

    public function testEachPartOfTheKeyKeepsItsOwnCount(): void
    {
        $store = $this->store();

        foreach ([
            TallyKey::questStep('hunt', 'lair', StepOutcome::Started),
            TallyKey::questStep('hunt', 'lair', StepOutcome::Failed),
            TallyKey::questStep('hunt', 'track', StepOutcome::Started),
            TallyKey::questStep('escort', 'lair', StepOutcome::Started),
            TallyKey::badge('hunt'),
        ] as $i => $key) {
            $store->add($key, '2026-12-10', $i + 1);
        }

        $store->add(TallyKey::questStep('hunt', 'lair', StepOutcome::Started), '2026-12-11', 10);

        self::assertEquals([
            new Tally(TallyKey::questStep('escort', 'lair', StepOutcome::Started), '2026-12-10', 4),
            new Tally(TallyKey::questStep('hunt', 'lair', StepOutcome::Failed), '2026-12-10', 2),
            new Tally(TallyKey::questStep('hunt', 'lair', StepOutcome::Started), '2026-12-10', 1),
            new Tally(TallyKey::questStep('hunt', 'track', StepOutcome::Started), '2026-12-10', 3),
            new Tally(TallyKey::questStep('hunt', 'lair', StepOutcome::Started), '2026-12-11', 10),
        ], $store->between(TallyKind::QuestStep, '2026-12-01', '2026-12-31'));
        self::assertEquals([new Tally(TallyKey::badge('hunt'), '2026-12-10', 5)], $store->between(TallyKind::Badge, '2026-12-01', '2026-12-31'));
    }

    public function testTheSameNameOfTwoKindsKeepsTwoCounts(): void
    {
        $store = $this->store();
        $store->add(TallyKey::badge('d6'), '2026-12-10', 1);
        $store->add(TallyKey::die('d6'), '2026-12-10', 2);

        self::assertEquals([new Tally(TallyKey::badge('d6'), '2026-12-10', 1)], $store->between(TallyKind::Badge, '2026-12-10', '2026-12-10'));
        self::assertEquals([new Tally(TallyKey::die('d6'), '2026-12-10', 2)], $store->between(TallyKind::Die, '2026-12-10', '2026-12-10'));
    }

    public function testTheDaysReadIncludeTheFirstAndTheLast(): void
    {
        $store = $this->store();

        foreach (['2026-12-09', '2026-12-10', '2026-12-11', '2026-12-12', '2026-12-13'] as $day) {
            $store->add(TallyKey::level('warrior', 2), $day, 1);
        }

        self::assertSame(['2026-12-10', '2026-12-11', '2026-12-12'], array_map(static fn (Tally $tally): string => $tally->day, $store->between(TallyKind::Level, '2026-12-10', '2026-12-12')));
        self::assertEquals([new Tally(TallyKey::level('warrior', 2), '2026-12-13', 1)], $store->between(TallyKind::Level, '2026-12-13', '2026-12-13'));
        self::assertSame([], $store->between(TallyKind::Die, '2026-12-01', '2026-12-31'));
    }
}
