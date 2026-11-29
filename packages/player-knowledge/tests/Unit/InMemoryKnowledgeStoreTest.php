<?php

declare(strict_types=1);

namespace Tilttek\PlayerKnowledge\Tests\Unit;

use DateTimeImmutable;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Tilttek\PlayerKnowledge\Exception\KnowledgeConflict;
use Tilttek\PlayerKnowledge\Knower;
use Tilttek\PlayerKnowledge\Revelation;
use Tilttek\PlayerKnowledge\Secret;
use Tilttek\PlayerKnowledge\Store\InMemoryKnowledgeStore;

#[CoversClass(InMemoryKnowledgeStore::class)]
#[CoversClass(KnowledgeConflict::class)]
final class InMemoryKnowledgeStoreTest extends TestCase
{
    private InMemoryKnowledgeStore $store;

    protected function setUp(): void
    {
        $this->store = new InMemoryKnowledgeStore();
    }

    public function testItKeepsASecretAtTheNextVersion(): void
    {
        self::assertNull($this->store->secret('ghoul'));

        $kept = $this->store->save(new Secret('ghoul', 'c1', 'The duke is a ghoul'));
        self::assertSame(1, $kept->version);
        self::assertSame($kept, $this->store->secret('ghoul'));

        $again = $this->store->save($kept->with(title: 'The duke'));
        self::assertSame(2, $again->version);
        self::assertSame('The duke', $this->store->secret('ghoul')?->title);
    }

    public function testItRefusesANewSecretOfAKeptIdentifier(): void
    {
        $this->store->save(new Secret('ghoul', 'c1', 'The duke is a ghoul'));

        $this->expectException(KnowledgeConflict::class);
        $this->expectExceptionMessageIsOrContains('The secret ghoul changed since it was read.');

        $this->store->save(new Secret('ghoul', 'c1', 'Other'));
    }

    public function testItRefusesAStaleSecret(): void
    {
        $kept = $this->store->save(new Secret('ghoul', 'c1', 'The duke is a ghoul'));
        $this->store->save($kept->with(title: 'Changed'));

        $this->expectException(KnowledgeConflict::class);

        $this->store->save($kept->with(title: 'Stale'));
    }

    public function testItRefusesASecretNeverKeptAtAVersion(): void
    {
        $this->expectException(KnowledgeConflict::class);

        $this->store->save(new Secret('ghoul', 'c1', 'Title', version: 1));
    }

    public function testItListsAndCountsTheSecretsOfACampaignInTheOrderFirstKept(): void
    {
        $first = $this->store->save(new Secret('a', 'c1', 'A'));
        $this->store->save(new Secret('b', 'c2', 'B'));
        $this->store->save(new Secret('c', 'c1', 'C'));
        $this->store->save($first->with(title: 'A again'));

        self::assertSame(['a', 'c'], array_map(static fn (Secret $secret): string => $secret->id, $this->store->secrets('c1')));
        self::assertSame(2, $this->store->countSecrets('c1'));
        self::assertSame(1, $this->store->countSecrets('c2'));
        self::assertSame(0, $this->store->countSecrets('c3'));
        self::assertSame([], $this->store->secrets('c3'));
    }

    public function testItErasesASecretWithItsRevelations(): void
    {
        $ghoul = $this->store->save(new Secret('ghoul', 'c1', 'Ghoul'));
        $this->store->save(new Secret('vault', 'c1', 'Vault'));
        $this->store->add([$this->revelation('ghoul', Knower::character('wren')), $this->revelation('vault', Knower::character('wren'))]);

        $this->store->delete($ghoul);

        self::assertNull($this->store->secret('ghoul'));
        self::assertSame([], $this->store->revelationsOf('ghoul'));
        self::assertCount(1, $this->store->revelationsOf('vault'));
        self::assertNotNull($this->store->secret('vault'));
    }

    public function testItRefusesToEraseAStaleSecret(): void
    {
        $kept = $this->store->save(new Secret('ghoul', 'c1', 'Ghoul'));
        $this->store->save($kept);

        $this->expectException(KnowledgeConflict::class);

        $this->store->delete($kept);
    }

    public function testItRefusesToEraseASecretItDoesNotHold(): void
    {
        $this->expectException(KnowledgeConflict::class);

        $this->store->delete(new Secret('ghoul', 'c1', 'Ghoul'));
    }

