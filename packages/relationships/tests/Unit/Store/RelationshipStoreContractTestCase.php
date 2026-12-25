<?php

declare(strict_types=1);

namespace Tilttek\Relationships\Tests\Unit\Store;

use DateTimeImmutable;
use PHPUnit\Framework\TestCase;
use Tilttek\Relationships\Attitude;
use Tilttek\Relationships\Change;
use Tilttek\Relationships\Contract\RelationshipStoreInterface;
use Tilttek\Relationships\Direction;
use Tilttek\Relationships\Exception\PartyNotFound;
use Tilttek\Relationships\Exception\RelationshipConflict;
use Tilttek\Relationships\Exception\RelationshipsExceptionInterface;
use Tilttek\Relationships\Party;
use Tilttek\Relationships\PartyKind;
use Tilttek\Relationships\Relationship;

/**
 * What every store promises, whatever keeps its rows: extend it, and give an empty store.
 */
abstract class RelationshipStoreContractTestCase extends TestCase
{
    private RelationshipStoreInterface $store;

    abstract protected function emptyStore(): RelationshipStoreInterface;

    protected function setUp(): void
    {
        $this->store = $this->emptyStore();

        foreach (['wren', 'ash', 'bo'] as $id) {
            $this->store->addParty(Party::npc($id, 'campaign-7', ucfirst($id)));
        }

        $this->store->addParty(Party::npc('far', 'campaign-8', 'Far', ['far-hidden', 'far-exiled']));
    }

    public function testPartiesAreReadAlonePerCampaignOrTogether(): void
    {
        self::assertSame('Wren', $this->store->party('wren')?->name);
        self::assertNull($this->store->party('Wren'));
        self::assertSame(['far-hidden', 'far-exiled'], $this->store->party('far')?->secrets);
        self::assertSame(['wren', 'ash', 'bo'], $this->ids($this->store->parties('campaign-7')));
        self::assertSame(['far'], $this->ids($this->store->parties('campaign-8')));
        self::assertSame([], $this->store->parties('nowhere'));
        self::assertSame([3, 1, 0], array_map($this->store->countParties(...), ['campaign-7', 'campaign-8', 'nowhere']));

        $together = $this->store->partiesById(['far', 'nobody', 'ash']);
        ksort($together);

        self::assertSame(['ash', 'far'], array_keys($together));
        self::assertSame(['ash', 'far'], $this->ids(array_values($together)));
        self::assertSame([], $this->store->partiesById([]));
        self::assertSame([], $this->store->partiesById(['nobody']));
    }

    public function testAPartyIsKeptAtAVersionRaisedAtEachSave(): void
    {
        $kept = $this->store->addParty(new Party('cleo', 'campaign-7', PartyKind::NonPlayerCharacter, 'Cleo', ['s'], 9));

        self::assertSame(1, $kept->version);
        self::assertEquals($kept, $this->store->party('cleo'));

        $renamed = $this->store->saveParty($kept->with(name: 'Cleopatra'));

        self::assertSame([2, 'Cleopatra', ['s']], [$renamed->version, $renamed->name, $renamed->secrets]);
        self::assertEquals($renamed, $this->store->party('cleo'));
        self::assertSame(3, $this->store->saveParty($renamed)->version, 'A party saved unchanged is saved.');
        self::assertSame(['wren', 'ash', 'bo', 'cleo'], $this->ids($this->store->parties('campaign-7')));

        foreach ([$kept, $renamed, $kept->with(version: 0), $kept->with(version: 4)] as $stale) {
            $this->assertRefused(RelationshipConflict::class, 'The party "cleo" was changed by another writer: read it again.', fn (): Party => $this->store->saveParty($stale));
        }

        self::assertSame(3, $this->store->party('cleo')?->version);
    }

    public function testAPartyIsAddedOnceAndSavedInItsCampaignOnly(): void
    {
        $this->assertRefused(RelationshipConflict::class, 'A party "far" already exists.', fn (): Party => $this->store->addParty(Party::npc('far', 'campaign-7', 'Another')));
        $this->assertRefused(PartyNotFound::class, 'No party "far".', fn (): Party => $this->store->saveParty(new Party('far', 'campaign-7', PartyKind::NonPlayerCharacter, 'Another', version: 1)));
        $this->assertRefused(PartyNotFound::class, 'No party "nobody".', fn (): Party => $this->store->saveParty(Party::npc('nobody', 'campaign-7', 'Nobody')));

        $far = $this->store->party('far');
        self::assertSame(['campaign-8', 'Far'], [$far?->campaign, $far?->name]);
        self::assertNull($this->store->party('nobody'));
    }

