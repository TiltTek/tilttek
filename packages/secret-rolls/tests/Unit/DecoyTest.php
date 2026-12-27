<?php

declare(strict_types=1);

namespace Tilttek\SecretRolls\Tests\Unit;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tilttek\SecretRolls\Exception\InvalidSecretRoll;
use Tilttek\SecretRolls\HiddenRoll;
use Tilttek\SecretRolls\Journal\SceneJournal;
use Tilttek\SecretRolls\RollCommitment;
use Tilttek\SecretRolls\RollMode;
use Tilttek\SecretRolls\RollOpening;
use Tilttek\SecretRolls\RollVerifier;
use Tilttek\SecretRolls\SecretRolls;
use Tilttek\SecretRolls\Tests\Unit\Fixture\Table;

#[CoversClass(SecretRolls::class)]
#[CoversClass(RollOpening::class)]
#[CoversClass(HiddenRoll::class)]
final class DecoyTest extends TestCase
{
    /**
     * @return iterable<string, array{RollMode}>
     */
    public static function hiddenModes(): iterable
    {
        yield 'game master' => [RollMode::GameMaster];
        yield 'blind' => [RollMode::Blind];
        yield 'oneself' => [RollMode::SelfOnly];
    }

    #[DataProvider('hiddenModes')]
    public function testNothingPublishedBeforeTheRevealTellsADecoyFromARoll(RollMode $mode): void
    {
        $real = new Table();
        $fake = new Table();
        $real->rolls->roll('cave', '1d20+3', 'gm-1', 'Stealth', at: Table::at(), mode: $mode);
        $fake->rolls->decoy('cave', '1d20+3', 'gm-1', 'Stealth', at: Table::at(), mode: $mode);

        $roll = $real->published[0]->toArray();
        $decoy = $fake->published[0]->toArray();

        self::assertCount(1, $fake->published);
        self::assertNotSame($roll['commitment'], $decoy['commitment']);
        self::assertSame(\strlen($real->rolls->journal('cave')->toJson()), \strlen($fake->rolls->journal('cave')->toJson()));

        // The commitment and the hash over it are all that differs.
        unset($roll['commitment'], $roll['hash'], $decoy['commitment'], $decoy['hash']);
        self::assertSame($roll, $decoy);
    }

    public function testADecoyIsSaidToBeOneOnceRevealed(): void
    {
        $table = new Table();
        $roll = $table->rolls->roll('cave', '1d20', at: Table::at());
        $decoy = $table->rolls->decoy('cave', '1d20', at: Table::at());

        self::assertSame(RollMode::GameMaster, $decoy->mode);
        self::assertFalse($roll->opening->decoy);
        self::assertTrue($decoy->opening->decoy);
        self::assertNull($table->rolls->view($decoy->roll()));

        $table->rolls->closeRevealingAll('cave');
        $journal = SceneJournal::fromJson($table->rolls->journal('cave')->toJson());

        self::assertSame([], $journal->problems());
        self::assertFalse($journal->revealed()[$roll->roll()]->decoy);
        self::assertTrue($journal->revealed()[$decoy->roll()]->decoy);
    }

    public function testARollCannotBeRevealedAsADecoyNorADecoyAsARoll(): void
    {
        $table = new Table();
        $verifier = new RollVerifier();
        $roll = $table->rolls->roll('cave', '1d20')->opening;
        $decoy = $table->rolls->decoy('cave', '1d20')->opening;
        $disowned = [...$roll->toArray(), 'decoy' => true];
        $claimed = $decoy->toArray();
        unset($claimed['decoy']);

        self::assertTrue($verifier->verifyPublished($roll->toArray(), $roll->commitment()->hex));
        self::assertTrue($verifier->verifyPublished($decoy->toArray(), $decoy->commitment()->hex));
        self::assertFalse($verifier->verifyPublished($disowned, $roll->commitment()->hex));
        self::assertFalse($verifier->verifyPublished($claimed, $decoy->commitment()->hex));
    }

    public function testARollThatIsNoDecoyKeepsTheFormItHadBeforeTheDecoys(): void
    {
        $opening = new RollOpening(str_repeat('a', 32), 'cave', 1, '1d6', 'NegativeInfinity', str_repeat('b', 64), [['total' => 4]], null);

        self::assertSame(RollOpening::FIELDS, array_keys($opening->toArray()));
        self::assertSame(
            hash('sha256', '["tilttek-secret-rolls/1","'.str_repeat('a', 32).'","cave",1,"1d6","NegativeInfinity","'.str_repeat('b', 64).'",[{"total":4}],null]'),
            RollCommitment::of($opening)->hex,
        );
    }

    public function testAStoredDecoyReadsBackAsOne(): void
    {
        $decoy = new Table()->rolls->decoy('cave', '1d20', 'gm-1', at: Table::at());

        self::assertEquals($decoy, HiddenRoll::fromArray($decoy->toArray()));
    }

    public function testAnOpeningSaysItIsADecoyOrNothing(): void
    {
        $opening = new Table()->rolls->roll('cave', '1d20')->opening->toArray();

        $this->expectException(InvalidSecretRoll::class);
        $this->expectExceptionMessageIsOrContains('The decoy of an opening is true, or left out.');
        RollOpening::fromArray([...$opening, 'decoy' => false]);
    }

    public function testTheDecoyIsTheLastFieldOfAnOpening(): void
    {
        $opening = new Table()->rolls->roll('cave', '1d20')->opening->toArray();

        $this->expectException(InvalidSecretRoll::class);
        $this->expectExceptionMessageIsOrContains('in this order');
        RollOpening::fromArray(['decoy' => true, ...$opening]);
    }

    public function testAPublicDecoyIsRefused(): void
    {
        $table = new Table();

        try {
            $table->rolls->decoy('cave', '1d20', mode: RollMode::Public);
            self::fail('A public decoy was rolled.');
        } catch (InvalidSecretRoll $invalidSecretRoll) {
            self::assertStringContainsString('A decoy is hidden', $invalidSecretRoll->getMessage());
        }

        self::assertSame([], $table->published);
    }
}
