<?php

declare(strict_types=1);

namespace Tilttek\Relationships\Tests\Unit;

use DateTimeImmutable;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Tilttek\Relationships\Attitude;
use Tilttek\Relationships\Change;
use Tilttek\Relationships\Direction;
use Tilttek\Relationships\Exception\InvalidRelationship;
use Tilttek\Relationships\Exception\PartyNotFound;
use Tilttek\Relationships\Exception\RelationshipConflict;
use Tilttek\Relationships\Exception\RelationshipNotFound;
use Tilttek\Relationships\Party;
use Tilttek\Relationships\Relationships;
use Tilttek\Relationships\Store\InMemoryRelationshipStore;

#[CoversClass(Relationships::class)]
#[CoversClass(InMemoryRelationshipStore::class)]
final class RelationshipsTest extends TestCase
{
    private InMemoryRelationshipStore $store;

    private Relationships $relationships;

    protected function setUp(): void
    {
        $this->store = new InMemoryRelationshipStore();
        $this->relationships = new Relationships($this->store);
        $this->relationships->addParty(Party::character('wren', 'campaign-7', 'Wren'));
        $this->relationships->addParty(Party::npc('ash', 'campaign-7', 'Ash the smith'));
        $this->relationships->addParty(Party::npc('bo', 'campaign-7', 'Bo'));
        $this->relationships->addParty(Party::npc('far', 'campaign-8', 'Far'));
    }

    public function testPartiesAreAddedOnceAndKeptByCampaign(): void
    {
        $wren = $this->relationships->party('wren');

        self::assertSame(['Wren', 1], [$wren->name, $wren->version]);
        self::assertSame(1, $this->relationships->addParty(Party::npc('cleo', 'campaign-9', 'Cleo'))->version);
        self::assertSame(['wren', 'ash', 'bo'], array_map(static fn (Party $party): string => $party->id, $this->store->parties('campaign-7')));
        self::assertSame(['far'], array_map(static fn (Party $party): string => $party->id, $this->store->parties('campaign-8')));

        $this->expectException(RelationshipConflict::class);
        $this->expectExceptionMessageIsOrContains('A party "wren" already exists.');
        $this->relationships->addParty(Party::character('wren', 'campaign-7', 'Another Wren'));
    }

    public function testAnUnknownPartyIsNotFound(): void
    {
        $this->expectException(PartyNotFound::class);
        $this->expectExceptionMessageIsOrContains('No party "nobody".');
        $this->relationships->party('nobody');
    }

    public function testAPartyIsRenamedOrHiddenWithinItsCampaign(): void
    {
        $ash = $this->relationships->party('ash');
        $renamed = $this->relationships->updateParty($ash->with('Ash, the traitor smith', ['ash-traitor']));

        self::assertSame(['Ash, the traitor smith', ['ash-traitor'], $ash->version + 1], [$renamed->name, $renamed->secrets, $renamed->version]);
        self::assertSame($renamed, $this->relationships->party('ash'));

        try {
            $this->relationships->updateParty(Party::npc('ghost', 'campaign-7', 'Ghost'));
            self::fail('An unknown party is not updated.');
        } catch (PartyNotFound) {
            self::assertNull($this->store->party('ghost'));
        }

        $this->expectException(RelationshipConflict::class);
        $this->expectExceptionMessageIsOrContains('The party "ash" stays in its campaign.');
        $this->relationships->updateParty(Party::npc('ash', 'campaign-8', 'Ash'));
    }

    public function testALinkBeginsChangesAndEnds(): void
    {
        $first = $this->change('friend', 2, '2026-10-01 19:00');
        $link = $this->relationships->link('wren-ash', 'wren', 'ash', Direction::OneWay, $first, ['old-pact']);

        self::assertSame('campaign-7', $link->campaign);
        self::assertSame(['old-pact'], $link->secrets);
        self::assertSame($link, $this->relationships->relationship('wren-ash'));
        self::assertSame([$link], $this->relationships->relationshipsOf('wren'));
        self::assertSame([$link], $this->relationships->relationshipsOf('ash'));
        self::assertSame([], $this->relationships->relationshipsOf('bo'));

        $second = $this->change('rival', -2, '2026-11-05 21:00');
        $changed = $this->relationships->change('wren-ash', $second);

        self::assertSame([$first, $second], $changed->history);
        self::assertSame($changed, $this->relationships->relationship('wren-ash'));
        self::assertSame($changed, $this->relationships->unlink('wren-ash'));
        self::assertSame([], $this->relationships->relationshipsOf('wren'));
        self::assertSame('Wren', $this->relationships->party('wren')->name);
        self::assertSame('Ash the smith', $this->relationships->party('ash')->name);

        $this->expectException(RelationshipNotFound::class);
        $this->expectExceptionMessageIsOrContains('No relationship "wren-ash".');
        $this->relationships->relationship('wren-ash');
    }