    public function testDeletingAPartyErasesAndReturnsItsLinks(): void
    {
        $wrenAsh = $this->linked('wren-ash', 'wren', 'ash');
        $ashBo = $this->linked('ash-bo', 'ash', 'bo');
        $wrenBo = $this->linked('wren-bo', 'wren', 'bo');

        self::assertSame([], $this->store->deleteParty('nobody'));
        self::assertEquals([$wrenAsh, $ashBo], $this->store->deleteParty('ash'));
        self::assertNull($this->store->party('ash'));
        self::assertEquals([$wrenBo], $this->store->relationships('campaign-7'));
        self::assertSame([], $this->store->deleteParty('ash'));
    }

    public function testLinksAreReadByCampaignByPartyAndByPair(): void
    {
        $this->store->addParty(Party::npc('farther', 'campaign-8', 'Farther'));
        $wrenBo = $this->linked('wren-bo', 'wren', 'bo');
        $ashWren = $this->linked('ash-wren', 'ash', 'wren');
        $wrenAsh = $this->linked('wren-ash', 'wren', 'ash');
        $far = $this->linked('far-farther', 'far', 'farther', campaign: 'campaign-8');

        self::assertEquals([$wrenBo, $ashWren, $wrenAsh], $this->store->relationships('campaign-7'));
        self::assertEquals([$far], $this->store->relationships('campaign-8'));
        self::assertSame([], $this->store->relationships('nowhere'));

        self::assertSame([], $this->store->relationshipsOf());
        self::assertSame([], $this->store->relationshipsOf('nobody'));
        self::assertEquals([$ashWren, $wrenAsh], $this->store->relationshipsOf('ash'));
        self::assertEquals([$wrenBo, $ashWren, $wrenAsh], $this->store->relationshipsOf('ash', 'wren'), 'A link between two parties asked for comes once.');

        self::assertEquals([$ashWren, $wrenAsh], $this->store->relationshipsBetween('wren', 'ash'));
        self::assertEquals([$ashWren, $wrenAsh], $this->store->relationshipsBetween('ash', 'wren'));
        self::assertSame([], $this->store->relationshipsBetween('ash', 'bo'));
    }

    public function testALinkIsReadBackAsItWasKept(): void
    {
        $first = new Change(new Attitude('friend', 2), new DateTimeImmutable('2026-10-01 19:00:00.123456 UTC'), 'member-gm', 'session-1', 'The rescue.');
        $second = new Change(new Attitude('rival', -2), new DateTimeImmutable('2026-10-01 19:00:00.123457 UTC'), 'member-gm');
        $link = Relationship::fromHistory('r', 'campaign-7', 'wren', 'ash', Direction::Mutual, [$first, $second], ['z-secret', 'a-secret']);
        $this->store->addRelationship($link);

        $kept = $this->store->relationship('r');

        self::assertInstanceOf(Relationship::class, $kept);
        self::assertTrue($kept->isSameLinkAs($link));
        self::assertSame(['z-secret', 'a-secret'], $kept->secrets);
        self::assertCount(2, $kept->history);
        self::assertTrue($kept->history[1]->equals($second));
        self::assertNull($this->store->relationship('R'));
    }

    public function testALinkIsRefusedWhenItsPlaceIsTakenOrAnEndIsMissing(): void
    {
        $this->linked('wren-ash', 'wren', 'ash');

        foreach ([
            ['A relationship "wren-ash" already exists.', $this->link('wren-ash', 'ash', 'bo')],
            ['The parties "wren" and "ash" already have their relationship, "wren-ash".', $this->link('r', 'wren', 'ash')],
            ['The parties "ash" and "wren" already have their relationship, "wren-ash".', $this->link('r', 'ash', 'wren', Direction::Mutual)],
        ] as [$message, $link]) {
            $this->assertRefused(RelationshipConflict::class, $message, fn () => $this->store->addRelationship($link));
        }

        foreach ([['ghost', 'wren'], ['wren', 'ghost'], ['far', 'wren'], ['wren', 'far']] as [$from, $to]) {
            $missing = 'wren' === $from ? $to : $from;
            $this->assertRefused(PartyNotFound::class, \sprintf('No party "%s".', $missing), fn () => $this->store->addRelationship($this->link('r', $from, $to)));
        }

        self::assertCount(1, $this->store->relationships('campaign-7'));
    }

