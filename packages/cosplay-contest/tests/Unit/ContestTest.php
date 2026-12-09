<?php

declare(strict_types=1);

namespace Tilttek\CosplayContest\Tests\Unit;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tilttek\CosplayContest\Contest;
use Tilttek\CosplayContest\Division;
use Tilttek\CosplayContest\Exception\InvalidCosplayContest;
use Tilttek\CosplayContest\Exception\UnknownEntry;
use Tilttek\CosplayContest\Tests\Unit\Fixture\Masquerade;
use Tilttek\CosplayContest\Text;

#[CoversClass(Contest::class)]
#[CoversClass(Division::class)]
#[CoversClass(Text::class)]
final class ContestTest extends TestCase
{
    public function testAContestKeepsItsDivisionsInOrderAndItsInstantsInUtc(): void
    {
        $contest = Masquerade::contest();

        self::assertSame('spring', $contest->id);
        self::assertSame('Spring masquerade', $contest->name);
        self::assertSame(['beginner', 'master', 'group'], array_map(static fn (Division $division): string => $division->id, $contest->divisions));
        self::assertSame('2027-03-01T14:00:00+00:00', $contest->opens->format(\DATE_ATOM));
        self::assertSame('2027-05-01T04:00:00+00:00', $contest->closes->format(\DATE_ATOM));
        self::assertSame(1, $contest->entriesPerPerson);
        self::assertSame(30, $contest->changeoverSeconds);
        self::assertSame('Master', $contest->division('master')->label);
        self::assertSame(180, $contest->division('master')->maxStageSeconds);
        self::assertSame(2, $contest->division('beginner')->capacity);
        self::assertNull($contest->division('group')->capacity);
        self::assertSame(240, $contest->division('group')->maxStageSeconds);
        self::assertSame(120, new Division('d', 'D')->maxStageSeconds);
    }

    public function testAContestTakesOneEntryAPersonAndHalfAMinuteOfChangeoverByDefault(): void
    {
        $contest = new Contest('c', 'C', [new Division('d', 'D')], Masquerade::open(), Masquerade::open()->modify('+1 day'));

        self::assertSame(1, $contest->entriesPerPerson);
        self::assertSame(30, $contest->changeoverSeconds);
    }

    public function testRegistrationsAreOpenFromTheOpeningToJustBeforeTheClosing(): void
    {
        $contest = Masquerade::contest();

        self::assertFalse($contest->isOpenAt($contest->opens->modify('-1 second')));
        self::assertTrue($contest->isOpenAt($contest->opens));
        self::assertTrue($contest->isOpenAt($contest->closes->modify('-1 second')));
        self::assertFalse($contest->isOpenAt($contest->closes));
    }

    public function testAnUnknownDivisionIsNamed(): void
    {
        $this->expectException(UnknownEntry::class);
        $this->expectExceptionMessageIsOrContains('Contest "spring" holds no division "elders".');

        Masquerade::contest()->division('elders');
    }

    public function testTheDivisionsByExperience(): void
    {
        $divisions = Division::byExperience();

        self::assertSame(['beginner', 'intermediate', 'master'], array_map(static fn (Division $division): string => $division->id, $divisions));
        self::assertSame(['Beginner', 'Intermediate', 'Master'], array_map(static fn (Division $division): string => $division->label, $divisions));
        self::assertNull($divisions[0]->capacity);
    }

    public function testTheBoundsOfADivisionAreTakenAtTheirLastAllowedValue(): void
    {
        $division = new Division(str_repeat('d', 64), str_repeat('é', 100), 1, 10);

        self::assertSame(1, $division->capacity);
        self::assertSame(10, $division->maxStageSeconds);
        self::assertSame(1_000, new Division('d', 'D', 1_000, 900)->capacity);
        self::assertSame(900, new Division('d', 'D', 1_000, 900)->maxStageSeconds);
    }

    /**
     * @return iterable<string, array{string, string, ?int, int, string}>
     */
    public static function refusedDivisions(): iterable
    {
        yield 'an empty identifier' => ['', 'D', null, 120, 'A division identifier is 1 to 64 ASCII letters, digits, ".", "_" or "-", from a letter or a digit; "" is not.'];
        yield 'an identifier from a dash' => ['-d', 'D', null, 120, '"-d" is not.'];
        yield 'an identifier of 65 characters' => [str_repeat('d', 65), 'D', null, 120, 'A division identifier'];
        yield 'an identifier with a space' => ['d d', 'D', null, 120, 'A division identifier'];
        yield 'an identifier followed by a new line' => ["d\n", 'D', null, 120, 'A division identifier'];
        yield 'a blank label' => ['d', '  ', null, 120, 'The label of a division is one line of 1 to 100 characters, not blank.'];
        yield 'a label of 101 characters' => ['d', str_repeat('é', 101), null, 120, 'The label of a division'];
        yield 'a label on two lines' => ['d', "A\nB", null, 120, 'The label of a division'];
        yield 'a label ending a line' => ['d', "A\r", null, 120, 'The label of a division'];
        yield 'a label not UTF-8' => ['d', "\xff", null, 120, 'The label of a division'];
        yield 'no capacity' => ['d', 'D', 0, 120, 'Division "d" takes 1 to 1000 entries, or has no limit.'];
        yield 'too large a capacity' => ['d', 'D', 1_001, 120, 'Division "d" takes 1 to 1000 entries'];
        yield 'too short a stage time' => ['d', 'D', null, 9, 'Division "d" gives an entry 10 to 900 seconds on stage.'];
        yield 'too long a stage time' => ['d', 'D', null, 901, 'Division "d" gives an entry 10 to 900 seconds on stage.'];
    }

