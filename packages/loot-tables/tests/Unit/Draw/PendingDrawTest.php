<?php

declare(strict_types=1);

namespace Tilttek\LootTables\Tests\Unit\Draw;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Random\Engine\Xoshiro256StarStar;
use Random\Randomizer;
use Tilttek\LootTables\Draw\PendingDraw;
use Tilttek\LootTables\Exception\InvalidLoot;
use Tilttek\LootTables\LootBox;
use Tilttek\LootTables\Tests\Unit\Fixture\Loot;

#[CoversClass(PendingDraw::class)]
#[CoversClass(InvalidLoot::class)]
final class PendingDrawTest extends TestCase
{
    private const string SEED = '00112233445566778899aabbccddeeff00112233445566778899aabbccddeeff';

    public function testANewDrawHasASeedOfItsOwnAndItsCommitment(): void
    {
        $pending = PendingDraw::open(new Randomizer(new Xoshiro256StarStar(7)), 3);
        $other = PendingDraw::open(new Randomizer(new Xoshiro256StarStar(8)));

        self::assertSame(3, $pending->nonce);
        self::assertSame($pending->seed->commitment(3)->hex, $pending->commitment()->hex);
        self::assertNotSame($pending->seed->commitment()->hex, $pending->commitment()->hex);
        self::assertNotSame($pending->seed->hex(), $other->seed->hex());
        self::assertSame(0, $other->nonce);
    }

    public function testADrawRestoredFromItsSeed(): void
    {
        $pending = PendingDraw::restore(self::SEED, 2);

        self::assertSame(self::SEED, $pending->seed->hex());
        self::assertSame('90fdb6ddab5915541d7fa08cf17d619acbd9dce7ec1bcbc098deaf6684ad9add', $pending->commitment()->hex);
        self::assertSame(2, $pending->nonce);
        self::assertSame(0, PendingDraw::restore(self::SEED)->nonce);
    }

    public function testTheCommitmentToABoxBindsTheVersionOfTheBox(): void
    {
        $pending = PendingDraw::restore(self::SEED, 4);
        $box = Loot::box([20, 8]);
        $commitment = $pending->commitmentTo($box);

        self::assertSame('07f006fcefd1b12c094cf57c65e2b9d1ea6a02345b66bea8ae0eed05872e083d', $commitment);
        self::assertSame(hash('sha256', "tilttek/loot-tables draw v1\n".$pending->commitment()->hex."\n".$box->fingerprint()), $commitment);
        self::assertSame($commitment, PendingDraw::boxCommitment($pending->commitment()->hex, $box->fingerprint()));
        self::assertNotSame($commitment, $pending->commitmentTo(Loot::box([20, 8], 'other')));
        self::assertNotSame($commitment, $pending->commitmentTo(new LootBox('box', 'The box', [Loot::table('t1', 20, 'Other'), Loot::table('t2', 8)])));
        self::assertNotSame($commitment, PendingDraw::restore(self::SEED, 5)->commitmentTo($box));
    }

    public function testASeedThatDoesNotRead(): void
    {
        $this->expectException(InvalidLoot::class);
        $this->expectExceptionMessageIsOrContains('A seed is 64 lower-case hexadecimal digits.');

        PendingDraw::restore('not a seed');
    }

    public function testAClientSeedIsOneToTwoHundredFiftySixBytes(): void
    {
        self::assertSame('a', PendingDraw::clientSeed('a'));
        self::assertSame(str_repeat('a', 256), PendingDraw::clientSeed(str_repeat('a', 256)));

        $this->expectException(InvalidLoot::class);
        $this->expectExceptionMessageIsOrContains('A client seed is 1 to 256 bytes of UTF-8 text.');

        PendingDraw::clientSeed(str_repeat('a', 257));
    }

    public function testAClientSeedIsText(): void
    {
        self::assertSame('dé', PendingDraw::clientSeed('dé'));

        $this->expectException(InvalidLoot::class);
        $this->expectExceptionMessageIsOrContains('A client seed is 1 to 256 bytes of UTF-8 text.');

        PendingDraw::clientSeed("\xff");
    }

    public function testAnEmptyClientSeed(): void
    {
        $this->expectException(InvalidLoot::class);
        $this->expectExceptionMessageIsOrContains('A client seed is 1 to 256 bytes of UTF-8 text.');

        PendingDraw::clientSeed('');
    }

    public function testANegativeNonce(): void
    {
        $this->expectException(InvalidLoot::class);
        $this->expectExceptionMessageIsOrContains('The nonce of a draw is 0 or more; -1 is not.');

        PendingDraw::open(new Randomizer(new Xoshiro256StarStar(7)), -1);
    }
}