    public function testAChangedLinkFollowsTheOneKeptAndHoldsItsPlace(): void
    {
        $link = $this->linked('wren-ash', 'wren', 'ash', ['s']);
        $this->linked('wren-bo', 'wren', 'bo');
        $changed = $link->changed($this->change('rival', -2));
        $this->store->saveRelationship($changed);

        self::assertEquals($changed, $this->store->relationship('wren-ash'));
        self::assertSame(['wren-ash', 'wren-bo'], array_map(static fn (Relationship $kept): string => $kept->id, $this->store->relationships('campaign-7')));

        foreach ([
            $link,
            $link->changed($this->change('sibling', 3)),
            $changed,
            $changed->withSecrets([])->changed($this->change('sibling', 3)),
            $changed->changed($this->change('sibling', 3))->changed($this->change('sibling', 3)),
        ] as $stale) {
            $this->assertRefused(RelationshipConflict::class, 'The relationship "wren-ash" was changed or ended by another writer: read it again.', fn () => $this->store->saveRelationship($stale));
        }

        $this->assertRefused(RelationshipConflict::class, 'The relationship "ghost" was changed or ended by another writer: read it again.', fn () => $this->store->saveRelationship($this->link('ghost', 'ash', 'bo')));
        self::assertEquals($changed, $this->store->relationship('wren-ash'));
        self::assertNull($this->store->relationship('ghost'));
    }

    public function testSecretsAreReplacedInPlaceWithTheChangesWrittenMeanwhile(): void
    {
        $read = $this->linked('wren-ash', 'wren', 'ash', ['s']);
        $this->linked('wren-bo', 'wren', 'bo');
        $changed = $read->changed($this->change('rival', -2));
        $this->store->saveRelationship($changed);

        $hidden = $this->store->saveSecrets($read, ['z', 'a']);

        self::assertEquals($changed->withSecrets(['z', 'a']), $hidden);
        self::assertEquals($hidden, $this->store->relationship('wren-ash'));
        self::assertSame(['wren-ash', 'wren-bo'], array_map(static fn (Relationship $kept): string => $kept->id, $this->store->relationships('campaign-7')));

        $this->assertRefused(RelationshipConflict::class, 'The relationship "wren-ash" was changed or ended by another writer: read it again.', fn (): Relationship => $this->store->saveSecrets($read, []));
        $this->assertRefused(RelationshipConflict::class, 'The relationship "ghost" was changed or ended by another writer: read it again.', fn (): Relationship => $this->store->saveSecrets($this->link('ghost', 'ash', 'bo'), []));
        self::assertSame(['z', 'a'], $this->store->relationship('wren-ash')?->secrets);
        self::assertNull($this->store->relationship('ghost'));
    }

    public function testDeletingALinkReturnsItAsItWasErased(): void
    {
        $link = $this->linked('wren-ash', 'wren', 'ash');
        $other = $this->linked('wren-bo', 'wren', 'bo');

        self::assertNull($this->store->deleteRelationship('ghost'));
        self::assertEquals($link, $this->store->deleteRelationship('wren-ash'));
        self::assertNull($this->store->deleteRelationship('wren-ash'));
        self::assertEquals([$other], $this->store->relationships('campaign-7'));
    }

    /**
     * @param class-string<RelationshipsExceptionInterface> $exception
     * @param callable(): mixed                             $call
     */
    private function assertRefused(string $exception, string $message, callable $call): void
    {
        try {
            $call();
        } catch (RelationshipsExceptionInterface $relationshipsException) {
            self::assertInstanceOf($exception, $relationshipsException);
            self::assertSame($message, $relationshipsException->getMessage());

            return;
        }

        self::fail('Not refused: '.$message);
    }

    /**
     * @param list<string> $secrets
     */
    private function linked(string $id, string $from, string $to, array $secrets = [], string $campaign = 'campaign-7'): Relationship
    {
        $link = Relationship::begin($id, $campaign, $from, $to, Direction::OneWay, $this->change('friend', 2), $secrets);
        $this->store->addRelationship($link);

        return $link;
    }

    private function link(string $id, string $from, string $to, Direction $direction = Direction::OneWay): Relationship
    {
        return Relationship::begin($id, 'campaign-7', $from, $to, $direction, $this->change('friend', 2));
    }

    private function change(string $label, int $standing): Change
    {
        return new Change(new Attitude($label, $standing), new DateTimeImmutable('2026-10-01 19:00 UTC'), 'member-gm');
    }

    /**
     * @param list<Party> $parties
     *
     * @return list<string>
     */
    private function ids(array $parties): array
    {
        return array_map(static fn (Party $party): string => $party->id, $parties);
    }
}
