<?php

declare(strict_types=1);

namespace Tilttek\PlayerKnowledge\Tests\Unit;

use DateTimeImmutable;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tilttek\PlayerKnowledge\Exception\InvalidKnowledge;
use Tilttek\PlayerKnowledge\Internal\Identifier;
use Tilttek\PlayerKnowledge\Internal\Text;
use Tilttek\PlayerKnowledge\Knower;
use Tilttek\PlayerKnowledge\KnowerKind;
use Tilttek\PlayerKnowledge\Means;
use Tilttek\PlayerKnowledge\Origin;
use Tilttek\PlayerKnowledge\Perspective;
use Tilttek\PlayerKnowledge\Revelation;
use Tilttek\PlayerKnowledge\Secret;

#[CoversClass(Knower::class)]
#[CoversClass(KnowerKind::class)]
#[CoversClass(Origin::class)]
#[CoversClass(Secret::class)]
#[CoversClass(Revelation::class)]
#[CoversClass(Means::class)]
#[CoversClass(Perspective::class)]
#[CoversClass(Identifier::class)]
#[CoversClass(Text::class)]
#[CoversClass(InvalidKnowledge::class)]
final class ValuesTest extends TestCase
{
    public function testAKnowerIsACharacterOrAPlayerOrEveryOneOfThem(): void
    {
        $wren = Knower::character('wren');
        self::assertSame(KnowerKind::Character, $wren->kind);
        self::assertSame('wren', $wren->id);
        self::assertSame('character:wren', $wren->key());
        self::assertFalse($wren->isEveryone());

        $ana = Knower::player('ana');
        self::assertSame(KnowerKind::Player, $ana->kind);
        self::assertSame('player:ana', $ana->key());

        self::assertSame('character:*', Knower::allCharacters()->key());
        self::assertTrue(Knower::allCharacters()->isEveryone());
        self::assertSame('player:*', Knower::allPlayers()->key());
        self::assertSame(KnowerKind::Player, Knower::allPlayers()->kind);
        self::assertSame('*', Knower::EVERYONE);
    }

