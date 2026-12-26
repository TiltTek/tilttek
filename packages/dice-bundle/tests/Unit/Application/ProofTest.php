<?php

declare(strict_types=1);

namespace Tilttek\DiceBundle\Tests\Unit\Application;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tilttek\Dice\Fairness\Commitment;
use Tilttek\Dice\Fairness\Seed;
use Tilttek\DiceBundle\Application\Exception\InvalidProof;
use Tilttek\DiceBundle\Application\Proof;
use Tilttek\DiceBundle\Application\ProofKind;
use Tilttek\DiceBundle\Tests\Unit\Fixture\Dice;
use Tilttek\DiceBundle\Tests\Unit\Fixture\ScriptedEngine;

#[CoversClass(Proof::class)]
#[CoversClass(ProofKind::class)]
#[CoversClass(InvalidProof::class)]
final class ProofTest extends TestCase
{
    private const string SEED = '000102030405060708090a0b0c0d0e0f101112131415161718191a1b1c1d1e1f';

    public function testARollOfDiceShowsItsCommitmentItsSeedAndItsTotals(): void
    {
        $dice = Dice::rolls(ScriptedEngine::randomizer());
        $seed = Seed::fromHex(self::SEED);
        $roll = $dice->rollVerifiable('1d20+2, 3d6', $seed, 'player-seed', 4)->toArray();
        $verified = $dice->verify(Commitment::fromHex($roll['commitment']), $seed, 'player-seed', 4, $roll['expression'], $roll['result']);

        $proof = Proof::ofRoll($roll, $verified);

        self::assertSame(ProofKind::Roll, $proof->kind);
        self::assertTrue($proof->verified);
        self::assertSame('1d20+2, 3d6', $proof->expression);
        self::assertSame([['label' => 'Commitment', 'value' => $roll['commitment']]], $proof->published);
        self::assertSame([
            ['label' => 'Seed', 'value' => self::SEED],
            ['label' => 'Client seed', 'value' => 'player-seed'],
            ['label' => 'Nonce', 'value' => '4'],
            ['label' => 'Rounding', 'value' => 'NegativeInfinity'],
        ], $proof->revealed);
        self::assertSame(['1d20+2', '3d6'], array_column($proof->outcome, 'label'));
        self::assertSame(array_column($roll['result'], 'total'), array_map(intval(...), array_column($proof->outcome, 'value')));
    }

    public function testAHiddenRollRevealedShowsItsOpening(): void
    {
        $opening = self::opening();
        $proof = Proof::ofSecretRoll($opening, str_repeat('c', 64), false);

        self::assertSame(ProofKind::SecretRoll, $proof->kind);
        self::assertFalse($proof->verified);
        self::assertSame([['label' => 'Commitment', 'value' => str_repeat('c', 64)]], $proof->published);
        self::assertSame([
            ['label' => 'Seed', 'value' => self::SEED],
            ['label' => 'Roll', 'value' => str_repeat('a', 32)],
            ['label' => 'Scene', 'value' => 'cave'],
            ['label' => 'Position', 'value' => '3'],
            ['label' => 'Rounding', 'value' => 'NegativeInfinity'],
            ['label' => 'Context', 'value' => 'Is the floor trapped?'],
        ], $proof->revealed);
        self::assertSame([['label' => '1d20', 'value' => '17'], ['label' => '1d{weather}', 'value' => 'Rain, Wind'], ['label' => '1d{coin}', 'value' => 'Heads'], ['label' => '1d{n}', 'value' => '7']], $proof->outcome);
        self::assertNotContains('Context', array_column(Proof::ofSecretRoll(['context' => null] + $opening, str_repeat('c', 64), true)->revealed, 'label'));
    }

    public function testAHiddenRollRevealedAsADecoySaysSo(): void
    {
        $proof = Proof::ofSecretRoll([...self::opening(), 'decoy' => true], str_repeat('c', 64), true);

        self::assertSame(['label' => 'Decoy', 'value' => 'true'], array_last($proof->revealed));
    }

    public function testALootDrawRevealedShowsItsBoxAndItsRewards(): void
    {
        $proof = Proof::ofLootDraw(self::draw(), true);

        self::assertSame(ProofKind::LootDraw, $proof->kind);
        self::assertSame('1d100, 1d6', $proof->expression);
        self::assertSame([['label' => 'Box commitment', 'value' => str_repeat('b', 64)], ['label' => 'Commitment', 'value' => str_repeat('c', 64)]], $proof->published);
        self::assertSame(['Box', 'Box fingerprint', 'Seed', 'Client seed', 'Nonce', 'Rounding'], array_column($proof->revealed, 'label'));
        self::assertSame(['chest', str_repeat('f', 64), self::SEED, 'buyer', '0', 'NegativeInfinity'], array_column($proof->revealed, 'value'));
        self::assertSame([['label' => 'gold', 'value' => 'A pile of coins (42)'], ['label' => 'gems', 'value' => 'Ruby (5)']], $proof->outcome);
    }

    public function testTheOutcomeIsAListWhateverTheKeysOfWhatWasPublished(): void
    {
        $draw = [
            'rewards' => ['first' => ['table' => 'gold', 'face' => 42, 'entry' => 'coins', 'name' => 'A pile of coins']],
            'result' => ['first' => ['expression' => '1d100', 'total' => 42]],
        ] + self::draw();

        self::assertSame([['label' => 'gold', 'value' => 'A pile of coins (42)']], Proof::ofLootDraw($draw, true)->outcome);
        self::assertSame([['label' => '1d100', 'value' => '42']], Proof::ofRoll($draw, true)->outcome);
    }