    #[DataProvider('refusedDivisions')]
    public function testADivisionOutOfItsBoundsIsRefused(string $id, string $label, ?int $capacity, int $seconds, string $message): void
    {
        $this->expectException(InvalidCosplayContest::class);
        $this->expectExceptionMessageIsOrContains($message);

        new Division($id, $label, $capacity, $seconds);
    }

    public function testAnIdentifierNotUtf8IsShownReplaced(): void
    {
        $this->expectExceptionMessageIsOrContains('A division identifier is 1 to 64 ASCII letters, digits, ".", "_" or "-", from a letter or a digit; "(not UTF-8)" is not.');

        new Division("\xff", 'D');
    }

    public function testALongIdentifierIsShownCut(): void
    {
        $this->expectExceptionMessageIsOrContains('"'.str_repeat('d', 79).'…" is not.');

        new Division(str_repeat('d', 100), 'D');
    }

    public function testTheBoundsOfAContestAreTakenAtTheirLastAllowedValue(): void
    {
        $divisions = array_map(static fn (int $i): Division => new Division('d'.$i, 'D'), range(1, 20));
        $contest = new Contest('c', str_repeat('é', 200), $divisions, Masquerade::open(), Masquerade::open()->modify('+1 second'), 10, 600);

        self::assertCount(20, $contest->divisions);
        self::assertSame(10, $contest->entriesPerPerson);
        self::assertSame(600, $contest->changeoverSeconds);
        self::assertSame(0, new Contest('c', 'C', [new Division('d', 'D')], Masquerade::open(), Masquerade::open()->modify('+1 day'), 1, 0)->changeoverSeconds);
    }

    /**
     * @return iterable<string, array{string, string, int, string, int, int, string}>
     */
    public static function refusedContests(): iterable
    {
        yield 'an identifier with a slash' => ['c/d', 'C', 1, '+1 day', 1, 30, 'A contest identifier'];
        yield 'a blank name' => ['c', '', 1, '+1 day', 1, 30, 'The name of a contest is one line of 1 to 200 characters, not blank.'];
        yield 'a name of 201 characters' => ['c', str_repeat('n', 201), 1, '+1 day', 1, 30, 'The name of a contest'];
        yield 'no division' => ['c', 'C', 0, '+1 day', 1, 30, 'Contest "c" has 1 to 20 divisions.'];
        yield 'too many divisions' => ['c', 'C', 21, '+1 day', 1, 30, 'Contest "c" has 1 to 20 divisions.'];
        yield 'a window closing when it opens' => ['c', 'C', 1, '+0 second', 1, 30, 'The registrations of contest "c" close after they open.'];
        yield 'a window closing before it opens' => ['c', 'C', 1, '-1 second', 1, 30, 'The registrations of contest "c" close after they open.'];
        yield 'no entry a person' => ['c', 'C', 1, '+1 day', 0, 30, 'A person is part of 1 to 10 entries of contest "c".'];
        yield 'too many entries a person' => ['c', 'C', 1, '+1 day', 11, 30, 'A person is part of 1 to 10 entries of contest "c".'];
        yield 'a negative changeover' => ['c', 'C', 1, '+1 day', 1, -1, 'The stage of contest "c" changes between two entries in 0 to 600 seconds.'];
        yield 'too long a changeover' => ['c', 'C', 1, '+1 day', 1, 601, 'The stage of contest "c" changes between two entries in 0 to 600 seconds.'];
    }

    #[DataProvider('refusedContests')]
    public function testAContestOutOfItsBoundsIsRefused(string $id, string $name, int $divisions, string $closes, int $perPerson, int $changeover, string $message): void
    {
        $this->expectException(InvalidCosplayContest::class);
        $this->expectExceptionMessageIsOrContains($message);

        new Contest($id, $name, \array_slice(array_map(static fn (int $i): Division => new Division('d'.$i, 'D'), range(1, 21)), 0, $divisions), Masquerade::open(), Masquerade::open()->modify($closes), $perPerson, $changeover);
    }

    public function testADivisionGivenTwiceIsRefused(): void
    {
        $this->expectException(InvalidCosplayContest::class);
        $this->expectExceptionMessageIsOrContains('Contest "c" holds the division "d" twice.');

        new Contest('c', 'C', [new Division('d', 'D'), new Division('e', 'E'), new Division('d', 'D2')], Masquerade::open(), Masquerade::open()->modify('+1 day'));
    }
}
