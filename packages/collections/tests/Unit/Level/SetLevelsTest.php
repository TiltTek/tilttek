<?php

declare(strict_types=1);

namespace Tilttek\Collections\Tests\Unit\Level;

use Override;
use Phil\Resource\ResourceReference;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Tilttek\Collections\Collections;
use Tilttek\Collections\Copy;
use Tilttek\Collections\Exception\CollectionRefused;
use Tilttek\Collections\Exception\NotFound;
use Tilttek\Collections\FixedCatalog;
use Tilttek\Collections\Level\SetLevels;
use Tilttek\Collections\Source;
use Tilttek\Collections\Tests\Unit\Fixture\Dispatcher;
use Tilttek\Collections\Tests\Unit\Fixture\Kit;
use Tilttek\Sets\Exception\DefinitionConflict;
use Tilttek\Sets\Exception\UnknownSet;
use Tilttek\Sets\Sets;
use Tilttek\Sets\Store\InMemoryCompletionStore;
use Tilttek\Sets\Store\InMemoryDefinitionStore;
use Tilttek\Sets\Tier;

/**
 * A set redone at levels on `tilttek/sets`: each level gives up a copy of every item, by the member's decision.
 */
#[CoversClass(SetLevels::class)]
#[CoversClass(Collections::class)]
final class SetLevelsTest extends TestCase
{
    private Kit $kit;

    private Dispatcher $dispatcher;

    private InMemoryDefinitionStore $definitions;

    private SetLevels $levels;

    #[Override]
    protected function setUp(): void
    {
        $definition = Kit::definition();
        $definition['sets']['crew']['levels'] = [[['kind' => 'points', 'code' => 'xp', 'amount' => 10]], [], [['kind' => 'badge', 'code' => 'crew-3']]];
        $definition['sets']['crew']['version'] = 2;
        $definition['sets']['empty'] = ['name' => 'Empty', 'levels' => [[]]];
        $this->kit = new Kit(FixedCatalog::fromArray($definition));
        $this->dispatcher = new Dispatcher();
        $this->definitions = new InMemoryDefinitionStore();
        $this->levels = new SetLevels($this->kit->collections, new Sets($this->definitions, new InMemoryCompletionStore(), $this->kit->clock, $this->dispatcher));
    }

    public function testTheSetsRedoneAtLevelsAreDefinedApartFromTheBadges(): void
    {
        $crew = $this->levels->definition('crew') ?? self::fail('Not defined.');

        self::assertSame(['collections.crew', 2, ['deckhand', 'pirate', 'captain'], []], [$crew->code, $crew->version, $crew->members, $crew->rewards]);
        self::assertSame([['level-1', 2], ['level-2', 3], ['level-3', 4]], array_map(static fn (Tier $tier): array => [$tier->code, $tier->level], $crew->tiers));
        self::assertSame([['kind' => 'points', 'reference' => 'xp', 'quantity' => 10]], $crew->tiers[0]->toArray()['rewards']);
        self::assertNull($this->levels->definition('ember'));
        self::assertNull($this->levels->definition('empty'));

        self::assertSame(1, $this->levels->define());
        self::assertSame(0, $this->levels->define());
        self::assertNotNull($this->definitions->latest('collections.crew'));
        self::assertNull($this->definitions->latest('collections.ember'));
    }

    public function testAMemberRedoesASetOneLevelAfterTheOtherGivingUpACopyOfEachItem(): void
    {
        $this->levels->define();
        $one = Kit::ref('member:1');
        $foil = $this->kit->collections->grant($one, 'deckhand', Source::Granted, 'k0', foil: true);
        $this->give($one, 'k1');
        $this->kit->clock->set('2026-11-07 13:00:00 UTC');
        $this->give($one, 'k2');
        self::assertSame(0, $this->levels->level($one, 'crew'));

        $progress = $this->levels->redo($one, 'crew', 1);

        self::assertSame(1, $this->levels->level($one, 'crew'));
        self::assertSame(['collections.crew member:1: ', 'collections.crew/level-1 member:1: points xp 10'], $this->dispatcher->told);
        self::assertCount(2, $progress->recorded);
        self::assertSame(['k0', 'k2-captain', 'k2-deckhand', 'k2-pirate'], $this->keys($one));

        $this->levels->redo($one, 'crew', 1);
        self::assertCount(4, $this->kit->collections->copiesOf($one));

        $this->levels->redo($one, 'crew', 2);
        self::assertSame(2, $this->levels->level($one, 'crew'));
        self::assertSame(['k0'], $this->keys($one));
        self::assertSame($foil->id, $this->kit->collections->copiesOf($one)[0]->id);
        self::assertSame(['collections.crew member:1: ', 'collections.crew/level-1 member:1: points xp 10', 'collections.crew/level-2 member:1: '], $this->dispatcher->told);
        self::assertTrue($this->levels->redo($one, 'crew', 2)->isComplete());
    }

