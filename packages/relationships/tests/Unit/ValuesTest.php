<?php

declare(strict_types=1);

namespace Tilttek\Relationships\Tests\Unit;

use DateTimeImmutable;
use DateTimeZone;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tilttek\Relationships\Attitude;
use Tilttek\Relationships\Change;
use Tilttek\Relationships\Direction;
use Tilttek\Relationships\Exception\InvalidRelationship;
use Tilttek\Relationships\Exception\PartyNotFound;
use Tilttek\Relationships\Exception\RelationshipConflict;
use Tilttek\Relationships\Exception\RelationshipNotFound;
use Tilttek\Relationships\Exception\RelationshipsExceptionInterface;
use Tilttek\Relationships\Internal\Guard;
use Tilttek\Relationships\Party;
use Tilttek\Relationships\PartyKind;
use Tilttek\Relationships\Relationship;

#[CoversClass(Party::class)]
#[CoversClass(Attitude::class)]
#[CoversClass(Change::class)]
#[CoversClass(Guard::class)]
#[CoversClass(InvalidRelationship::class)]
#[CoversClass(PartyNotFound::class)]
#[CoversClass(RelationshipConflict::class)]
#[CoversClass(RelationshipNotFound::class)]
final class ValuesTest extends TestCase
{
    public function testAPartyKeepsItsValuesAndItsSecretsOnce(): void
    {
        $party = Party::npc('duke', 'campaign-7', 'The Duke of Ash', ['duke-ghoul', 'duke-ghoul', 'duke-heir']);

        self::assertSame('duke', $party->id);
        self::assertSame('campaign-7', $party->campaign);
        self::assertSame(PartyKind::NonPlayerCharacter, $party->kind);
        self::assertSame('The Duke of Ash', $party->name);
        self::assertSame(['duke-ghoul', 'duke-heir'], $party->secrets);

        $wren = Party::character('wren', 'campaign-7', 'Wren');

        self::assertSame(PartyKind::Character, $wren->kind);
        self::assertSame([], $wren->secrets);
        self::assertSame('npc', PartyKind::NonPlayerCharacter->value);
        self::assertSame('character', PartyKind::Character->value);
    }

    public function testAPartyTakesSixteenSecretsAtMost(): void
    {
        $secrets = array_map(static fn (int $n): string => 's'.$n, range(1, 16));

        self::assertCount(16, Party::npc('spy', 'c', 'Spy', $secrets)->secrets);

        $this->expectException(InvalidRelationship::class);
        $this->expectExceptionMessageIsOrContains('A party names 16 secrets at most.');
        Party::npc('spy', 'c', 'Spy', [...$secrets, 's17']);
    }