    public function testKnowersAreEqualByKindAndIdentifier(): void
    {
        self::assertTrue(Knower::character('wren')->equals(Knower::character('wren')));
        self::assertFalse(Knower::character('wren')->equals(Knower::player('wren')));
        self::assertFalse(Knower::character('wren')->equals(Knower::character('ash')));
        self::assertTrue(Knower::allPlayers()->equals(Knower::allPlayers()));
        self::assertFalse(Knower::allPlayers()->equals(Knower::allCharacters()));
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function keys(): iterable
    {
        yield 'a character' => ['character:wren'];
        yield 'a player' => ['player:ana'];
        yield 'every character' => ['character:*'];
        yield 'every player' => ['player:*'];
        yield 'an identifier holding a colon' => ['player:ana:2'];
    }

    #[DataProvider('keys')]
    public function testAKeyReadsBackToItsKnower(string $key): void
    {
        self::assertSame($key, Knower::fromKey($key)->key());
    }

    public function testAKeyReadsBackToTheSameKnower(): void
    {
        self::assertTrue(Knower::fromKey('character:wren')->equals(Knower::character('wren')));
        self::assertTrue(Knower::fromKey('player:ana')->equals(Knower::player('ana')));
        self::assertTrue(Knower::fromKey('player:*')->equals(Knower::allPlayers()));
        self::assertTrue(Knower::fromKey('character:*')->equals(Knower::allCharacters()));
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function badKeys(): iterable
    {
        yield 'empty' => ['', 'starts with "character:" or "player:"'];
        yield 'no kind' => ['wren', 'starts with "character:" or "player:"'];
        yield 'another kind' => ['monster:wren', 'starts with "character:" or "player:"'];
        yield 'upper case' => ['Character:wren', 'starts with "character:" or "player:"'];
        yield 'no identifier' => ['character:', 'The identifier of a character'];
        yield 'kind alone' => ['player', 'The identifier of a player'];
        yield 'a character address' => ['character:wren@example.org', 'The identifier of a character'];
        yield 'a player address' => ['player:ana@example.org', 'The identifier of a player'];
        yield 'two stars' => ['player:**', 'The identifier of a player'];
    }

    #[DataProvider('badKeys')]
    public function testItRefusesATextThatIsNotAKey(string $key, string $message): void
    {
        $this->expectException(InvalidKnowledge::class);
        $this->expectExceptionMessageIsOrContains($message);

        Knower::fromKey($key);
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function badIdentifiers(): iterable
    {
        yield 'empty' => [''];
        yield 'everyone' => ['*'];
        yield 'a digit first' => ['7wren'];
        yield 'an address' => ['wren@example.org'];
        yield 'a space' => ['wren ash'];
        yield 'too long' => ['w'.str_repeat('x', Identifier::MAX_LENGTH)];
        yield 'a trailing line break' => ["wren\n"];
    }

    #[DataProvider('badIdentifiers')]
    public function testItRefusesAnIdentifierOutOfItsShape(string $id): void
    {
        $this->expectException(InvalidKnowledge::class);
        $this->expectExceptionMessageIsOrContains('The identifier of a character is 1 to 128 letters, digits, "_", ".", ":" or "-", starting with a letter.');

        Knower::character($id);
    }

    public function testItTakesAnIdentifierAtItsLongest(): void
    {
        $id = 'w'.str_repeat('x', Identifier::MAX_LENGTH - 1);

        self::assertSame($id, Knower::player($id)->id);
        self::assertSame('a', Knower::player('a')->id);
        self::assertSame('a_b.c:d-9', Knower::player('a_b.c:d-9')->id);
    }

    public function testItRefusesAPlayerOutOfItsShape(): void
    {
        $this->expectException(InvalidKnowledge::class);
        $this->expectExceptionMessageIsOrContains('The identifier of a player is');

        Knower::player('*');
    }

    public function testAnOriginNamesWhereTheTextLives(): void
    {
        $origin = new Origin('wiki-block', 'block-12');

        self::assertSame('wiki-block', $origin->kind);
        self::assertSame('block-12', $origin->reference);
        self::assertTrue($origin->equals(new Origin('wiki-block', 'block-12')));
        self::assertFalse($origin->equals(new Origin('handout', 'block-12')));
        self::assertFalse($origin->equals(new Origin('wiki-block', 'block-13')));
        self::assertFalse($origin->equals(null));
    }

    public function testItRefusesAnOriginKindOutOfItsShape(): void
    {
        $this->expectException(InvalidKnowledge::class);
        $this->expectExceptionMessageIsOrContains('The identifier of the kind of an origin is');

        new Origin('wiki block', 'block-12');
    }

    public function testItRefusesAnOriginReferenceOutOfItsShape(): void
    {
        $this->expectException(InvalidKnowledge::class);
        $this->expectExceptionMessageIsOrContains('The identifier of the reference of an origin is');

        new Origin('wiki-block', '');
    }

    public function testASecretHasATitleAndAnOrigin(): void
    {
        $origin = new Origin('handout', 'letter');
        $secret = new Secret('duke-is-a-ghoul', 'campaign-1', 'The duke is a ghoul', $origin);

        self::assertSame('duke-is-a-ghoul', $secret->id);
        self::assertSame('campaign-1', $secret->campaign);
        self::assertSame('The duke is a ghoul', $secret->title);
        self::assertSame($origin, $secret->origin);
        self::assertSame(0, $secret->version);
        self::assertNull(new Secret('s', 'c', 'T')->origin);
    }

    public function testASecretIsCopiedWithTheValuesGiven(): void
    {
        $origin = new Origin('handout', 'letter');
        $secret = new Secret('s', 'c', 'Title', $origin, 3);

        $retitled = $secret->with(title: 'Other');
        self::assertSame('Other', $retitled->title);
        self::assertSame($origin, $retitled->origin);
        self::assertSame(3, $retitled->version);
        self::assertSame('s', $retitled->id);
        self::assertSame('c', $retitled->campaign);

        $moved = $secret->with(origin: new Origin('wiki-block', 'b'));
        self::assertSame('wiki-block', $moved->origin?->kind);
        self::assertSame('Title', $moved->title);

        self::assertNull($secret->with(withoutOrigin: true)->origin);
        self::assertNull($secret->with(origin: $origin, withoutOrigin: true)->origin);
        self::assertSame(4, $secret->with(version: 4)->version);
        self::assertSame($origin, $secret->with()->origin);
    }

    public function testASecretTakesATitleAtItsLongest(): void
    {
        $title = str_repeat('é', Text::MAX_TITLE);

        self::assertSame($title, new Secret('s', 'c', $title)->title);
        self::assertSame('A', new Secret('s', 'c', 'A')->title);
        self::assertSame('Two words', new Secret('s', 'c', 'Two words')->title);
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function badTitles(): iterable
    {
        yield 'empty' => [''];
        yield 'too long' => [str_repeat('é', Text::MAX_TITLE + 1)];
        yield 'a leading space' => [' Title'];
        yield 'a trailing space' => ['Title '];
        yield 'a line break' => ["Two\nlines"];
        yield 'a format character' => ["Hid\u{200B}den"];
        yield 'a trailing line break' => ["Title\n"];
        yield 'not UTF-8' => ["\xFF"];
    }

    #[DataProvider('badTitles')]
    public function testItRefusesATitleOutOfItsShape(string $title): void
    {
        $this->expectException(InvalidKnowledge::class);
        $this->expectExceptionMessageIsOrContains('The title of a secret is 1 to 150 characters, without control characters or surrounding spaces.');

        new Secret('s', 'c', $title);
    }

    public function testItRefusesASecretOutOfItsShape(): void
    {
        $this->expectException(InvalidKnowledge::class);
        $this->expectExceptionMessageIsOrContains('The identifier of a secret is');

        new Secret('', 'c', 'Title');
    }

    public function testItRefusesASecretOfNoCampaign(): void
    {
        $this->expectException(InvalidKnowledge::class);
        $this->expectExceptionMessageIsOrContains('The identifier of a campaign is');

        new Secret('s', '', 'Title');
    }

    public function testItRefusesANegativeVersion(): void
    {
        $this->expectException(InvalidKnowledge::class);
        $this->expectExceptionMessageIsOrContains('The version of a secret is 0 or more.');

        new Secret('s', 'c', 'Title', version: -1);
    }

    public function testARevelationSaysWhenByWhomAndHow(): void
    {
        $at = new DateTimeImmutable('2026-11-29 20:00');
        $revelation = new Revelation('s', 'c', Knower::character('wren'), $at, 'gm', Means::Discovered, 'session-4');

        self::assertSame('s', $revelation->secret);
        self::assertSame('c', $revelation->campaign);
        self::assertSame('character:wren', $revelation->knower->key());
        self::assertSame($at, $revelation->at);
        self::assertSame('gm', $revelation->by);
        self::assertSame(Means::Discovered, $revelation->means);
        self::assertSame('session-4', $revelation->session);
        self::assertNull($revelation->from);

        $told = new Revelation('s', 'c', Knower::allCharacters(), $at, 'gm');
        self::assertSame(Means::Told, $told->means);
        self::assertNull($told->session);

        $shared = new Revelation('s', 'c', Knower::character('ash'), $at, 'ana', Means::Shared, from: 'wren');
        self::assertSame('wren', $shared->from);
    }

    public function testTheMeansAreNamed(): void
    {
        self::assertSame(['told', 'discovered', 'handout', 'shared'], array_map(static fn (Means $means): string => $means->value, Means::cases()));
        self::assertSame(['character', 'player'], array_map(static fn (KnowerKind $kind): string => $kind->value, KnowerKind::cases()));
    }

    /**
     * @return iterable<string, array{string, string, string, ?string, Means, ?string, string}>
     */
    public static function badRevelations(): iterable
    {
        yield 'a secret' => ['', 'c', 'gm', null, Means::Told, null, 'The identifier of a secret is'];
        yield 'a campaign' => ['s', '', 'gm', null, Means::Told, null, 'The identifier of a campaign is'];
        yield 'a member' => ['s', 'c', 'gm@example.org', null, Means::Told, null, 'The identifier of the member who revealed a secret is'];
        yield 'a session' => ['s', 'c', 'gm', '', Means::Told, null, 'The identifier of a session is'];
        yield 'a sharer' => ['s', 'c', 'gm', null, Means::Shared, '', 'The identifier of the character who shared a secret is'];
        yield 'shared by nobody' => ['s', 'c', 'gm', null, Means::Shared, null, 'A secret shared names the character who shared it, and only a secret shared does.'];
        yield 'told by a character' => ['s', 'c', 'gm', null, Means::Told, 'wren', 'A secret shared names the character who shared it, and only a secret shared does.'];
    }

    #[DataProvider('badRevelations')]
    public function testItRefusesARevelationOutOfItsShape(string $secret, string $campaign, string $by, ?string $session, Means $means, ?string $from, string $message): void
    {
        $this->expectException(InvalidKnowledge::class);
        $this->expectExceptionMessageIsOrContains($message);

        new Revelation($secret, $campaign, Knower::character('wren'), new DateTimeImmutable(), $by, $means, $session, $from);
    }

    public function testTheGameMasterCountsEveryKnower(): void
    {
        $perspective = Perspective::gameMaster();

        self::assertTrue($perspective->everything);
        self::assertSame([], $perspective->knowers);
        self::assertTrue($perspective->counts(Knower::player('ana')));
    }

    public function testACharacterCountsItselfAndEveryCharacter(): void
    {
        $perspective = Perspective::inCharacter('wren');

        self::assertFalse($perspective->everything);
        self::assertSame(['character:wren', 'character:*'], $this->keysOf($perspective));
        self::assertTrue($perspective->counts(Knower::character('wren')));
        self::assertTrue($perspective->counts(Knower::allCharacters()));
        self::assertFalse($perspective->counts(Knower::character('ash')));
        self::assertFalse($perspective->counts(Knower::player('ana')));
        self::assertFalse($perspective->counts(Knower::allPlayers()));
    }

    public function testAPlayerAtTheTableCountsTheirCharacterAndThemselves(): void
    {
        $perspective = Perspective::atTable('wren', 'ana');

        self::assertFalse($perspective->everything);
        self::assertSame(['character:wren', 'character:*', 'player:ana', 'player:*'], $this->keysOf($perspective));
        self::assertTrue($perspective->counts(Knower::player('ana')));
        self::assertFalse($perspective->counts(Knower::player('bo')));
    }

    public function testAPlayerWithoutACharacterCountsThemselves(): void
    {
        $perspective = Perspective::player('ana');

        self::assertFalse($perspective->everything);
        self::assertSame(['player:ana', 'player:*'], $this->keysOf($perspective));
        self::assertFalse($perspective->counts(Knower::allCharacters()));
    }

    /**
     * @return list<string>
     */
    private function keysOf(Perspective $perspective): array
    {
        return array_map(static fn (Knower $knower): string => $knower->key(), $perspective->knowers);
    }
}
