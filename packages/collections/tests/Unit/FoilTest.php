<?php

declare(strict_types=1);

namespace Tilttek\Collections\Tests\Unit;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Random\Engine\Xoshiro256StarStar;
use Random\Randomizer;
use Tilttek\Collections\Collections;
use Tilttek\Collections\Copy;
use Tilttek\Collections\CopyMove;
use Tilttek\Collections\Exception\CollectionRefused;
use Tilttek\Collections\FixedCatalog;
use Tilttek\Collections\Holding;
use Tilttek\Collections\Pack\PackOpening;
use Tilttek\Collections\Pack\Packs;
use Tilttek\Collections\SetCompleted;
use Tilttek\Collections\Source;
use Tilttek\Collections\Tests\Unit\Fixture\FixedSeeds;
use Tilttek\Collections\Tests\Unit\Fixture\Kit;
use Tilttek\Collections\Tests\Unit\Fixture\RacingCopyStore;

/**
 * The foil variant: a rare copy that counts as its item, and towards a foil set worth rewards of its own.
 */
#[CoversClass(Collections::class)]
#[CoversClass(Packs::class)]
#[CoversClass(SetCompleted::class)]
final class FoilTest extends TestCase
{
    public function testAFoilCopyCountsAsItsItemAndTowardsTheFoilSet(): void
    {
        $kit = $this->kit();
        $one = Kit::ref('member:1');

        $kit->collections->grant($one, 'deckhand', Source::Granted, 'k1', foil: true);
        $kit->collections->grant($one, 'pirate', Source::Granted, 'k2', foil: true);
        $kit->collections->grant($one, 'captain', Source::Granted, 'k3');

        self::assertSame([
            'granted deckhand to member:1',
            'granted pirate to member:1',
            'granted captain to member:1',
            'completed crew by member:1 at 2026-11-07 12:00: points xp 50, badge full-crew 1',
        ], $kit->recorder->events());

        $kit->collections->grant($one, 'captain', Source::Granted, 'k4', foil: true);
        $kit->collections->grant($one, 'captain', Source::Granted, 'k5', foil: true);

        self::assertSame([
            'granted deckhand to member:1',
            'granted pirate to member:1',
            'granted captain to member:1',
            'completed crew by member:1 at 2026-11-07 12:00: points xp 50, badge full-crew 1',
            'granted captain to member:1',
            'completed crew foil by member:1 at 2026-11-07 12:00: badge shiny-crew 1',
            'granted captain to member:1',
        ], $kit->recorder->events());

        $album = $kit->collections->album($one);
        $captain = array_find($album->holdings, static fn (Holding $holding): bool => 'captain' === $holding->item->code) ?? self::fail('No captain.');
        self::assertSame([3, 2], [$captain->count, $captain->foils]);
        $crew = $album->set('crew') ?? self::fail('No crew.');
        self::assertSame([true, true], [$crew->completedOnce, $crew->foilCompletedOnce]);
        $ember = $album->set('ember') ?? self::fail('No ember.');
        self::assertSame([false, false], [$ember->completedOnce, $ember->foilCompletedOnce]);
    }

    public function testAFoilCopyReceivedInATradeCompletesTheFoilSet(): void
    {
        $kit = $this->kit();
        $one = Kit::ref('member:1');
        $two = Kit::ref('member:2');
        $kit->collections->grant($one, 'deckhand', Source::Granted, 'k1', foil: true);
        $kit->collections->grant($one, 'pirate', Source::Granted, 'k2', foil: true);

        $foil = $kit->collections->grant($two, 'captain', Source::Granted, 'k3', foil: true);

        $kit->collections->move([new CopyMove($foil->id, $two, $one)]);

        self::assertTrue($kit->collections->copy($foil->id)->foil);
        self::assertContains('completed crew foil by member:1 at 2026-11-07 12:00: badge shiny-crew 1', $kit->recorder->events());
    }

    public function testAPackPublishesItsFoilChanceAndDrawsItApartFromItsItems(): void
    {
        $shiny = $this->kit(new FixedSeeds([str_repeat('a', 16)]));
        $dull = $this->kit(new FixedSeeds([str_repeat('a', 16)]));
        $one = Kit::ref('member:1');

        self::assertSame(0.25, $shiny->packs->foilChance('shiny'));
        self::assertSame(0.0, $shiny->packs->foilChance('booster'));

        $opened = $shiny->packs->open($shiny->packs->commit($one, 'shiny', 'shop:1'), 'mine');
        $plain = $dull->packs->open($dull->packs->commit($one, 'twin', 'shop:1'), 'mine');

        self::assertSame($plain->items, $opened->items);
        self::assertTrue($shiny->packs->verify($opened));

        $foils = $shiny->packs->foils($opened);
        self::assertCount(20, $foils);
        self::assertContains(true, $foils);
        self::assertContains(false, $foils);
        self::assertSame($foils, array_map(static fn (string $id): bool => $shiny->collections->copy($id)->foil, $opened->copies));
        self::assertSame(array_fill(0, 20, false), $dull->packs->foils($plain));
        self::assertSame([false], array_unique(array_map(static fn (Copy $copy): bool => $copy->foil, $dull->collections->copiesOf($one))));
    }

