<?php

declare(strict_types=1);

namespace Tilttek\LootTables\Tests\Unit\Draw;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tilttek\Dice\Fairness\FairRoller;
use Tilttek\Dice\Fairness\Seed;
use Tilttek\LootTables\Draw\DrawSource;
use Tilttek\LootTables\Draw\LootDrawer;
use Tilttek\LootTables\Draw\PendingDraw;
use Tilttek\LootTables\Draw\RevealedDraw;
use Tilttek\LootTables\Exception\InvalidLoot;
use Tilttek\LootTables\LootBox;
use Tilttek\LootTables\Tests\Unit\Fixture\Loot;

#[CoversClass(LootDrawer::class)]
#[CoversClass(RevealedDraw::class)]
final class LootDrawerTest extends TestCase
{
    private const string SEED = '00112233445566778899aabbccddeeff00112233445566778899aabbccddeeff';

    public function testTheRevealRollsOneDiePerTableFromTheSeed(): void
    {
        $box = Loot::box([6, 6, 6, 6, 6, 6]);
        $pending = PendingDraw::restore(self::SEED);
        $drawer = new LootDrawer();
        $revealed = $drawer->reveal($box, $pending, 'order 12/line 1/unit 1');

        self::assertSame(DrawSource::Verifiable, $revealed->result->source);
        self::assertSame($box, $revealed->result->box);
        self::assertSame($revealed->roll->result->totals(), $revealed->result->faces());
        self::assertSame($pending->commitment()->hex, $revealed->roll->commitment->hex);
        self::assertSame($revealed->result->faces(), $drawer->reveal($box, $pending, 'order 12/line 1/unit 1')->result->faces());
        self::assertNotSame($revealed->result->faces(), $drawer->reveal($box, $pending, 'order 12/line 1/unit 2')->result->faces());
        self::assertSame([6, 5, 6, 4, 5, 4], $revealed->result->faces());
    }