    public function testASecretIsAnIdentifier(): void
    {
        $this->expectException(InvalidRelationship::class);
        $this->expectExceptionMessageIsOrContains('The identifier of a secret is 1 to 128 letters, digits, "_", ".", ":" or "-", starting with a letter.');
        Party::npc('spy', 'c', 'Spy', ['ok', '7-not-ok']);
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function badIdentifiers(): iterable
    {
        yield 'empty' => ['', 'a party'];
        yield 'a digit first' => ['7wren', 'a party'];
        yield 'an at sign' => ['wren@example.org', 'a party'];
        yield 'everyone' => ['*', 'a party'];
        yield 'a new line after' => ["wren\n", 'a party'];
        yield 'a new line before' => ["\nwren", 'a party'];
        yield 'too long' => ['w'.str_repeat('x', 128), 'a party'];
    }

    #[DataProvider('badIdentifiers')]
    public function testAPartyRefusesAnIdentifierOutOfItsShape(string $id, string $what): void
    {
        $this->expectException(InvalidRelationship::class);
        $this->expectExceptionMessageIsOrContains(\sprintf('The identifier of %s is 1 to 128 letters', $what));
        Party::character($id, 'campaign-7', 'Wren');
    }

    public function testIdentifiersMayUseEveryAllowedSign(): void
    {
        $longest = 'w'.str_repeat('x', 127);

        self::assertSame($longest, Party::character($longest, 'C_a.m:p-1', 'Wren')->id);
        self::assertSame('C_a.m:p-1', Party::character('wren', 'C_a.m:p-1', 'Wren')->campaign);
    }

    public function testAPartyRefusesACampaignOutOfItsShape(): void
    {
        $this->expectException(InvalidRelationship::class);
        $this->expectExceptionMessageIsOrContains('The identifier of a campaign is');
        Party::character('wren', 'campaign 7', 'Wren');
    }

    public function testANameIsNotBlankNorTooLong(): void
    {
        self::assertSame(str_repeat('é', 127).'x', Party::character('wren', 'c', str_repeat('é', 127).'x')->name);
        self::assertSame(' Wren ', Party::character('wren', 'c', ' Wren ')->name);

        foreach (['', '   ', str_repeat('x', 256), "Wren\tAsh", "\xFF", "Wren\x7F"] as $name) {
            try {
                Party::character('wren', 'c', $name);
                self::fail(\sprintf('The name "%s" is refused.', $name));
            } catch (InvalidRelationship $refused) {
                self::assertSame('The name of a party is UTF-8 text without control characters, 255 bytes at most, not blank.', $refused->getMessage());
            }
        }
    }

    public function testAnAttitudeHasASlugAndAStandingFromMinusThreeToThree(): void
    {
        $friend = new Attitude('friend', 3);
        $rival = new Attitude('sworn-rival', -3);
        $neutral = new Attitude('owes-a-debt', 0);

        self::assertSame('friend', $friend->label);
        self::assertSame(3, $friend->standing);
        self::assertTrue($friend->isFriendly());
        self::assertFalse($friend->isHostile());
        self::assertTrue($rival->isHostile());
        self::assertFalse($rival->isFriendly());
        self::assertFalse($neutral->isFriendly());
        self::assertFalse($neutral->isHostile());
        self::assertTrue(new Attitude('ally', 1)->isFriendly());
        self::assertTrue(new Attitude('wary', -1)->isHostile());
        self::assertTrue($friend->equals(new Attitude('friend', 3)));
        self::assertFalse($friend->equals(new Attitude('friend', 2)));
        self::assertFalse($friend->equals(new Attitude('ally', 3)));
        self::assertSame(str_repeat('a', 64), new Attitude(str_repeat('a', 64), 0)->label);
    }

    /**
     * @return iterable<string, array{string, int, string}>
     */
    public static function badAttitudes(): iterable
    {
        yield 'standing too low' => ['rival', -4, 'The standing of an attitude is -3 to 3, not -4.'];
        yield 'standing too high' => ['friend', 4, 'The standing of an attitude is -3 to 3, not 4.'];
        yield 'uppercase label' => ['Friend', 0, 'The label of an attitude is lowercase letters and digits joined by single hyphens, 1 to 64 bytes.'];
        yield 'label too long' => [str_repeat('a', 65), 0, 'The label of an attitude is lowercase letters and digits joined by single hyphens, 1 to 64 bytes.'];
        yield 'double hyphen' => ['old--friend', 0, 'The label of an attitude is lowercase'];
        yield 'new line after' => ["friend\n", 0, 'The label of an attitude is lowercase'];
        yield 'new line before' => ["\nfriend", 0, 'The label of an attitude is lowercase'];
    }

    #[DataProvider('badAttitudes')]
    public function testAnAttitudeRefusesValuesOutOfTheirBounds(string $label, int $standing, string $message): void
    {
        $this->expectException(InvalidRelationship::class);
        $this->expectExceptionMessageIsOrContains($message);
        new Attitude($label, $standing);
    }

    public function testAChangeKeepsWhoWhenWhyAndInWhichSession(): void
    {
        $at = new DateTimeImmutable('2026-12-10 20:00:00 UTC');
        $attitude = new Attitude('rival', -2);
        $change = new Change($attitude, $at, 'member-gm', 'session-4', 'Wren stole the map.');

        self::assertSame($attitude, $change->attitude);
        self::assertSame($at, $change->at);
        self::assertSame('member-gm', $change->by);
        self::assertSame('session-4', $change->session);
        self::assertSame('Wren stole the map.', $change->note);

        $quiet = new Change($attitude, $at, 'member-gm');

        self::assertNull($quiet->session);
        self::assertSame('', $quiet->note);
        self::assertSame(str_repeat('x', 2_000), new Change($attitude, $at, 'member-gm', note: str_repeat('x', 2_000))->note);
    }

    public function testAChangeRefusesAValueOutOfItsShape(): void
    {
        $attitude = new Attitude('rival', -2);
        $at = new DateTimeImmutable('2026-12-10 20:00:00 UTC');

        foreach ([
            'The identifier of a member is' => static fn (): Change => new Change($attitude, $at, 'gm@example.org'),
            'The identifier of a session is' => static fn (): Change => new Change($attitude, $at, 'member-gm', 'session 4'),
            'The note of a change is UTF-8 text without control characters, 2000 bytes at most.' => static fn (): Change => new Change($attitude, $at, 'member-gm', note: str_repeat('x', 2_001)),
        ] as $message => $make) {
            try {
                $make();
                self::fail($message);
            } catch (InvalidRelationship $refused) {
                self::assertStringStartsWith($message, $refused->getMessage());
            }
        }
    }

    public function testAPartyIsCopiedWithTheValuesGiven(): void
    {
        $party = new Party('duke', 'campaign-7', PartyKind::NonPlayerCharacter, 'The Duke', ['duke-ghoul'], 4);

        self::assertEquals($party, $party->with());
        self::assertEquals(new Party('duke', 'campaign-7', PartyKind::NonPlayerCharacter, 'Ghoul', ['s'], 5), $party->with('Ghoul', ['s'], 5));
        self::assertSame([], $party->with(secrets: [])->secrets);
        self::assertSame(0, Party::npc('duke', 'campaign-7', 'The Duke')->version);

        $this->expectException(InvalidRelationship::class);
        $this->expectExceptionMessageIsOrContains('The version of a party is 0 or more.');
        $party->with(version: -1);
    }

    #[DataProvider('invisibleNames')]
    public function testANameOfInvisibleCharactersIsRefused(string $name): void
    {
        $this->expectException(InvalidRelationship::class);
        $this->expectExceptionMessageIsOrContains('not blank');
        Party::npc('duke', 'c', $name);
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function invisibleNames(): iterable
    {
        yield 'no-break space' => ["\u{A0}"];
        yield 'ideographic space' => ["\u{3000}"];
        yield 'zero width space' => ["\u{200B}"];
        yield 'byte order mark' => ["\u{FEFF}"];
        yield 'Hangul filler' => ["\u{3164}"];
        yield 'halfwidth Hangul filler' => ["\u{FFA0}"];
        yield 'Hangul leading filler' => ["\u{115F}"];
        yield 'Hangul vowel filler' => ["\u{1160}"];
        yield 'braille blank' => ["\u{2800}"];
        yield 'combining accent alone' => ["\u{301}"];
        yield 'several' => [" \u{200B}\u{A0}\u{301}"];
    }

    public function testANameInAnyScriptIsKeptAsGiven(): void
    {
        foreach (["\u{1F469}\u{200D}\u{1F680}", "e\u{301}", "\u{C720}\u{B9AC}", '?'] as $name) {
            self::assertSame($name, Party::npc('duke', 'c', $name)->name);
        }
    }

    #[DataProvider('datesOutOfTheYears')]
    public function testAChangeIsDatedInTheYears0To9999InUtc(string $at): void
    {
        $this->expectException(InvalidRelationship::class);
        $this->expectExceptionMessageIsOrContains('The date of a change is in the years 0 to 9999, in UTC.');
        new Change(new Attitude('friend', 1), new DateTimeImmutable($at), 'member-gm');
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function datesOutOfTheYears(): iterable
    {
        yield 'year -1' => ['-0001-12-31 23:59:59 UTC'];
        yield 'year 10000' => ['+10000-01-01 00:00:00 UTC'];
        yield 'year 9999 where it is written, 10000 in UTC' => ['9999-12-31 23:00:00 -05:00'];
        yield 'year 0 where it is written, -1 in UTC' => ['0000-01-01 00:00:00 +14:00'];
    }

    public function testTheFirstAndLastMomentsAreKeptInAnyTimeZone(): void
    {
        foreach (['0000-01-01 00:00:00 UTC', '9999-12-31 23:59:59 UTC'] as $at) {
            $utc = new DateTimeImmutable($at);

            foreach (['UTC', '-12:00', '+14:00'] as $zone) {
                $change = new Change(new Attitude('friend', 1), $utc->setTimezone(new DateTimeZone($zone)), 'member-gm');

                self::assertEquals($utc, $change->at);
            }
        }
    }

    public function testTwoChangesAreEqualWhenEveryValueIs(): void
    {
        $at = new DateTimeImmutable('2026-10-01 19:00:00.000001 UTC');
        $change = new Change(new Attitude('friend', 1), $at, 'member-gm', 'session-1', 'Why.');

        self::assertTrue($change->equals(new Change(new Attitude('friend', 1), $at->setTimezone(new DateTimeZone('America/Toronto')), 'member-gm', 'session-1', 'Why.')));

        foreach ([
            'label' => new Change(new Attitude('foe', 1), $at, 'member-gm', 'session-1', 'Why.'),
            'standing' => new Change(new Attitude('friend', 2), $at, 'member-gm', 'session-1', 'Why.'),
            'microsecond' => new Change(new Attitude('friend', 1), new DateTimeImmutable('2026-10-01 19:00:00.000002 UTC'), 'member-gm', 'session-1', 'Why.'),
            'member' => new Change(new Attitude('friend', 1), $at, 'member-wren', 'session-1', 'Why.'),
            'session' => new Change(new Attitude('friend', 1), $at, 'member-gm', 'session-2', 'Why.'),
            'no session' => new Change(new Attitude('friend', 1), $at, 'member-gm', null, 'Why.'),
            'note' => new Change(new Attitude('friend', 1), $at, 'member-gm', 'session-1', 'Why?'),
        ] as $what => $other) {
            self::assertFalse($change->equals($other), $what);
            self::assertFalse($other->equals($change), $what);
        }
    }

    public function testAConflictSaysWhatItRefused(): void
    {
        $first = new Change(new Attitude('friend', 1), new DateTimeImmutable('2026-10-01 UTC'), 'member-gm');
        $kept = Relationship::begin('kept', 'c', 'ash', 'wren', Direction::Mutual, $first);
        $refused = Relationship::begin('refused', 'c', 'wren', 'ash', Direction::OneWay, $first);

        self::assertSame('A party "ash" already exists.', RelationshipConflict::partyTaken('ash')->getMessage());
        self::assertSame('The party "ash" was changed by another writer: read it again.', RelationshipConflict::partyOvertaken('ash')->getMessage());
        self::assertSame('A relationship "r" already exists.', RelationshipConflict::relationshipTaken('r')->getMessage());
        self::assertSame('The parties "wren" and "ash" already have their relationship, "kept".', RelationshipConflict::alreadyLinked($refused, $kept)->getMessage());
        self::assertSame('The relationship "r" was changed or ended by another writer: read it again.', RelationshipConflict::overtaken('r')->getMessage());
    }

    public function testEveryExceptionIsOneOfTheLibrary(): void
    {
        self::assertInstanceOf(RelationshipsExceptionInterface::class, InvalidRelationship::because('x'));
        self::assertSame('x', InvalidRelationship::because('x')->getMessage());
        self::assertInstanceOf(RelationshipsExceptionInterface::class, RelationshipConflict::because('y'));
        self::assertSame('y', RelationshipConflict::because('y')->getMessage());
        self::assertSame('No party "wren".', PartyNotFound::withId('wren')->getMessage());
        self::assertInstanceOf(RelationshipsExceptionInterface::class, PartyNotFound::withId('wren'));
        self::assertSame('No relationship "r1".', RelationshipNotFound::withId('r1')->getMessage());
        self::assertInstanceOf(RelationshipsExceptionInterface::class, RelationshipNotFound::withId('r1'));
    }
}
