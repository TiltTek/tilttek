<?php

declare(strict_types=1);

namespace Tilttek\DiceBundle\Application;

use Tilttek\Dice\Result\Outputs;
use Tilttek\DiceBundle\Application\Exception\InvalidProof;

/**
 * The proof page of a roll, the same for the rolls of `tilttek/dice`, the hidden rolls of `tilttek/secret-rolls` and
 * the draws of `tilttek/loot-tables`: what was published before the roll, what was revealed after, the outcome, the
 * verdict and how to check it alone.
 *
 * Each factory reads what its library publishes, as plain values, so that the bundle needs neither library. The verdict
 * is the caller's, given by the verifier of that library — `DiceRolls::verify()`, `RollVerifier::verifyPublished()`,
 * `LootDrawer::verify()` —: the page shows it, and gives the player what to compute it again.
 */
final readonly class Proof
{
    /**
     * @param list<array{label: string, value: string}> $published what was published before the roll
     * @param list<array{label: string, value: string}> $revealed  what the reveal published
     * @param list<array{label: string, value: string}> $outcome   what the roll gave
     */
    private function __construct(
        public ProofKind $kind,
        public bool $verified,
        public string $expression,
        public array $published,
        public array $revealed,
        public array $outcome,
    ) {
    }

    /**
     * A verifiable roll of `tilttek/dice`, as `VerifiableRoll::toArray()` writes it.
     *
     * @param array<array-key, mixed> $roll
     *
     * @throws InvalidProof when the roll does not read as one
     */
    public static function ofRoll(array $roll, bool $verified): self
    {
        return new self(ProofKind::Roll, $verified, self::text($roll, 'expression'), [
            self::row('Commitment', self::text($roll, 'commitment')),
        ], [
            self::row('Seed', self::text($roll, 'seed')),
            self::row('Client seed', self::text($roll, 'client_seed')),
            self::row('Nonce', \sprintf('%d', self::integer($roll, 'nonce'))),
            self::row('Rounding', self::text($roll, 'rounding')),
        ], self::totals($roll));
    }

    /**
     * A hidden roll of `tilttek/secret-rolls` revealed: its opening, as `RollOpening::toArray()` writes it, and the
     * commitment the journal published when the roll was made.
     *
     * @param array<array-key, mixed> $opening
     *
     * @throws InvalidProof when the opening does not read as one
     */
    public static function ofSecretRoll(array $opening, string $commitment, bool $verified): self
    {
        $context = $opening['context'] ?? null;

        return new self(ProofKind::SecretRoll, $verified, self::text($opening, 'expression'), [
            self::row('Commitment', $commitment),
        ], [
            self::row('Seed', self::text($opening, 'seed')),
            self::row('Roll', self::text($opening, 'roll')),
            self::row('Scene', self::text($opening, 'scene')),
            self::row('Position', \sprintf('%d', self::integer($opening, 'position'))),
            self::row('Rounding', self::text($opening, 'rounding')),
            ...(\is_string($context) ? [self::row('Context', $context)] : []),
            ...(true === ($opening['decoy'] ?? null) ? [self::row('Decoy', 'true')] : []),
        ], self::totals($opening));
    }

    /**
     * A draw of `tilttek/loot-tables` revealed, as `RevealedDraw::proof()` writes it.
     *
     * @param array<array-key, mixed> $proof
     *
     * @throws InvalidProof when the proof does not read as one
     */
    public static function ofLootDraw(array $proof, bool $verified): self
    {
        $rewards = $proof['rewards'] ?? null;

        if (!\is_array($rewards) || [] === $rewards) {
            throw InvalidProof::missing('rewards');
        }

        return new self(ProofKind::LootDraw, $verified, self::text($proof, 'expression'), [
            self::row('Box commitment', self::text($proof, 'box_commitment')),
            self::row('Commitment', self::text($proof, 'commitment')),
        ], [
            self::row('Box', self::text($proof, 'box')),
            self::row('Box fingerprint', self::text($proof, 'box_fingerprint')),
            self::row('Seed', self::text($proof, 'seed')),
            self::row('Client seed', self::text($proof, 'client_seed')),
            self::row('Nonce', \sprintf('%d', self::integer($proof, 'nonce'))),
            self::row('Rounding', self::text($proof, 'rounding')),
        ], array_values(array_map(static fn (mixed $reward): array => \is_array($reward)
            ? self::row(self::text($reward, 'table'), \sprintf('%s (%d)', self::text($reward, 'name'), self::integer($reward, 'face')))
            : throw InvalidProof::missing('rewards'), $rewards)));
    }

    /**
     * @param array<array-key, mixed> $values
     *
     * @return list<array{label: string, value: string}>
     */
    private static function totals(array $values): array
    {
        $result = $values['result'] ?? null;

        if (!\is_array($result) || [] === $result) {
            throw InvalidProof::missing('result');
        }

        return array_values(array_map(static function (mixed $one): array {
            if (!\is_array($one)) {
                throw InvalidProof::missing('result');
            }

            $total = $one['total'] ?? null;

            return self::row(self::text($one, 'expression'), \is_int($total) ? \sprintf('%d', $total) : self::output($one['output'] ?? null));
        }, $result));
    }

    /**
     * What an instruction without a total gave — a text, a list —, as words.
     */
    private static function output(mixed $output): string
    {
        $items = \is_array($output) && array_is_list($output) ? $output : [$output];

        if (!array_all($items, static fn (mixed $item): bool => \is_int($item) || \is_string($item))) {
            throw InvalidProof::missing('output');
        }

        /** @var list<int|string> $items checked above */
        return Outputs::text($items);
    }

    /**
     * @param array<array-key, mixed> $values
     */
    private static function text(array $values, string $field): string
    {
        $value = $values[$field] ?? null;

        return \is_string($value) ? $value : throw InvalidProof::missing($field);
    }

    /**
     * @param array<array-key, mixed> $values
     */
    private static function integer(array $values, string $field): int
    {
        $value = $values[$field] ?? null;

        return \is_int($value) ? $value : throw InvalidProof::missing($field);
    }

    /**
     * @return array{label: string, value: string}
     */
    private static function row(string $label, string $value): array
    {
        return ['label' => $label, 'value' => $value];
    }
}