    public function testTheBuyerGivesTheClientSeedAfterTheCommitmentIsShown(): void
    {
        $box = Loot::box([20, 8]);
        $drawer = new LootDrawer();
        $pending = PendingDraw::restore(self::SEED);
        $mine = $drawer->reveal($box, $pending, 'my lucky words');
        $theirs = $drawer->reveal($box, $pending, 'other words');

        self::assertSame('my lucky words', $mine->proof()['client_seed']);
        self::assertSame('other words', $theirs->proof()['client_seed']);
        self::assertNotSame($mine->result->faces(), $theirs->result->faces());
        self::assertTrue($drawer->verify($box, $mine->proof()));
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function refusedClientSeeds(): iterable
    {
        yield 'none' => [''];
        yield 'too long' => [str_repeat('a', 257)];
        yield 'not text' => ["\xff\xfe"];
    }

    #[DataProvider('refusedClientSeeds')]
    public function testAClientSeedIsOneToTwoHundredFiftySixBytes(string $clientSeed): void
    {
        self::assertSame(256, \strlen(new LootDrawer()->reveal(Loot::box([6]), PendingDraw::restore(self::SEED), str_repeat('a', 256))->proof()['client_seed']));
        self::assertSame('a', new LootDrawer()->reveal(Loot::box([6]), PendingDraw::restore(self::SEED), 'a')->proof()['client_seed']);

        $this->expectException(InvalidLoot::class);
        $this->expectExceptionMessageIsOrContains('A client seed is 1 to 256 bytes of UTF-8 text.');

        new LootDrawer()->reveal(Loot::box([6]), PendingDraw::restore(self::SEED), $clientSeed);
    }

    public function testTheProofIsWhatAnyoneVerifies(): void
    {
        $box = Loot::box([20, 8]);
        $drawer = new LootDrawer();
        $revealed = $drawer->reveal($box, PendingDraw::restore(self::SEED, 4), 'buyer');
        $proof = $revealed->proof();

        self::assertSame('box', $proof['box']);
        self::assertSame($box->fingerprint(), $proof['box_fingerprint']);
        self::assertSame('039db48e5fefcadd49ef357e599678e182e3d7dff6242d1082a01e10f4c54d42', $proof['box_fingerprint']);
        self::assertSame(PendingDraw::restore(self::SEED, 4)->commitmentTo($box), $proof['box_commitment']);
        self::assertSame([9, 7], $proof['faces']);
        self::assertSame([
            ['table' => 't1', 'face' => 9, 'entry' => 't1-9', 'name' => 'Item 9'],
            ['table' => 't2', 'face' => 7, 'entry' => 't2-7', 'name' => 'Item 7'],
        ], $proof['rewards']);
        self::assertSame(['box', 'box_fingerprint', 'box_commitment', 'faces', 'rewards', 'commitment', 'seed', 'client_seed', 'nonce', 'expression', 'rounding', 'result'], array_keys($proof));
        self::assertSame('212a7346387a3ee005f2de8ebcdae06fde52ffda33b6fe6f1b285b15795053bd', $proof['commitment']);
        self::assertSame(self::SEED, $proof['seed']);
        self::assertSame('buyer', $proof['client_seed']);
        self::assertSame(4, $proof['nonce']);
        self::assertSame('1d20, 1d8', $proof['expression']);
        self::assertSame('NegativeInfinity', $proof['rounding']);
        self::assertSame($revealed->roll->result->toArray(), $proof['result']);
        self::assertTrue($drawer->verify($box, $proof));
        $decoded = json_decode(json_encode($proof, \JSON_THROW_ON_ERROR), true, 512, \JSON_THROW_ON_ERROR);
        self::assertIsArray($decoded);
        self::assertTrue($drawer->verify($box, $decoded));
    }

    /**
     * @return iterable<string, array{string, mixed}>
     */
    public static function tampered(): iterable
    {
        yield 'another box' => ['box', 'other'];
        yield 'no box' => ['box', null];
        yield 'other faces' => ['faces', [1, 1]];
        yield 'no faces' => ['faces', null];
        yield 'another commitment' => ['commitment', str_repeat('0', 64)];
        yield 'a commitment that does not read' => ['commitment', 'not hex'];
        yield 'a commitment that is no text' => ['commitment', 12];
        yield 'another seed' => ['seed', str_repeat('1', 64)];
        yield 'a seed that does not read' => ['seed', 'not hex'];
        yield 'a seed that is no text' => ['seed', 12];
        yield 'another client seed' => ['client_seed', 'somebody else'];
        yield 'a client seed that is no text' => ['client_seed', 12];
        yield 'another nonce' => ['nonce', 5];
        yield 'a nonce that is no number' => ['nonce', '4'];
        yield 'another expression' => ['expression', '1d20, 1d6'];
        yield 'another rounding' => ['rounding', 'PositiveInfinity'];
        yield 'a result that is no list' => ['result', ['a' => []]];
        yield 'a result that is no array' => ['result', 'none'];
        yield 'another fingerprint' => ['box_fingerprint', str_repeat('0', 64)];
        yield 'no fingerprint' => ['box_fingerprint', null];
        yield 'another commitment to the box' => ['box_commitment', str_repeat('0', 64)];
        yield 'no commitment to the box' => ['box_commitment', null];
        yield 'other rewards' => ['rewards', [['table' => 't1', 'face' => 9, 'entry' => 't1-9', 'name' => 'A sword'], ['table' => 't2', 'face' => 7, 'entry' => 't2-7', 'name' => 'Item 7']]];
        yield 'rewards of other faces' => ['rewards', [['table' => 't1', 'face' => 1, 'entry' => 't1-1', 'name' => 'Item 1'], ['table' => 't2', 'face' => 7, 'entry' => 't2-7', 'name' => 'Item 7']]];
        yield 'one reward' => ['rewards', [['table' => 't1', 'face' => 9, 'entry' => 't1-9', 'name' => 'Item 9']]];
        yield 'no rewards' => ['rewards', null];
    }

    #[DataProvider('tampered')]
    public function testATamperedProofIsRefused(string $field, mixed $value): void
    {
        $box = Loot::box([20, 8]);
        $drawer = new LootDrawer();
        $proof = $drawer->reveal($box, PendingDraw::restore(self::SEED, 4), 'buyer')->proof();
        $proof[$field] = $value;

        self::assertFalse($drawer->verify($box, $proof));
    }

    public function testAResultRolledAgainDiffers(): void
    {
        $box = Loot::box([20, 8]);
        $drawer = new LootDrawer();
        $proof = $drawer->reveal($box, PendingDraw::restore(self::SEED, 4), 'buyer')->proof();
        $other = $drawer->reveal($box, PendingDraw::restore(self::SEED, 5), 'buyer')->proof();
        $proof['result'] = $other['result'];
        $proof['faces'] = $other['faces'];

        self::assertFalse($drawer->verify($box, $proof));
    }

    public function testAProofOfAnotherBoxOfTheSameKey(): void
    {
        $drawer = new LootDrawer();
        $proof = $drawer->reveal(Loot::box([20, 8]), PendingDraw::restore(self::SEED), 'buyer')->proof();

        self::assertFalse($drawer->verify(Loot::box([20, 6]), $proof));
        self::assertFalse($drawer->verify(Loot::box([20, 8], 'other'), $proof));
    }

    public function testAProofOfAnotherVersionOfTheBoxIsRefused(): void
    {
        $box = Loot::box([20, 8]);
        $drawer = new LootDrawer();
        $proof = $drawer->reveal($box, PendingDraw::restore(self::SEED, 4), 'buyer')->proof();
        $renamed = new LootBox('box', 'The box', [Loot::table('t1', 20, 'Cheap item'), Loot::table('t2', 8)]);
        $redrawn = $drawer->reveal($renamed, PendingDraw::restore(self::SEED, 4), 'buyer')->proof();

        self::assertSame($proof['faces'], $redrawn['faces']);
        self::assertSame($proof['commitment'], $redrawn['commitment']);
        self::assertFalse($drawer->verify($renamed, $proof));
        self::assertFalse($drawer->verify($box, $redrawn));
        self::assertNotSame($proof['box_commitment'], $redrawn['box_commitment']);

        // A proof rewritten for the other version, its fingerprint and rewards with it, still names the commitment to
        // the first version, which the buyer was shown.
        $forged = [...$proof, 'box_fingerprint' => $renamed->fingerprint(), 'rewards' => $redrawn['rewards']];
        self::assertFalse($drawer->verify($renamed, $forged));
    }

    public function testFacesThatAreNotThoseOfARollAreRefused(): void
    {
        $box = Loot::box([20, 8]);
        $drawer = new LootDrawer();
        $proof = $drawer->reveal($box, PendingDraw::restore(self::SEED, 4), 'buyer')->proof();
        $proof['result'][1]['total'] = null;
        $proof['faces'] = [9, null];

        self::assertFalse($drawer->verify($box, $proof));

        $proof['result'] = [['total' => 9], ['total' => 9]];
        $proof['faces'] = [9, 9];

        self::assertFalse($drawer->verify($box, $proof));
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function clientSeedsARevealRefuses(): iterable
    {
        yield 'empty' => [''];
        yield 'longer than 256 bytes' => [str_repeat('b', 257)];
        yield 'not UTF-8' => ["\xff\xfe"];
    }

    /**
     * A proof whose roll was made with a client seed the reveal refuses — none at all, or one too long — is no honest
     * draw of the box, even when the roll matches it: the proof is checked as the reveal checks the seed, before any
     * roll is made again.
     */
    #[DataProvider('clientSeedsARevealRefuses')]
    public function testAProofWithAClientSeedTheRevealRefusesIsFalse(string $clientSeed): void
    {
        $box = Loot::box([20, 8]);
        $drawer = new LootDrawer();
        $proof = $drawer->reveal($box, PendingDraw::restore(self::SEED, 4), 'buyer')->proof();
        $seed = Seed::fromHex(self::SEED);
        $roll = new FairRoller()->roll($box->pool(), $seed, \strlen($clientSeed) <= 256 ? $clientSeed : 'too long to roll with', 4);
        $proof['client_seed'] = $clientSeed;
        $proof['result'] = $roll->result->toArray();
        $proof['faces'] = array_column($proof['result'], 'total');

        self::assertFalse($drawer->verify($box, $proof));
    }

    public function testAHugeProofIsRefusedWithoutBeingCopied(): void
    {
        $box = Loot::box([20, 8]);
        $drawer = new LootDrawer();
        $proof = $drawer->reveal($box, PendingDraw::restore(self::SEED, 4), 'buyer')->proof();

        $commitment = str_repeat('a', 10_000_000);

        foreach (['result' => array_fill(0, 1_000_000, ['total' => 9]), 'commitment' => $commitment] as $field => $value) {
            memory_reset_peak_usage();
            $before = memory_get_usage();

            self::assertFalse($drawer->verify($box, [...$proof, $field => $value]));
            self::assertLessThan(5_000_000, memory_get_peak_usage() - $before, $field);
        }
    }

    public function testABoxOfOneTableOrOfTenIsVerified(): void
    {
        $drawer = new LootDrawer();

        foreach ([1, 10] as $tables) {
            $box = Loot::box(array_fill(0, $tables, 6));
            $proof = $drawer->reveal($box, PendingDraw::restore(self::SEED, 4), 'buyer')->proof();
            self::assertTrue($drawer->verify($box, $proof));

            $proof['result'][] = $proof['result'][0];
            self::assertFalse($drawer->verify($box, $proof));
        }
    }

    public function testAClientSeedOfTwoHundredFiftySixBytesIsVerified(): void
    {
        $box = Loot::box([20, 8]);
        $drawer = new LootDrawer();
        $proof = $drawer->reveal($box, PendingDraw::restore(self::SEED, 4), str_repeat('é', 128))->proof();

        self::assertTrue($drawer->verify($box, $proof));
    }
}
