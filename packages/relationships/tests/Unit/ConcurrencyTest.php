<?php

declare(strict_types=1);

namespace Tilttek\Relationships\Tests\Unit;

use DateTimeImmutable;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tilttek\Relationships\Attitude;
use Tilttek\Relationships\Change;
use Tilttek\Relationships\Contract\RelationshipStoreInterface;
use Tilttek\Relationships\Direction;
use Tilttek\Relationships\Exception\PartyNotFound;
use Tilttek\Relationships\Exception\RelationshipConflict;
use Tilttek\Relationships\Exception\RelationshipNotFound;
use Tilttek\Relationships\Exception\RelationshipsExceptionInterface;
use Tilttek\Relationships\Party;
use Tilttek\Relationships\Relationship;
use Tilttek\Relationships\Relationships;
use Tilttek\Relationships\Store\InMemoryRelationshipStore;
use Tilttek\Relationships\Tests\Unit\Fixture\InterruptedStore;

/**
 * Two writers at once: the other one writes between what the service reads and what it writes.
 */
#[CoversClass(Relationships::class)]
#[CoversClass(InMemoryRelationshipStore::class)]
final class ConcurrencyTest extends TestCase
{
    private InterruptedStore $store;

    private Relationships $relationships;

    protected function setUp(): void
    {
        $this->store = new InterruptedStore(new InMemoryRelationshipStore());
        $this->relationships = new Relationships($this->store);

        foreach (['wren', 'ash', 'bo'] as $id) {
            $this->relationships->addParty(Party::npc($id, 'campaign-7', ucfirst($id)));
        }
    }

    public function testARenameNeverErasesASecretAddedMeanwhile(): void
    {
        $onThePage = $this->relationships->party('ash');
        $hidden = $this->relationships->updateParty($onThePage->with(secrets: ['ash-traitor']));

        $this->assertRefused(RelationshipConflict::class, fn (): Party => $this->relationships->updateParty($onThePage->with(name: 'Ash the smith')));
        self::assertSame($hidden, $this->relationships->party('ash'));

        $this->store->before('saveParty', static fn (RelationshipStoreInterface $store): Party => $store->saveParty($hidden->with(secrets: ['ash-traitor', 'ash-ghoul'])));

        $this->assertRefused(RelationshipConflict::class, fn (): Party => $this->relationships->updateParty($hidden->with(name: 'Ash the smith')));
        self::assertSame(['Ash', ['ash-traitor', 'ash-ghoul']], [$this->relationships->party('ash')->name, $this->relationships->party('ash')->secrets]);
    }

    public function testTwoChangesAtOnceKeepTheFirst(): void
    {
        $link = $this->relationships->link('r', 'wren', 'ash', Direction::OneWay, self::change('friend'));
        $first = $link->changed(self::change('rival'));
        $this->store->before('saveRelationship', static fn (RelationshipStoreInterface $store) => $store->saveRelationship($first));

        $this->assertRefused(RelationshipConflict::class, fn (): Relationship => $this->relationships->change('r', self::change('sibling')));
        self::assertSame($first, $this->relationships->relationship('r'));
    }

    public function testAChangeNeverBringsBackALinkThatEnded(): void
    {
        $this->relationships->link('r', 'wren', 'ash', Direction::OneWay, self::change('friend'));
        $this->store->before('saveRelationship', static fn (RelationshipStoreInterface $store): ?Relationship => $store->deleteRelationship('r'));

        $this->assertRefused(RelationshipConflict::class, fn (): Relationship => $this->relationships->change('r', self::change('rival')));
        self::assertSame([], $this->relationships->relationshipsOf('wren'));
    }

    #[DataProvider('newLinks')]
    public function testNothingIsWrittenOverANewLinkThatTookTheIdentifier(Relationship $new): void
    {
        $this->relationships->link('r', 'wren', 'ash', Direction::OneWay, self::change('friend'), ['s']);
        $replace = static function (RelationshipStoreInterface $store) use ($new): void {
            $store->deleteRelationship('r');
            $store->addRelationship($new);
        };

        $this->store->before('saveRelationship', $replace);
        $this->assertRefused(RelationshipConflict::class, fn (): Relationship => $this->relationships->change('r', self::change('rival')));
        self::assertSame($new, $this->relationships->relationship('r'));

        $this->relationships->unlink('r');
        $this->relationships->link('r', 'wren', 'ash', Direction::OneWay, self::change('friend'), ['s']);

        $this->store->before('saveSecrets', $replace);
        $this->assertRefused(RelationshipConflict::class, fn (): Relationship => $this->relationships->replaceSecrets('r', [], ['s']));
        self::assertSame($new, $this->relationships->relationship('r'));
    }