    public function testTheFoilDrawFollowsThePublishedChance(): void
    {
        $kit = $this->kit();
        $one = Kit::ref('member:1');
        $foils = 0;

        for ($opening = 1; $opening <= 40; ++$opening) {
            $foils += \count(array_filter($kit->packs->foils($kit->packs->open($kit->packs->commit($one, 'shiny', 'shop:'.$opening), 'mine'))));
        }

        // 800 copies at one chance in four: 200 expected, the bounds about five standard deviations away.
        self::assertGreaterThan(140, $foils);
        self::assertLessThan(260, $foils);
    }

    public function testTheFoilsOfAnOpeningAreReplayedFromItsSeeds(): void
    {
        $kit = $this->kit();
        $opened = $kit->packs->open($kit->packs->commit(Kit::ref('member:1'), 'shiny', 'shop:1'), 'mine');
        $again = $this->kit()->packs->foils($opened);

        self::assertSame($kit->packs->foils($opened), $again);
        $otherKey = new PackOpening('shop:2', $opened->member, $opened->pack, $opened->seed, $opened->commitment, $opened->clientSeed, $opened->items, [], $opened->openedAt);
        self::assertNotSame($again, $kit->packs->foils($otherKey));
    }

    private function kit(FixedSeeds $seeds = new FixedSeeds()): Kit
    {
        $definition = Kit::definition();
        $definition['sets']['crew']['foil_rewards'] = [['kind' => 'badge', 'code' => 'shiny-crew']];
        $definition['packs']['shiny'] = ['name' => 'Shiny', 'size' => 20, 'sets' => ['crew'], 'foil_chance' => 2500];
        $definition['packs']['twin'] = ['name' => 'Twin', 'size' => 20, 'sets' => ['crew']];

        return new Kit(FixedCatalog::fromArray($definition), seeds: $seeds);
    }

    public function testAPlainCompletionLeavesTheFoilSetToComplete(): void
    {
        $kit = $this->kit();
        $one = Kit::ref('member:1');
        $kit->collections->grant($one, 'deckhand', Source::Granted, 'k1', foil: true);
        $kit->collections->grant($one, 'pirate', Source::Granted, 'k2');
        $kit->collections->grant($one, 'captain', Source::Granted, 'k3');

        $album = $kit->collections->album($one);
        $crew = $album->set('crew') ?? self::fail('No crew.');
        self::assertSame([true, false], [$crew->completedOnce, $crew->foilCompletedOnce]);
        $pirate = array_find($album->holdings, static fn (Holding $holding): bool => 'pirate' === $holding->item->code) ?? self::fail('No pirate.');
        $medal = array_find($album->holdings, static fn (Holding $holding): bool => 'medal' === $holding->item->code) ?? self::fail('No medal.');
        self::assertSame([1, 0, 0, 0], [$pirate->count, $pirate->foils, $medal->count, $medal->foils]);
    }

    public function testCopiesAreConsumedAllOrNone(): void
    {
        $kit = $this->kit();
        $one = Kit::ref('member:1');
        $mine = $kit->collections->grant($one, 'deckhand', Source::Granted, 'k1');
        $theirs = $kit->collections->grant(Kit::ref('member:2'), 'pirate', Source::Granted, 'k2');

        foreach ([[$mine->id, $theirs->id], [$mine->id, 'nowhere']] as $copies) {
            try {
                $kit->collections->consume($one, $copies);
                self::fail('Consumed.');
            } catch (CollectionRefused $refused) {
                self::assertSame(\sprintf('The copy "%s" does not belong to "member:1".', $copies[1]), $refused->getMessage());
            }
        }

        self::assertCount(1, $kit->collections->copiesOf($one));
        $kit->collections->consume($one, [$mine->id]);
        self::assertSame([], $kit->collections->copiesOf($one));
    }

    public function testACopyThatChangedHandsMeanwhileIsRefused(): void
    {
        $kit = $this->kit();
        $one = Kit::ref('member:1');
        $collections = new Collections($kit->catalog, new RacingCopyStore(), $kit->completions, $kit->clock);
        $copy = $collections->grant($one, 'deckhand', Source::Granted, 'k1');

        $this->expectException(CollectionRefused::class);
        $this->expectExceptionMessageIsOrContains(\sprintf('The copy "%s" changed hands meanwhile.', $copy->id));

        $collections->consume($one, [$copy->id]);
    }

    public function testTheFoilsOfAnOpeningAreTheDocumentedDraw(): void
    {
        $seed = str_repeat('b', 16);
        $draws = [];
        $randomizer = new Randomizer(new Xoshiro256StarStar(hash_hmac('sha256', "mine\nshop:1\nfoil", $seed, true)));

        for ($place = 0; $place < 20; ++$place) {
            $draws[] = $randomizer->getInt(1, 10_000);
        }

        $definition = Kit::definition();
        $definition['packs']['shiny'] = ['name' => 'Shiny', 'size' => 20, 'sets' => ['crew'], 'foil_chance' => $draws[0]];
        $kit = new Kit(FixedCatalog::fromArray($definition), seeds: new FixedSeeds([$seed]));
        $opened = $kit->packs->open($kit->packs->commit(Kit::ref('member:1'), 'shiny', 'shop:1'), 'mine');

        self::assertSame(array_map(static fn (int $draw): bool => $draw <= $draws[0], $draws), $kit->packs->foils($opened));
        self::assertTrue($kit->packs->foils($opened)[0]);
    }
}