    /**
     * @return iterable<string, array{callable(): Proof, string}>
     */
    public static function badProofs(): iterable
    {
        $roll = ['commitment' => str_repeat('c', 64), 'seed' => self::SEED, 'client_seed' => '', 'nonce' => 0, 'expression' => '1d6', 'rounding' => 'NegativeInfinity', 'result' => [['expression' => '1d6', 'total' => 4]]];

        yield 'a roll without commitment' => [static fn (): Proof => Proof::ofRoll(['commitment' => 1] + $roll, true), '"commitment"'];
        yield 'a roll with a nonce in text' => [static fn (): Proof => Proof::ofRoll(['nonce' => '0'] + $roll, true), '"nonce"'];
        yield 'a roll without result' => [static fn (): Proof => Proof::ofRoll(['result' => []] + $roll, true), '"result"'];
        yield 'a roll with a result in text' => [static fn (): Proof => Proof::ofRoll(['result' => '4'] + $roll, true), '"result"'];
        yield 'a result that is not a list of objects' => [static fn (): Proof => Proof::ofRoll(['result' => [4]] + $roll, true), '"result"'];
        yield 'a result without expression' => [static fn (): Proof => Proof::ofRoll(['result' => [['total' => 4]]] + $roll, true), '"expression"'];
        yield 'a result without total nor output' => [static fn (): Proof => Proof::ofRoll(['result' => [['expression' => '1d6', 'total' => null]]] + $roll, true), '"output"'];
        yield 'an output of objects' => [static fn (): Proof => Proof::ofRoll(['result' => [['expression' => '1d6', 'total' => null, 'output' => [['a']]]]] + $roll, true), '"output"'];
        yield 'an output keyed by name' => [static fn (): Proof => Proof::ofRoll(['result' => [['expression' => '1d6', 'total' => null, 'output' => ['a' => 'b']]]] + $roll, true), '"output"'];
        yield 'an opening without position' => [static fn (): Proof => Proof::ofSecretRoll(['position' => null] + self::opening(), str_repeat('c', 64), true), '"position"'];
        yield 'an opening without roll' => [static fn (): Proof => Proof::ofSecretRoll(['roll' => null] + self::opening(), str_repeat('c', 64), true), '"roll"'];
        yield 'a draw without rewards' => [static fn (): Proof => Proof::ofLootDraw(['rewards' => []] + self::draw(), true), '"rewards"'];
        yield 'a draw with rewards in text' => [static fn (): Proof => Proof::ofLootDraw(['rewards' => 'gold'] + self::draw(), true), '"rewards"'];
        yield 'a draw with a reward in text' => [static fn (): Proof => Proof::ofLootDraw(['rewards' => ['gold']] + self::draw(), true), '"rewards"'];
        yield 'a reward without face' => [static fn (): Proof => Proof::ofLootDraw(['rewards' => [['table' => 'gold', 'face' => '4', 'entry' => 'coins', 'name' => 'Coins']]] + self::draw(), true), '"face"'];
        yield 'a draw without box commitment' => [static fn (): Proof => Proof::ofLootDraw(['box_commitment' => null] + self::draw(), true), '"box_commitment"'];
    }

    /**
     * @param callable(): Proof $proof
     */
    #[DataProvider('badProofs')]
    public function testAProofThatDoesNotReadIsRefused(callable $proof, string $field): void
    {
        $this->expectException(InvalidProof::class);
        $this->expectExceptionMessageIsOrContains(\sprintf('The proof holds no %s of the expected type.', $field));

        $proof();
    }

    public function testEachKindSaysHowToCheckItAlone(): void
    {
        self::assertStringContainsString('"'.Commitment::FORMAT.'"', ProofKind::Roll->recipe());
        self::assertStringContainsString('["tilttek-secret-rolls/1", roll, scene, position, expression, rounding, seed, result, context]', ProofKind::SecretRoll->recipe());
        self::assertStringContainsString('"tilttek/loot-tables draw v1"', ProofKind::LootDraw->recipe());
    }

    /**
     * @return array<string, mixed>
     */
    private static function opening(): array
    {
        return [
            'roll' => str_repeat('a', 32),
            'scene' => 'cave',
            'position' => 3,
            'expression' => '1d20, 1d{weather}, 1d{coin}, 1d{n}',
            'rounding' => 'NegativeInfinity',
            'seed' => self::SEED,
            'result' => [
                ['expression' => '1d20', 'total' => 17, 'output' => 17],
                ['expression' => '1d{weather}', 'total' => null, 'output' => ['Rain', 'Wind']],
                ['expression' => '1d{coin}', 'total' => null, 'output' => 'Heads'],
                ['expression' => '1d{n}', 'total' => null, 'output' => 7],
            ],
            'context' => 'Is the floor trapped?',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private static function draw(): array
    {
        return [
            'box' => 'chest',
            'box_fingerprint' => str_repeat('f', 64),
            'box_commitment' => str_repeat('b', 64),
            'faces' => [42, 5],
            'rewards' => [['table' => 'gold', 'face' => 42, 'entry' => 'coins', 'name' => 'A pile of coins'], ['table' => 'gems', 'face' => 5, 'entry' => 'ruby', 'name' => 'Ruby']],
            'commitment' => str_repeat('c', 64),
            'seed' => self::SEED,
            'client_seed' => 'buyer',
            'nonce' => 0,
            'expression' => '1d100, 1d6',
            'rounding' => 'NegativeInfinity',
            'result' => [['expression' => '1d100', 'total' => 42], ['expression' => '1d6', 'total' => 5]],
        ];
    }
}
