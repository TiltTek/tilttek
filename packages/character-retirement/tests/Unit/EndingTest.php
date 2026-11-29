<?php

declare(strict_types=1);

namespace Tilttek\CharacterRetirement\Tests\Unit;

use Closure;
use DateTimeImmutable;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tilttek\CharacterRetirement\Ending;
use Tilttek\CharacterRetirement\Exception\InvalidEnding;
use Tilttek\CharacterRetirement\Fate;
use Tilttek\CharacterRetirement\Internal\Identifier;
use Tilttek\CharacterRetirement\Internal\Text;
use Tilttek\CharacterRetirement\Tests\Unit\Fixture\Endings;
use Tilttek\CharacterRetirement\Viewer;
use Tilttek\CharacterRetirement\Visibility;

#[CoversClass(Ending::class)]
#[CoversClass(Viewer::class)]
#[CoversClass(InvalidEnding::class)]
#[CoversClass(Identifier::class)]
#[CoversClass(Text::class)]
final class EndingTest extends TestCase
{
    public function testItHoldsAnOpenPrivateEndingByDefault(): void
    {
        $ending = new Ending('ending-1', 'sheet-1', 'member-1', 'campaign-7', Fate::Retired, new DateTimeImmutable('2026-11-29 20:00'), Endings::frozen());

        self::assertTrue($ending->isOpen());
        self::assertSame(Visibility::Private, $ending->visibility);
        self::assertNull($ending->cause);
        self::assertNull($ending->epitaph);
        self::assertNull($ending->session);
        self::assertNull($ending->returnedAt);
        self::assertSame(0, $ending->version);
        self::assertSame(Fate::Retired, $ending->fate);
    }

    public function testItHoldsEveryValueAtItsLastAllowedShape(): void
    {
        $at = new DateTimeImmutable('2026-11-29 20:00');
        $ending = new Ending(
            'e'.str_repeat('x', 127),
            'sheet-1',
            'member-1',
            'campaign-7',
            Fate::Lost,
            $at,
            Endings::frozen(),
            str_repeat('é', 500),
            str_repeat("Here\n", 199).'Lies.',
            'session.12:a-b_c',
            Visibility::Public,
            $at,
            3,
        );

        self::assertFalse($ending->isOpen());
        self::assertSame(3, $ending->version);
        self::assertSame(str_repeat("Here\n", 199).'Lies.', $ending->epitaph);
        self::assertSame('session.12:a-b_c', $ending->session);
        self::assertSame('A', new Ending('e', 's', 'o', 'c', Fate::Died, $at, Endings::frozen(), 'A', 'B')->cause);
    }

    /**
     * @param Closure(): Ending $make
     */
    #[DataProvider('invalid')]
    public function testItRefusesAValueOutOfItsShape(Closure $make, string $message): void
    {
        $this->expectException(InvalidEnding::class);
        $this->expectExceptionMessageIsOrContains($message);

        $make();
    }

    /**
     * @return iterable<string, array{Closure(): Ending, string}>
     */
    public static function invalid(): iterable
    {
        yield 'an ending' => [static fn (): Ending => self::make(id: '1'), 'The identifier of an ending is 1 to 128 letters, digits, "_", ".", ":" or "-", starting with a letter.'];
        yield 'a long ending' => [static fn (): Ending => self::make(id: 'e'.str_repeat('x', 128)), 'The identifier of an ending is 1 to 128'];
        yield 'an address' => [static fn (): Ending => self::make(id: 'a@b'), 'The identifier of an ending is 1 to 128'];
        yield 'an identifier with a line break after it' => [static fn (): Ending => self::make(id: "ending\n"), 'The identifier of an ending is 1 to 128'];
        yield 'a sheet' => [static fn (): Ending => self::make(sheet: ''), 'The identifier of a sheet is 1 to 128'];
        yield 'an owner' => [static fn (): Ending => self::make(owner: 'x y'), 'The identifier of an owner is 1 to 128'];
        yield 'a campaign' => [static fn (): Ending => self::make(campaign: '-c'), 'The identifier of a campaign is 1 to 128'];
        yield 'a session' => [static fn (): Ending => self::make(session: '_s'), 'The identifier of a session is 1 to 128'];
        yield 'an empty cause' => [static fn (): Ending => self::make(cause: ''), 'The cause of an ending is 1 to 500 characters, without control characters other than line breaks, nor surrounding spaces.'];
        yield 'a long cause' => [static fn (): Ending => self::make(cause: str_repeat('a', 501)), 'The cause of an ending is 1 to 500'];
        yield 'a cause with a space around' => [static fn (): Ending => self::make(cause: ' Fell'), 'The cause of an ending is 1 to 500'];
        yield 'a cause with a tab' => [static fn (): Ending => self::make(cause: "Fell\tdown"), 'The cause of an ending is 1 to 500'];
        yield 'an empty epitaph' => [static fn (): Ending => self::make(epitaph: ''), 'An epitaph is 1 to 1000 characters'];
        yield 'a long epitaph' => [static fn (): Ending => self::make(epitaph: str_repeat('a', 1_001)), 'An epitaph is 1 to 1000'];
        yield 'an epitaph ending with a line break' => [static fn (): Ending => self::make(epitaph: "Here lies\n"), 'An epitaph is 1 to 1000'];
        yield 'a return before the end' => [static fn (): Ending => self::make(returnedAt: new DateTimeImmutable('2026-11-29 19:59:59')), 'The character of the ending ending-1 cannot come back before it ended.'];
        yield 'a negative version' => [static fn (): Ending => self::make(version: -1), 'The version of an ending is 0 or more.'];
    }