    /**
     * @return iterable<string, array{Relationship}>
     */
    public static function newLinks(): iterable
    {
        $friend = self::change('friend');

        yield 'hidden by one more secret' => [Relationship::begin('r', 'campaign-7', 'wren', 'ash', Direction::OneWay, $friend, ['s', 't'])];
        yield 'to another party' => [Relationship::begin('r', 'campaign-7', 'wren', 'bo', Direction::OneWay, $friend, ['s'])];
        yield 'the other way round' => [Relationship::begin('r', 'campaign-7', 'ash', 'wren', Direction::OneWay, $friend, ['s'])];
        yield 'mutual' => [Relationship::begin('r', 'campaign-7', 'wren', 'ash', Direction::Mutual, $friend, ['s'])];
        yield 'begun otherwise' => [Relationship::begin('r', 'campaign-7', 'wren', 'ash', Direction::OneWay, self::change('sibling'), ['s'])];
    }

    /**
     * @param array{string, string, Direction} $other
     */
    #[DataProvider('excludedLinks')]
    public function testTwoLinksBegunAtOnceKeepOne(array $other): void
    {
        $kept = Relationship::begin('first', 'campaign-7', ...[...$other, self::change('friend')]);
        $this->store->before('addRelationship', static fn (RelationshipStoreInterface $store) => $store->addRelationship($kept));

        $this->assertRefused(RelationshipConflict::class, fn (): Relationship => $this->relationships->link('second', 'wren', 'ash', Direction::OneWay, self::change('rival')));
        self::assertSame([$kept], $this->store->relationships('campaign-7'));
    }

    /**
     * @return iterable<string, array{array{string, string, Direction}}>
     */
    public static function excludedLinks(): iterable
    {
        yield 'the same way round' => [['wren', 'ash', Direction::OneWay]];
        yield 'mutual' => [['wren', 'ash', Direction::Mutual]];
        yield 'mutual, the other way round' => [['ash', 'wren', Direction::Mutual]];
    }

    public function testALinkKnownToBeRefusedIsNotWritten(): void
    {
        $this->relationships->link('r', 'wren', 'ash', Direction::OneWay, self::change('friend'));

        $this->assertRefused(RelationshipConflict::class, fn (): Relationship => $this->relationships->link('again', 'wren', 'ash', Direction::Mutual, self::change('friend')));
        self::assertSame(1, $this->store->calls['addRelationship']);
    }

    public function testALinkNeverBeginsTowardAPartyRemovedMeanwhile(): void
    {
        foreach (['ash', 'bo'] as $gone) {
            $this->store->before('addRelationship', static fn (RelationshipStoreInterface $store): array => $store->deleteParty($gone));

            $this->assertRefused(PartyNotFound::class, fn (): Relationship => $this->relationships->link('r', 'wren', $gone, Direction::OneWay, self::change('friend')));
            self::assertSame([], $this->relationships->relationshipsOf('wren'));
        }
    }

    public function testTwoPartiesAddedAtOnceKeepTheFirst(): void
    {
        $this->store->before('addParty', static fn (RelationshipStoreInterface $store): Party => $store->addParty(Party::npc('duke', 'campaign-7', 'The Duke', ['duke-ghoul'])));

        $this->assertRefused(RelationshipConflict::class, fn (): Party => $this->relationships->addParty(Party::npc('duke', 'campaign-7', 'Duke')));
        self::assertSame(['The Duke', ['duke-ghoul']], [$this->relationships->party('duke')->name, $this->relationships->party('duke')->secrets]);
    }