    public function testAMemberMissingAnItemGivesUpNothing(): void
    {
        $this->levels->define();
        $one = Kit::ref('member:1');
        $this->kit->collections->grant($one, 'deckhand', Source::Granted, 'k1');
        $this->kit->collections->grant($one, 'pirate', Source::Granted, 'k2');

        try {
            $this->levels->redo($one, 'crew', 1);
            self::fail('Redone.');
        } catch (CollectionRefused $collectionRefused) {
            self::assertSame('Redoing "crew" gives up a copy of "captain", which "member:1" does not have.', $collectionRefused->getMessage());
        }

        self::assertCount(2, $this->kit->collections->copiesOf($one));
        self::assertSame(0, $this->levels->level($one, 'crew'));
    }

    public function testOnlyTheNextLevelIsRedone(): void
    {
        $this->levels->define();
        $one = Kit::ref('member:1');
        $this->give($one, 'k1');

        foreach ([0, 2, 4] as $level) {
            try {
                $this->levels->redo($one, 'crew', $level);
                self::fail('Redone.');
            } catch (CollectionRefused $refused) {
                self::assertSame(\sprintf('The next level of "crew" is 1, out of 3; %d is not.', $level), $refused->getMessage());
            }
        }

        self::assertCount(3, $this->kit->collections->copiesOf($one));
    }

    public function testNoLevelBeyondTheLast(): void
    {
        $this->levels->define();
        $one = Kit::ref('member:1');

        for ($level = 1; $level <= 4; ++$level) {
            $this->give($one, 'k'.$level);
        }

        for ($level = 1; $level <= 3; ++$level) {
            $this->levels->redo($one, 'crew', $level);
        }

        $this->expectException(CollectionRefused::class);
        $this->expectExceptionMessageIsOrContains('The next level of "crew" is 4, out of 3; 4 is not.');

        $this->levels->redo($one, 'crew', 4);
    }

    public function testASetNotRedoneAtLevelsIsRefused(): void
    {
        foreach (['ember', 'empty'] as $set) {
            try {
                $this->levels->redo(Kit::ref('member:1'), $set, 1);
                self::fail('Redone.');
            } catch (CollectionRefused $refused) {
                self::assertSame(\sprintf('The set "%s" is not redone at levels.', $set), $refused->getMessage());
            }
        }

        $this->expectException(NotFound::class);
        $this->levels->redo(Kit::ref('member:1'), 'nowhere', 1);
    }

    public function testASetNeverDefinedHasNoLevel(): void
    {
        $this->expectException(UnknownSet::class);

        $this->levels->level(Kit::ref('member:1'), 'crew');
    }

    public function testASetChangedWithoutANewVersionConflicts(): void
    {
        $this->levels->define();
        $definition = Kit::definition();
        $definition['sets']['crew']['levels'] = [[]];
        $definition['sets']['crew']['version'] = 2;
        $kit = new Kit(FixedCatalog::fromArray($definition));

        $this->expectException(DefinitionConflict::class);

        new SetLevels($kit->collections, new Sets($this->definitions, new InMemoryCompletionStore(), $kit->clock))->define();
    }

    public function testTheCodeOfASetInSetsIsPrefixed(): void
    {
        self::assertSame('collections.crew', SetLevels::code('crew'));
    }

    private function give(ResourceReference $member, string $key): void
    {
        foreach (['deckhand', 'pirate', 'captain'] as $item) {
            $this->kit->collections->grant($member, $item, Source::Granted, $key.'-'.$item);
        }
    }

    /**
     * @return list<string>
     */
    private function keys(ResourceReference $member): array
    {
        $keys = array_map(static fn (Copy $copy): string => $copy->key, $this->kit->collections->copiesOf($member));
        sort($keys);

        return $keys;
    }
}