    public function testItChangesOneValueAndKeepsTheOthers(): void
    {
        $ending = Endings::ending();
        $caused = $ending->withCause('Fell at the bridge');
        $written = $caused->withEpitaph('Here lies Wren');
        $shared = $written->withVisibility(Visibility::Campaign);
        $returned = $shared->withReturn(new DateTimeImmutable('2026-12-06 20:00'));
        $kept = $returned->withVersion(4);

        self::assertSame('Fell at the bridge', $kept->cause);
        self::assertSame('Here lies Wren', $kept->epitaph);
        self::assertSame(Visibility::Campaign, $kept->visibility);
        self::assertEquals(new DateTimeImmutable('2026-12-06 20:00'), $kept->returnedAt);
        self::assertSame(4, $kept->version);
        self::assertSame($ending->frozen, $kept->frozen);
        self::assertSame($ending->at, $kept->at);
        self::assertSame(['ending-1', 'sheet-1', 'member-1', 'campaign-7', Fate::Died, null], [$kept->id, $kept->sheet, $kept->owner, $kept->campaign, $kept->fate, $kept->session]);
        self::assertNull($kept->withCause(null)->cause);
        self::assertSame('Here lies Wren', $kept->withCause(null)->epitaph);
        self::assertNull($kept->withEpitaph(null)->epitaph);
        self::assertSame('Fell at the bridge', $kept->withEpitaph(null)->cause);
        self::assertSame(Visibility::Private, $ending->visibility);
        self::assertSame(0, $ending->version);
    }

    public function testTheLastReturnReplacesTheEarlierOne(): void
    {
        $first = Endings::ending()->withReturn(new DateTimeImmutable('2026-12-06 20:00'));
        $second = $first->withReturn(new DateTimeImmutable('2026-12-13 20:00'));

        self::assertEquals(new DateTimeImmutable('2026-12-13 20:00'), $second->returnedAt);
        self::assertEquals(new DateTimeImmutable('2026-12-06 20:00'), $first->returnedAt);
    }

    public function testAViewerReadsWhatItsVisibilityAllows(): void
    {
        $private = Endings::ending(owner: 'member-1');
        $campaign = Endings::ending(visibility: Visibility::Campaign);
        $public = Endings::ending(visibility: Visibility::Public);

        $master = Viewer::gameMaster();
        self::assertTrue($master->sees($private));
        self::assertTrue($master->sees($campaign));
        self::assertTrue($master->sees($public));
        self::assertTrue($master->gameMaster);
        self::assertNull($master->member);

        $owner = Viewer::member('member-1');
        self::assertTrue($owner->sees($private));
        self::assertTrue($owner->sees($campaign));
        self::assertTrue($owner->sees($public));
        self::assertFalse($owner->gameMaster);
        self::assertSame('member-1', $owner->member);

        $other = Viewer::member('member-2');
        self::assertFalse($other->sees($private));
        self::assertTrue($other->sees($campaign));
        self::assertTrue($other->sees($public));

        $outsider = Viewer::outsider();
        self::assertFalse($outsider->sees($private));
        self::assertFalse($outsider->sees($campaign));
        self::assertTrue($outsider->sees($public));
        self::assertFalse($outsider->gameMaster);
        self::assertNull($outsider->member);
    }

    public function testAViewerIsAMemberByIdentifier(): void
    {
        $this->expectException(InvalidEnding::class);
        $this->expectExceptionMessageIsOrContains('The identifier of a member is 1 to 128');

        Viewer::member('ana@example.com');
    }

    private static function make(
        string $id = 'ending-1',
        string $sheet = 'sheet-1',
        string $owner = 'member-1',
        string $campaign = 'campaign-7',
        ?string $cause = null,
        ?string $epitaph = null,
        ?string $session = null,
        ?DateTimeImmutable $returnedAt = null,
        int $version = 0,
    ): Ending {
        return new Ending($id, $sheet, $owner, $campaign, Fate::Died, new DateTimeImmutable('2026-11-29 20:00'), Endings::frozen(), $cause, $epitaph, $session, Visibility::Private, $returnedAt, $version);
    }
}