    public function testAnUnknownLinkIsNeitherChangedNorEnded(): void
    {
        foreach ([
            fn (): mixed => $this->relationships->change('nothing', $this->change('friend', 1, '2026-10-01 19:00')),
            fn (): mixed => $this->relationships->unlink('nothing'),
        ] as $call) {
            try {
                $call();
                self::fail('An unknown link is refused.');
            } catch (RelationshipNotFound $refused) {
                self::assertSame('No relationship "nothing".', $refused->getMessage());
            }
        }
    }

    public function testAChangeOutOfOrderIsNotKept(): void
    {
        $link = $this->relationships->link('wren-ash', 'wren', 'ash', Direction::OneWay, $this->change('friend', 2, '2026-10-01 19:00'));

        try {
            $this->relationships->change('wren-ash', $this->change('rival', -2, '2026-09-01 19:00'));
            self::fail('A change out of order is refused.');
        } catch (InvalidRelationship) {
            self::assertSame($link, $this->relationships->relationship('wren-ash'));
        }
    }

    public function testALinkNeedsTwoKnownPartiesOfOneCampaign(): void
    {
        $first = $this->change('friend', 2, '2026-10-01 19:00');

        foreach ([
            'No party "ghost".' => fn (): mixed => $this->relationships->link('r1', 'ghost', 'ash', Direction::OneWay, $first),
            'No party "ghost". ' => fn (): mixed => $this->relationships->link('r1', 'wren', 'ghost', Direction::OneWay, $first),
            'A relationship joins two parties of the same campaign.' => fn (): mixed => $this->relationships->link('r1', 'wren', 'far', Direction::OneWay, $first),
        ] as $message => $call) {
            try {
                $call();
                self::fail($message);
            } catch (PartyNotFound|RelationshipConflict $refused) {
                self::assertSame(trim($message), $refused->getMessage());
                self::assertNull($this->store->relationship('r1'));
            }
        }
    }

    public function testALinkIdentifierIsTakenOnce(): void
    {
        $first = $this->change('friend', 2, '2026-10-01 19:00');
        $this->relationships->link('r1', 'wren', 'ash', Direction::OneWay, $first);

        $this->expectException(RelationshipConflict::class);
        $this->expectExceptionMessageIsOrContains('A relationship "r1" already exists.');
        $this->relationships->link('r1', 'ash', 'nobody', Direction::OneWay, $first);
    }

    public function testTwoPartiesHoldOneMutualLinkOrOneOneWayLinkEachWayRound(): void
    {
        $first = $this->change('friend', 2, '2026-10-01 19:00');
        $this->relationships->link('wren-ash', 'wren', 'ash', Direction::OneWay, $first);
        $back = $this->relationships->link('ash-wren', 'ash', 'wren', Direction::OneWay, $this->change('wary', -1, '2026-10-01 19:00'));
        $this->relationships->link('wren-bo', 'wren', 'bo', Direction::Mutual, $first);

        self::assertSame('ash', $back->from);

        foreach ([
            ['again', 'wren', 'ash', Direction::OneWay, 'wren-ash'],
            ['mutual-too', 'ash', 'wren', Direction::Mutual, 'wren-ash'],
            ['bo-wren', 'bo', 'wren', Direction::OneWay, 'wren-bo'],
            ['wren-bo-2', 'wren', 'bo', Direction::OneWay, 'wren-bo'],
        ] as [$id, $from, $to, $direction, $existing]) {
            try {
                $this->relationships->link($id, $from, $to, $direction, $first);
                self::fail($id);
            } catch (RelationshipConflict $refused) {
                self::assertSame(\sprintf('The parties "%s" and "%s" already have their relationship, "%s".', $from, $to, $existing), $refused->getMessage());
                self::assertNull($this->store->relationship($id));
            }
        }

        self::assertSame('bo', $this->relationships->link('ash-bo', 'ash', 'bo', Direction::OneWay, $first)->to);
    }

    public function testRemovingAPartyEndsEveryLinkItHas(): void
    {
        $first = $this->change('friend', 2, '2026-10-01 19:00');
        $wrenAsh = $this->relationships->link('wren-ash', 'wren', 'ash', Direction::OneWay, $first);
        $boAsh = $this->relationships->link('bo-ash', 'bo', 'ash', Direction::Mutual, $first);
        $wrenBo = $this->relationships->link('wren-bo', 'wren', 'bo', Direction::Mutual, $first);

        self::assertSame([$wrenAsh, $boAsh], $this->relationships->removeParty('ash'));
        self::assertNull($this->store->party('ash'));
        self::assertNull($this->store->relationship('wren-ash'));
        self::assertNull($this->store->relationship('bo-ash'));
        self::assertSame([$wrenBo], $this->relationships->relationshipsOf('wren'));

        $this->expectException(PartyNotFound::class);
        $this->relationships->removeParty('ash');
    }