    public function testItKeepsRevelationsInTheOrderGiven(): void
    {
        $this->store->save(new Secret('ghoul', 'c1', 'Ghoul'));
        $this->store->save(new Secret('heir', 'c2', 'Heir'));

        $wren = $this->revelation('ghoul', Knower::character('wren'));
        $all = $this->revelation('ghoul', Knower::allPlayers());
        $other = $this->revelation('heir', Knower::character('wren'), 'c2');

        $this->store->add([$wren, $all]);
        $this->store->add([$other]);

        self::assertSame([$wren, $all], $this->store->revelationsOf('ghoul'));
        self::assertSame([$wren, $all], $this->store->revelationsIn('c1'));
        self::assertSame([$all], $this->store->revelationsIn('c1', [Knower::allPlayers(), Knower::player('ana')]));
        self::assertSame([], $this->store->revelationsIn('c1', []));
        self::assertSame([$other], $this->store->revelationsIn('c2', [Knower::character('wren')]));
        self::assertSame([], $this->store->revelationsOf('nothing'));
    }

    public function testItRefusesARevelationAlreadyKeptAndKeepsNone(): void
    {
        $this->store->save(new Secret('ghoul', 'c1', 'Ghoul'));
        $this->store->add([$this->revelation('ghoul', Knower::character('wren'))]);

        try {
            $this->store->add([$this->revelation('ghoul', Knower::character('ash')), $this->revelation('ghoul', Knower::character('wren'))]);
            self::fail('The revelation kept already was taken.');
        } catch (KnowledgeConflict $knowledgeConflict) {
            self::assertSame('The secret ghoul is already revealed to character:wren.', $knowledgeConflict->getMessage());
        }

        self::assertCount(1, $this->store->revelationsOf('ghoul'));
    }

    public function testItTellsApartTwoRevelationsWhoseIdentifiersRunTogetherTheSame(): void
    {
        $this->store->save(new Secret('a', 'c1', 'A'));
        $this->store->save(new Secret('acharacter:', 'c1', 'A longer one'));

        $short = $this->revelation('a', Knower::character('character:z'));
        $long = $this->revelation('acharacter:', Knower::character('z'));

        $this->store->add([$short, $long]);

        self::assertSame([$short], $this->store->revelationsOf('a'));
        self::assertSame([$long], $this->store->revelationsOf('acharacter:'));
        self::assertTrue($this->store->remove('a', Knower::character('character:z')));
        self::assertSame([$long], $this->store->revelationsIn('c1'));
    }

    public function testItRefusesTheSameRevelationTwiceInOneCall(): void
    {
        $this->store->save(new Secret('ghoul', 'c1', 'Ghoul'));

        try {
            $this->store->add([$this->revelation('ghoul', Knower::allCharacters()), $this->revelation('ghoul', Knower::allCharacters())]);
            self::fail('The same revelation was taken twice.');
        } catch (KnowledgeConflict) {
        }

        self::assertSame([], $this->store->revelationsOf('ghoul'));
    }

    public function testItRefusesARevelationOfASecretItDoesNotHold(): void
    {
        $this->store->save(new Secret('ghoul', 'c1', 'Ghoul'));

        try {
            $this->store->add([$this->revelation('ghoul', Knower::allCharacters()), $this->revelation('heir', Knower::allCharacters())]);
            self::fail('A revelation of a secret never kept was taken.');
        } catch (KnowledgeConflict $knowledgeConflict) {
            self::assertSame('The secret heir changed since it was read.', $knowledgeConflict->getMessage());
        }

        self::assertSame([], $this->store->revelationsOf('ghoul'));
    }

    public function testItRemovesOneRevelation(): void
    {
        $this->store->save(new Secret('ghoul', 'c1', 'Ghoul'));
        $all = $this->revelation('ghoul', Knower::allCharacters());
        $this->store->add([$this->revelation('ghoul', Knower::character('wren')), $all]);

        self::assertTrue($this->store->remove('ghoul', Knower::character('wren')));
        self::assertFalse($this->store->remove('ghoul', Knower::character('wren')));
        self::assertFalse($this->store->remove('heir', Knower::allCharacters()));
        self::assertSame([$all], $this->store->revelationsOf('ghoul'));
    }

    public function testItForgetsAKnowerInEveryCampaign(): void
    {
        $this->store->save(new Secret('ghoul', 'c1', 'Ghoul'));
        $this->store->save(new Secret('heir', 'c2', 'Heir'));

        $ash = $this->revelation('ghoul', Knower::character('ash'));
        $player = $this->revelation('ghoul', Knower::player('wren'));
        $this->store->add([$this->revelation('ghoul', Knower::character('wren')), $ash, $player]);
        $this->store->add([$this->revelation('heir', Knower::character('wren'), 'c2')]);

        self::assertSame(2, $this->store->forget(Knower::character('wren')));
        self::assertSame(0, $this->store->forget(Knower::character('wren')));
        self::assertSame([$ash, $player], $this->store->revelationsOf('ghoul'));
        self::assertSame([], $this->store->revelationsOf('heir'));
    }

    private function revelation(string $secret, Knower $knower, string $campaign = 'c1'): Revelation
    {
        return new Revelation($secret, $campaign, $knower, new DateTimeImmutable('2026-11-29 20:00'), 'gm');
    }
}
