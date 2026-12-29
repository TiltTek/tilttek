<?php

declare(strict_types=1);

namespace Tilttek\ReadingQuestsBundle\Tests\Unit\Infrastructure;

use Phil\PrivacyBundle\Domain\Retention\ErasureEffect;
use Phil\PrivacyBundle\Domain\Subject\DataSubject;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Tilttek\ReadingQuests\ReadingGoal;
use Tilttek\ReadingQuests\ReadingTotal;
use Tilttek\ReadingQuests\ReadingUnit;
use Tilttek\ReadingQuestsBundle\Domain\ValueObject\StoredReading;
use Tilttek\ReadingQuestsBundle\Infrastructure\Doctrine\DbalGoalRepository;
use Tilttek\ReadingQuestsBundle\Infrastructure\Doctrine\DbalReadingRepository;
use Tilttek\ReadingQuestsBundle\Infrastructure\Doctrine\ReadingTables;
use Tilttek\ReadingQuestsBundle\Infrastructure\Privacy\ReadingPrivacy;
use Tilttek\ReadingQuestsBundle\Tests\Unit\Fixture\Database;
use Tilttek\ReadingQuestsBundle\Tests\Unit\Fixture\Shelf;

#[CoversClass(ReadingPrivacy::class)]
final class ReadingPrivacyTest extends TestCase
{
    private DbalReadingRepository $readings;

    private DbalGoalRepository $goals;

    private ReadingPrivacy $privacy;

    protected function setUp(): void
    {
        $connection = Database::connection();
        $this->readings = new DbalReadingRepository($connection);
        $this->goals = new DbalGoalRepository($connection);
        $this->privacy = new ReadingPrivacy($this->readings, $this->goals, 'member');
    }

    public function testTheModuleIsNamed(): void
    {
        self::assertSame('tilttek_reading_quests', $this->privacy->module()->value);
    }

    public function testAReaderWithNothingExportsNothing(): void
    {
        self::assertSame([], $this->privacy->export(DataSubject::fromString('44')));
    }

    public function testTheExportListsEveryReadingAndEveryGoal(): void
    {
        $this->readings->save(Shelf::READER, Shelf::BOOK, new StoredReading(1, Shelf::progressAt(3, true), 0, new ReadingTotal(ReadingUnit::Pages, 200)));
        $this->readings->save(Shelf::READER, 'zine', new StoredReading(1, Shelf::progressAt(1)));
        $this->readings->save(Shelf::READER, 'unopened', StoredReading::first());
        $this->readings->save('member:45', Shelf::BOOK, new StoredReading(1, Shelf::progressAt(2)));

        $this->goals->save(Shelf::READER, ReadingGoal::amount(2026, 600, ReadingUnit::Minutes));
        $this->goals->save(Shelf::READER, ReadingGoal::books(2027, 5));

        self::assertSame([
            'readings' => [
                ['book' => Shelf::BOOK, 'reading' => 1, 'block' => 'b3', 'offset' => 99, 'furthest_percent' => 100, 'updated_at' => '2026-12-01T09:00:00.000+00:00', 'completed_at' => '2026-12-01T09:00:00.000+00:00', 'unit' => 'pages', 'total' => 200],
                ['book' => 'unopened', 'reading' => 1, 'block' => null, 'offset' => null, 'furthest_percent' => 0, 'updated_at' => null, 'completed_at' => null, 'unit' => null, 'total' => null],
                ['book' => 'zine', 'reading' => 1, 'block' => 'b1', 'offset' => 0, 'furthest_percent' => 25, 'updated_at' => '2026-12-01T09:00:00.000+00:00', 'completed_at' => null, 'unit' => null, 'total' => null],
            ],
            'goals' => [
                ['year' => 2026, 'target' => 600, 'unit' => 'minutes'],
                ['year' => 2027, 'target' => 5, 'unit' => null],
            ],
        ], $this->privacy->export(DataSubject::fromString('44')));
    }

    public function testGoalsAloneAreExportedWithoutReadings(): void
    {
        $this->goals->save(Shelf::READER, ReadingGoal::books(2027, 5));

        self::assertSame(['goals' => [['year' => 2027, 'target' => 5, 'unit' => null]]], $this->privacy->export(DataSubject::fromString('44')));
    }

    public function testTheErasureDeletesTheReaderAloneAndReportsTheSameWhenSentAgain(): void
    {
        $this->readings->save(Shelf::READER, Shelf::BOOK, new StoredReading(1, Shelf::progressAt(1)));
        $this->readings->save('member:45', Shelf::BOOK, new StoredReading(1, Shelf::progressAt(2)));

        $this->goals->save(Shelf::READER, ReadingGoal::books(2027, 5));
        $this->goals->save('member:45', ReadingGoal::books(2027, 6));

        $subject = DataSubject::fromString('44');
        $effects = [ReadingTables::READINGS => ErasureEffect::Deleted, ReadingTables::GOALS => ErasureEffect::Deleted];

        $report = $this->privacy->erase($subject);

        self::assertSame('tilttek_reading_quests', $report->module->value);
        self::assertSame($effects, $report->effects);
        self::assertSame([], $this->privacy->export($subject));
        self::assertNotNull($this->readings->current('member:45', Shelf::BOOK));
        self::assertNotNull($this->goals->goal('member:45', 2027));
        self::assertSame($effects, $this->privacy->erase($subject)->effects);
    }

    public function testTheMemberKindNamesTheReader(): void
    {
        $this->goals->save('user:44', ReadingGoal::books(2027, 5));

        self::assertSame([], $this->privacy->export(DataSubject::fromString('44')));
        self::assertSame(['goals' => [['year' => 2027, 'target' => 5, 'unit' => null]]], new ReadingPrivacy($this->readings, $this->goals, 'user')->export(DataSubject::fromString('44')));
    }
}