    public function testAnUpdateNeverBringsBackAPartyRemovedMeanwhile(): void
    {
        $this->store->before('saveParty', static fn (RelationshipStoreInterface $store): array => $store->deleteParty('ash'));

        $this->assertRefused(PartyNotFound::class, fn (): Party => $this->relationships->updateParty($this->relationships->party('ash')->with(name: 'Ashes')));
        self::assertNull($this->store->party('ash'));
    }

    public function testAPartyMadeAgainInAnotherCampaignIsLeftAlone(): void
    {
        $moved = static function (RelationshipStoreInterface $store): void {
            $store->deleteParty('ash');
            $store->addParty(Party::npc('ash', 'campaign-8', 'Another Ash'));
        };
        $this->store->before('saveParty', $moved);

        $this->assertRefused(PartyNotFound::class, fn (): Party => $this->relationships->updateParty($this->relationships->party('ash')->with(name: 'Ashes')));
        self::assertSame('Another Ash', $this->relationships->party('ash')->name);

        $this->store->before('addRelationship', static function (RelationshipStoreInterface $store): void {
            $store->deleteParty('bo');
            $store->addParty(Party::npc('bo', 'campaign-8', 'Another Bo'));
        });

        $this->assertRefused(PartyNotFound::class, fn (): Relationship => $this->relationships->link('r', 'wren', 'bo', Direction::OneWay, self::change('friend')));
        self::assertSame([], $this->relationships->relationshipsOf('bo'));
    }

    public function testUnlinkReturnsTheLinkItErased(): void
    {
        $link = $this->relationships->link('r', 'wren', 'ash', Direction::OneWay, self::change('friend'));
        $changed = $link->changed(self::change('rival'));
        $this->store->before('deleteRelationship', static fn (RelationshipStoreInterface $store) => $store->saveRelationship($changed));

        self::assertSame($changed, $this->relationships->unlink('r'));

        $this->relationships->link('r', 'wren', 'ash', Direction::OneWay, self::change('friend'));
        $new = Relationship::begin('r', 'campaign-7', 'wren', 'bo', Direction::OneWay, self::change('sibling'));
        $this->store->before('deleteRelationship', static function (RelationshipStoreInterface $store) use ($new): void {
            $store->deleteRelationship('r');
            $store->addRelationship($new);
        });

        self::assertSame($new, $this->relationships->unlink('r'));

        $this->relationships->link('r', 'wren', 'ash', Direction::OneWay, self::change('friend'));
        $this->store->before('deleteRelationship', static fn (RelationshipStoreInterface $store): ?Relationship => $store->deleteRelationship('r'));

        $this->assertRefused(RelationshipNotFound::class, fn (): Relationship => $this->relationships->unlink('r'));
    }

    public function testSecretsReplacedAtOnceKeepTheFirstAndTheChangesOfOthers(): void
    {
        $link = $this->relationships->link('r', 'wren', 'ash', Direction::OneWay, self::change('friend'));
        $changed = $link->changed(self::change('rival'));
        $this->store->before('saveSecrets', static fn (RelationshipStoreInterface $store) => $store->saveRelationship($changed));

        self::assertEquals($changed->withSecrets(['old-pact']), $this->relationships->replaceSecrets('r', ['old-pact'], []));

        $this->store->before('saveSecrets', fn (RelationshipStoreInterface $store): Relationship => $store->saveSecrets($this->relationships->relationship('r'), ['old-pact', 'blood-oath']));

        $this->assertRefused(RelationshipConflict::class, fn (): Relationship => $this->relationships->replaceSecrets('r', [], ['old-pact']));
        self::assertSame(['old-pact', 'blood-oath'], $this->relationships->relationship('r')->secrets);
    }

    /**
     * @param class-string<RelationshipsExceptionInterface> $exception
     * @param callable(): mixed                             $call
     */
    private function assertRefused(string $exception, callable $call): void
    {
        try {
            $call();
        } catch (RelationshipsExceptionInterface $relationshipsException) {
            self::assertInstanceOf($exception, $relationshipsException);

            return;
        }

        self::fail('The write is refused.');
    }

    private static function change(string $label): Change
    {
        return new Change(new Attitude($label, 1), new DateTimeImmutable('2026-10-01 19:00 UTC'), 'member-gm');
    }
}
