<?php

declare(strict_types=1);

namespace Tilttek\MurderMystery\Tests\Unit;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tilttek\MurderMystery\Accusation;
use Tilttek\MurderMystery\Character;
use Tilttek\MurderMystery\Exception\InvalidMystery;
use Tilttek\MurderMystery\Exception\NotAllowed;
use Tilttek\MurderMystery\Exception\PartyNotFound;
use Tilttek\MurderMystery\HostGuide;
use Tilttek\MurderMystery\MurderMystery;
use Tilttek\MurderMystery\Mystery;
use Tilttek\MurderMystery\Party;
use Tilttek\MurderMystery\Store\InMemoryMysteryStore;
use Tilttek\MurderMystery\Tests\Unit\Fixture\Manor;

#[CoversClass(HostGuide::class)]
#[CoversClass(Mystery::class)]
#[CoversClass(MurderMystery::class)]
final class HostGuideTest extends TestCase
{
    public function testItGivesTheOpeningAndEachRound(): void
    {
        $guide = new HostGuide("Good evening.\nDinner is served.", ["Serve the starters.\nMove on.", '', 'The lights go out.']);

        self::assertSame("Good evening.\nDinner is served.", $guide->opening);
        self::assertSame(["Serve the starters.\nMove on.", '', 'The lights go out.', '', ''], array_map($guide->round(...), [1, 2, 3, 4, 0]));
        self::assertSame(['', []], [new HostGuide()->opening, new HostGuide()->rounds]);
    }

    public function testItsTextsHaveBounds(): void
    {
        $guide = new HostGuide(str_repeat('a', 5_000), [...array_fill(0, 9, ''), str_repeat('b', 5_000)]);

        self::assertSame(5_000, \strlen($guide->round(10)));
    }

    /**
     * @param list<string> $rounds
     */
    #[DataProvider('outOfShape')]
    public function testItRefusesATextOutOfItsShape(string $opening, array $rounds, string $message): void
    {
        $this->expectException(InvalidMystery::class);
        $this->expectExceptionMessageIsOrContains($message);

        new HostGuide($opening, $rounds);
    }

    /**
     * @return iterable<string, array{string, list<string>, string}>
     */
    public static function outOfShape(): iterable
    {
        yield 'opening too long' => [str_repeat('a', 5_001), [], 'The opening of a host guide is UTF-8 text without control characters, 5000 bytes at most, not blank.'];
        yield 'opening blank' => [' ', [], 'The opening of a host guide is'];
        yield 'round too long' => ['', ['', str_repeat('a', 5_001)], 'A round of a host guide is UTF-8 text without control characters, 5000 bytes at most, not blank.'];
        yield 'round with a control character' => ['', ["a\0"], 'A round of a host guide is'];
        yield 'too many rounds' => ['', array_fill(0, 11, ''), 'The rounds of a host guide is between 0 and 10.'];
    }

    public function testAMysteryHasNoMoreGuidesThanRounds(): void
    {
        $characters = [new Character('butler', 'Butler', 'Serves.', ['b1']), new Character('cook', 'Cook', 'Cooks.', ['c1'])];
        $solution = new Accusation('cook');

        self::assertEquals(new HostGuide(), new Mystery('short', 'Short', 1, $characters, $solution)->guide);
        self::assertSame('One.', new Mystery('short', 'Short', 1, $characters, $solution, guide: new HostGuide('', ['One.']))->guide->round(1));

        $this->expectException(InvalidMystery::class);
        $this->expectExceptionMessageIsOrContains('The rounds of the host guide is between 0 and 1.');
        new Mystery('short', 'Short', 1, $characters, $solution, guide: new HostGuide('', ['One.', 'Two.']));
    }

    public function testOnlyTheHostReadsItAndItHoldsNoPartOfTheSecrets(): void
    {
        $mysteries = new MurderMystery(new InMemoryMysteryStore());
        $mysteries->addMystery(Manor::mystery());
        $mysteries->plan(new Party('evening', 'manor', 'host', ['ana' => 'cook']));

        self::assertSame(
            ['opening' => "Good evening.\nDinner is served.", 'rounds' => ['Serve the starters; move on once everyone has spoken.', '', 'The lights go out.']],
            get_object_vars($mysteries->guide('evening', 'host')),
        );

        try {
            $mysteries->guide('evening', 'eve');
            self::fail('A stranger read the guide.');
        } catch (PartyNotFound $partyNotFound) {
            self::assertSame('No party "evening".', $partyNotFound->getMessage());
        }

        $this->expectException(NotAllowed::class);
        $mysteries->guide('evening', 'ana');
    }
}