    public function testTheAttitudeOfOnePartyTowardAnother(): void
    {
        $this->relationships->link('wren-ash', 'wren', 'ash', Direction::OneWay, $this->change('friend', 2, '2026-10-01 19:00'));
        $this->relationships->link('ash-wren', 'ash', 'wren', Direction::OneWay, $this->change('wary', -1, '2026-10-01 19:00'));
        $this->relationships->link('bo-wren', 'bo', 'wren', Direction::Mutual, $this->change('sibling', 3, '2026-10-02 19:00'));
        $this->relationships->change('wren-ash', $this->change('rival', -2, '2026-11-05 21:00'));

        self::assertSame('rival', $this->relationships->attitude('wren', 'ash')?->label);
        self::assertSame('wary', $this->relationships->attitude('ash', 'wren')?->label);
        self::assertSame('sibling', $this->relationships->attitude('wren', 'bo')?->label);
        self::assertSame('sibling', $this->relationships->attitude('bo', 'wren')?->label);
        self::assertNull($this->relationships->attitude('ash', 'bo'));
        self::assertSame('friend', $this->relationships->attitude('wren', 'ash', new DateTimeImmutable('2026-10-15 UTC'))?->label);
        self::assertNull($this->relationships->attitude('wren', 'bo', new DateTimeImmutable('2026-10-01 20:00 UTC')));
    }

    public function testACampaignHoldsTwoThousandParties(): void
    {
        foreach (range(4, 2_000) as $n) {
            $this->store->addParty(Party::npc('p'.$n, 'campaign-7', 'P'));
        }

        self::assertSame(2_000, $this->store->countParties('campaign-7'));

        try {
            $this->relationships->addParty(Party::npc('late', 'campaign-7', 'Late'));
            self::fail('A full campaign takes no party.');
        } catch (RelationshipConflict $relationshipConflict) {
            self::assertSame('A campaign holds 2000 parties at most.', $relationshipConflict->getMessage());
            self::assertNull($this->store->party('late'));
        }

        try {
            $this->relationships->addParty(Party::npc('ash', 'campaign-7', 'Another Ash'));
            self::fail('A taken identifier is refused.');
        } catch (RelationshipConflict $refused) {
            self::assertSame('A party "ash" already exists.', $refused->getMessage());
        }

        self::assertSame('late', $this->relationships->addParty(Party::npc('late', 'campaign-8', 'Late'))->id);

        $this->relationships->removeParty('bo');

        self::assertSame('last', $this->relationships->addParty(Party::npc('last', 'campaign-7', 'Last'))->id);
    }

    public function testTheSecretsOfALinkAreReplacedAndItsHistoryStays(): void
    {
        $this->relationships->link('r', 'wren', 'ash', Direction::OneWay, $this->change('friend', 2, '2026-10-01 19:00'));
        $changed = $this->relationships->change('r', $this->change('rival', -2, '2026-11-05 21:00'));

        $hidden = $this->relationships->replaceSecrets('r', ['old-pact', 'blood-oath', 'old-pact'], read: []);

        self::assertSame(['old-pact', 'blood-oath'], $hidden->secrets);
        self::assertSame($changed->history, $hidden->history);
        self::assertSame($hidden, $this->relationships->relationship('r'));
        self::assertSame(['blood-oath'], $this->relationships->replaceSecrets('r', ['blood-oath'], read: ['blood-oath', 'old-pact'])->secrets);

        foreach ([[], ['old-pact'], ['blood-oath', 'old-pact']] as $stale) {
            try {
                $this->relationships->replaceSecrets('r', [], $stale);
                self::fail('Secrets read before another writer changed them are refused.');
            } catch (RelationshipConflict $refused) {
                self::assertSame('The relationship "r" was changed or ended by another writer: read it again.', $refused->getMessage());
            }
        }

        try {
            $this->relationships->replaceSecrets('r', ['not a secret'], ['blood-oath']);
            self::fail('A secret out of its shape is refused.');
        } catch (InvalidRelationship) {
            self::assertSame(['blood-oath'], $this->relationships->relationship('r')->secrets);
        }

        self::assertSame([], $this->relationships->replaceSecrets('r', [], ['blood-oath'])->secrets);

        $this->expectException(RelationshipNotFound::class);
        $this->relationships->replaceSecrets('ghost', [], []);
    }

    private function change(string $label, int $standing, string $at): Change
    {
        return new Change(new Attitude($label, $standing), new DateTimeImmutable($at.' UTC'), 'member-gm');
    }
}
