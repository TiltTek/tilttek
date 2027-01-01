<?php

declare(strict_types=1);

namespace Tilttek\AdventCalendarBundle\Tests\Unit\Infrastructure\Form;

use LogicException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Tilttek\AdventCalendar\PolicyKind;
use Tilttek\AdventCalendarBundle\Domain\Model\CalendarRecord;
use Tilttek\AdventCalendarBundle\Infrastructure\Form\CalendarData;

#[CoversClass(CalendarData::class)]
final class CalendarDataTest extends TestCase
{
    public function testTheDataIsACopyOfTheRecord(): void
    {
        $record = $this->record('winter');
        $data = CalendarData::of($record);

        self::assertEquals($record, $data->toRecord());
        self::assertNotSame($record, $data->toRecord());

        $data->title = 'Snow';
        self::assertSame('Winter', $record->title);
        self::assertEquals(new CalendarRecord(), new CalendarData()->toRecord());
    }

    public function testTheDataIsAppliedToTheRecordOfItsIdentifier(): void
    {
        $record = new CalendarRecord('winter');
        CalendarData::of($this->record('winter'))->applyTo($record);

        self::assertEquals($this->record('winter'), $record);
    }

    public function testTheDataOfAnotherCalendarIsRefused(): void
    {
        $record = new CalendarRecord('summer');

        try {
            CalendarData::of($this->record('winter'))->applyTo($record);
            self::fail('The identifier changed.');
        } catch (LogicException $logicException) {
            self::assertSame('The calendar "summer" keeps its identifier, which its openings are kept under: the form holds "winter".', $logicException->getMessage());
        }

        self::assertEquals(new CalendarRecord('summer'), $record);
    }

    private function record(string $id): CalendarRecord
    {
        return new CalendarRecord($id, 'Winter', 'Europe/Paris', '2026-12-01', '2026-12-10', PolicyKind::CatchUp, 2, true, [['kind' => 'badge', 'reference' => 'snow', 'quantity' => 1]]);
    }
}
