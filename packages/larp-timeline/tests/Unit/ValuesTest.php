<?php

declare(strict_types=1);

namespace Tilttek\LarpTimeline\Tests\Unit;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tilttek\LarpTimeline\Audience;
use Tilttek\LarpTimeline\AudienceKind;
use Tilttek\LarpTimeline\Bound;
use Tilttek\LarpTimeline\BoundKind;
use Tilttek\LarpTimeline\Exception\InvalidLarpTimeline;
use Tilttek\LarpTimeline\Link;
use Tilttek\LarpTimeline\Text;
use Tilttek\LarpTimeline\Viewer;
use Tilttek\LarpTimeline\WorldDate;

#[CoversClass(Bound::class)]
#[CoversClass(BoundKind::class)]
#[CoversClass(Link::class)]
#[CoversClass(Audience::class)]
#[CoversClass(AudienceKind::class)]
#[CoversClass(Viewer::class)]
#[CoversClass(Text::class)]
#[CoversClass(InvalidLarpTimeline::class)]
final class ValuesTest extends TestCase
{
    public function testABoundKeepsAnOpenEndApartFromAnUnknownOne(): void
    {
        $known = Bound::fromString('1420-03');
        $unknown = Bound::fromString('');
        $open = Bound::fromString('..');

        self::assertSame(BoundKind::Known, $known->kind);
        self::assertSame('1420-03', $known->date?->toString());
        self::assertTrue($known->isKnown());
        self::assertSame('1420-03', $known->toString());
        self::assertSame(BoundKind::Unknown, $unknown->kind);
        self::assertNull($unknown->date);
        self::assertFalse($unknown->isKnown());
        self::assertSame('', $unknown->toString());
        self::assertSame(BoundKind::Open, $open->kind);
        self::assertNull($open->date);
        self::assertFalse($open->isKnown());
        self::assertSame('..', $open->toString());
        self::assertSame('142X~', Bound::known(WorldDate::fromString('142X~'))->toString());
        self::assertEquals(Bound::unknown(), $unknown);
        self::assertEquals(Bound::open(), $open);
    }

    public function testABoundThatIsNotADateIsRefused(): void
    {
        $this->expectException(InvalidLarpTimeline::class);

        Bound::fromString('...');
    }

