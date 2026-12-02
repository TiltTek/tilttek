<?php

declare(strict_types=1);

namespace Tilttek\Journal\Tests\Unit;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Tilttek\Journal\Exception\InvalidJournal;
use Tilttek\Journal\Internal\Identifier;
use Tilttek\Journal\WriterRotation;

#[CoversClass(WriterRotation::class)]
#[CoversClass(Identifier::class)]
#[CoversClass(InvalidJournal::class)]
final class WriterRotationTest extends TestCase
{
    public function testATableThatNeverWroteTakesTurnsInTheRosterOrder(): void
    {
        self::assertSame('ana', WriterRotation::next(['ana', 'ben', 'cy'], []));
        self::assertSame('ben', WriterRotation::next(['ana', 'ben', 'cy'], ['ana']));
        self::assertSame('cy', WriterRotation::next(['ana', 'ben', 'cy'], ['ana', 'ben']));
    }

    public function testTheMemberWhoseLastSummaryIsOldestWritesNext(): void
    {
        self::assertSame('ana', WriterRotation::next(['ana', 'ben', 'cy'], ['ana', 'ben', 'cy']));
        self::assertSame('ben', WriterRotation::next(['ana', 'ben', 'cy'], ['ana', 'ben', 'cy', 'ana']));
        self::assertSame('cy', WriterRotation::next(['ana', 'ben', 'cy'], ['cy', 'ana', 'ben', 'ben', 'ana']));
    }

    public function testAMemberWhoNeverWroteComesFirstEvenLateInTheRoster(): void
    {
        self::assertSame('dee', WriterRotation::next(['ana', 'ben', 'dee'], ['ben', 'ana', 'ben']));
    }

    public function testWritersOutOfTheRosterArePassed(): void
    {
        self::assertSame('ben', WriterRotation::next(['ana', 'ben'], ['ana', 'gone', 'gone']));
    }

    public function testAOneMemberRosterAlwaysGivesThatMember(): void
    {
        self::assertSame('ana', WriterRotation::next(['ana'], ['ana', 'ana']));
    }

    public function testAnEmptyRosterIsRefused(): void
    {
        $this->expectException(InvalidJournal::class);
        $this->expectExceptionMessageIsOrContains('A roster holds 1 to 1000 people.');
        WriterRotation::next([], []);
    }

    public function testARosterOfAThousandIsTaken(): void
    {
        $roster = array_map(static fn (int $at): string => 'p'.$at, range(1, WriterRotation::MAX_ROSTER));

        self::assertSame('p1', WriterRotation::next($roster, []));
    }

    public function testARosterTooLongIsRefused(): void
    {
        $this->expectException(InvalidJournal::class);
        WriterRotation::next(array_map(static fn (int $at): string => 'p'.$at, range(1, WriterRotation::MAX_ROSTER + 1)), []);
    }

    public function testAPersonTwiceIsRefused(): void
    {
        $this->expectException(InvalidJournal::class);
        $this->expectExceptionMessageIsOrContains('The roster holds ana twice.');
        WriterRotation::next(['ana', 'ben', 'ana'], []);
    }

    public function testAMemberThatIsNotAnIdentifierIsRefused(): void
    {
        $this->expectException(InvalidJournal::class);
        $this->expectExceptionMessageIsOrContains('The identifier of a member of the roster is 1 to 128 letters');
        WriterRotation::next(['ana@example.org'], []);
    }
}