    public function testALinkReadsFromItsText(): void
    {
        $link = Link::fromString('plot:the-passes');

        self::assertSame('plot', $link->kind);
        self::assertSame('the-passes', $link->id);
        self::assertSame('plot:the-passes', $link->toString());
        self::assertSame('character:42', new Link('character', '42')->toString());
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function refusedLinks(): iterable
    {
        yield 'no colon' => ['plot', 'A link is written "kind:id"; "plot" is not.'];
        yield 'two colons' => ['plot:a:b', 'A link is written "kind:id"; "plot:a:b" is not.'];
        yield 'an empty kind' => [':a', 'The kind of a link is 1 to 64 ASCII letters, digits, ".", "_" or "-", from a letter or a digit; "" is not.'];
        yield 'an empty identifier' => ['plot:', 'The identifier of a link is 1 to 64 ASCII letters, digits, ".", "_" or "-", from a letter or a digit; "" is not.'];
        yield 'a space' => ['plot:a b', 'The identifier of a link is 1 to 64 ASCII letters, digits, ".", "_" or "-", from a letter or a digit; "a b" is not.'];
    }

    #[DataProvider('refusedLinks')]
    public function testALinkOutOfItsShapeIsRefused(string $text, string $message): void
    {
        $this->expectException(InvalidLarpTimeline::class);
        $this->expectExceptionMessageIsOrContains($message);

        Link::fromString($text);
    }

    public function testAnIdentifierHoldsUpTo64Characters(): void
    {
        self::assertSame(str_repeat('a', 64), new Link('plot', str_repeat('a', 64))->id);

        $this->expectException(InvalidLarpTimeline::class);

        new Link('plot', str_repeat('a', 65));
    }

    public function testAnIdentifierStartsWithALetterOrADigit(): void
    {
        self::assertSame('A.b_c-9', new Link('plot', 'A.b_c-9')->id);

        foreach (['-a', "a\n"] as $id) {
            try {
                new Link('plot', $id);
                self::fail('An identifier out of its shape was accepted.');
            } catch (InvalidLarpTimeline) {
                self::addToAssertionCount(1);
            }
        }
    }

    public function testAnAudienceAdmitsItsViewers(): void
    {
        $north = Viewer::player('faction:north', 'character:42');
        $stranger = Viewer::player();
        $team = Viewer::team();

        self::assertTrue(Audience::everyone()->admits($stranger));
        self::assertTrue(Audience::everyone()->admits($team));
        self::assertFalse(Audience::team()->admits($north));
        self::assertTrue(Audience::team()->admits($team));
        self::assertTrue(Audience::keys('faction:south', 'faction:north')->admits($north));
        self::assertFalse(Audience::keys('faction:south')->admits($north));
        self::assertTrue(Audience::keys('faction:south')->admits($team));
        self::assertTrue(Audience::keys('42')->admits(Viewer::player('42')));
        self::assertSame(AudienceKind::Keys, Audience::keys('a')->kind);
        self::assertSame(['b', 'a'], Audience::keys('b', 'a')->keys);
        self::assertSame(['a'], Audience::keys(...['named' => 'a'])->keys);
        self::assertSame([], Audience::team()->keys);
        self::assertSame(AudienceKind::Team, Audience::team()->kind);
        self::assertSame(AudienceKind::Everyone, Audience::everyone()->kind);
    }

    public function testAnAudienceNamesOneToFiftyKeys(): void
    {
        $keys = array_map(static fn (int $i): string => 'k'.$i, range(1, 50));

        self::assertCount(50, Audience::keys(...$keys)->keys);

        $this->expectExceptionMessageIsOrContains('An audience names 1 to 50 keys; it names 51.');

        Audience::keys(...[...$keys, 'k51']);
    }

    public function testAnAudienceNamesAtLeastOneKey(): void
    {
        $this->expectExceptionMessageIsOrContains('An audience names 1 to 50 keys; it names 0.');

        Audience::keys();
    }

    public function testAnAudienceNamesEachKeyOnce(): void
    {
        $this->expectExceptionMessageIsOrContains('An audience names each key once; "a" is named twice.');

        Audience::keys('a', 'b', 'a');
    }

    public function testAnAudienceKeyIsChecked(): void
    {
        $this->expectExceptionMessageIsOrContains('An audience key is 1 to 64 ASCII letters, digits, ".", "_", "-" or ":", from a letter or a digit; ":north" is not.');

        Audience::keys(':north');
    }

    public function testAViewerHoldsItsKeysOnce(): void
    {
        self::assertSame(['a', '7'], Viewer::player('a', '7', 'a')->keys());
        self::assertFalse(Viewer::player('a')->team);
        self::assertTrue(Viewer::team()->team);
        self::assertSame([], Viewer::team()->keys());
        self::assertTrue(Viewer::player('a', 'b')->holdsAny(['c', 'b']));
        self::assertFalse(Viewer::player('a', 'b')->holdsAny(['c']));
        self::assertFalse(Viewer::player('a')->holdsAny([]));
    }

    public function testAViewerHoldsUpTo200Keys(): void
    {
        $keys = array_map(static fn (int $i): string => 'k'.$i, range(1, 200));

        self::assertCount(200, Viewer::player(...$keys)->keys());

        $this->expectExceptionMessageIsOrContains('A player holds at most 200 keys; this one holds 201.');

        Viewer::player(...[...$keys, 'k201']);
    }

    public function testAViewerKeyIsChecked(): void
    {
        $this->expectException(InvalidLarpTimeline::class);

        Viewer::player('a b');
    }

    public function testAValueShownInAMessageIsCutAndKeptReadable(): void
    {
        self::assertSame(str_repeat('a', 79).'…', Text::shown(str_repeat('a', 100)));
        self::assertSame(str_repeat('a', 80), Text::shown(str_repeat('a', 80)));
        self::assertSame('(not UTF-8)', Text::shown("\xff"));
    }

    public function testATitleHoldsOneTo200Characters(): void
    {
        self::assertSame(str_repeat('é', 200), Text::title(str_repeat('é', 200)));
        self::assertSame('a', Text::title('a'));

        foreach (['', '   ', str_repeat('é', 201), "\xff"] as $title) {
            try {
                Text::title($title);
                self::fail('A title out of its bounds was accepted.');
            } catch (InvalidLarpTimeline $exception) {
                self::assertSame('A title is a text of 1 to 200 characters, not blank.', $exception->getMessage());
            }
        }
    }

    public function testAKeyHoldsUpTo64Characters(): void
    {
        self::assertSame(str_repeat('a', 64), Text::key(str_repeat('a', 64)));
        self::assertSame('a:B.c_d-9', Text::key('a:B.c_d-9'));

        foreach ([str_repeat('a', 65), "a\n"] as $key) {
            try {
                Text::key($key);
                self::fail('A key out of its shape was accepted.');
            } catch (InvalidLarpTimeline) {
                self::addToAssertionCount(1);
            }
        }
    }
}
