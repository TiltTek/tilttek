<?php

declare(strict_types=1);

namespace Tilttek\LootTables\Draw;

use RoundingMode;
use Tilttek\Dice\Exception\DiceException;
use Tilttek\Dice\Fairness\Commitment;
use Tilttek\Dice\Fairness\FairRoller;
use Tilttek\Dice\Fairness\Seed;
use Tilttek\LootTables\Exception\InvalidLoot;
use Tilttek\LootTables\LootBox;

/**
 * Draws a box from a committed seed, through the verifiable rolls of `tilttek/dice`, and verifies a published draw.
 *
 * The seed of a `PendingDraw` is fixed, and its commitment published, before anyone knows what the draw gives; the
 * buyer then gives a client seed of their own; the reveal rolls the dice of the box from both, one per table; the
 * proof lets anyone roll them again and compare. Whoever drew the seed cannot choose the result only as long as they
 * did not know the client seed when committing: a client seed the shop knows or chooses — an order number, a line —
 * gives no fairness at all.
 */
final readonly class LootDrawer
{
    public function __construct(
        private FairRoller $roller = new FairRoller(),
    ) {
    }

    /**
     * The draw of the box from the pending draw's seed and the buyer's client seed.
     *
     * @param string $clientSeed 1 to 256 bytes of UTF-8 text, given by the buyer after the commitment was shown to them
     *
     * @throws InvalidLoot when the client seed is empty, longer than 256 bytes or not UTF-8 text
     */
    public function reveal(LootBox $box, PendingDraw $pending, string $clientSeed): RevealedDraw
    {
        $roll = $this->roller->roll($box->pool(), $pending->seed, PendingDraw::clientSeed($clientSeed), $pending->nonce);
        /** @var list<int> $faces a single die of numbers always gives a total */
        $faces = $roll->result->totals();

        return new RevealedDraw(LootResult::ofFaces($box, $faces, DrawSource::Verifiable), $roll);
    }

    /**
     * Whether a published proof is an honest draw of the box as it stands: the proof names the box, its fingerprint and
     * the commitment to it, so that a draw committed to another version of the box does not verify; the seed and the
     * nonce match the commitment; rolling the dice of the box again gives the published roll; the faces are those of
     * the roll, and the rewards — checked once the roll is — those the faces give in the box. A proof that does not read is false, and so is a proof
     * whose client seed a reveal refuses — empty, longer than 256 bytes or not UTF-8 text —, checked before any roll is
     * made again.
     *
     * Compare the proof's `box_commitment` with the one shown before the payment, `PendingDraw::commitmentTo()`: a
     * proof that verifies against a box is honest for that box, not for a box the buyer was never shown.
     *
     * @param array<array-key, mixed> $proof as `RevealedDraw::proof()` wrote it
     */
    public function verify(LootBox $box, array $proof): bool
    {
        $pool = $box->pool();
        $fingerprint = $box->fingerprint();

        if (($proof['box'] ?? null) !== $box->key
            || ($proof['box_fingerprint'] ?? null) !== $fingerprint
            || ($proof['expression'] ?? null) !== $pool->canonical()
            || ($proof['rounding'] ?? null) !== RoundingMode::NegativeInfinity->name
            || !\is_string($proof['commitment'] ?? null)
            || 64 !== \strlen($proof['commitment'])
            || ($proof['box_commitment'] ?? null) !== PendingDraw::boxCommitment($proof['commitment'], $fingerprint)
            || !\is_string($proof['seed'] ?? null)
            || !\is_string($proof['client_seed'] ?? null)
            || !\is_int($proof['nonce'] ?? null)
            || !\is_array($proof['result'] ?? null)
            || \count($proof['result']) !== \count($box->tables)
            || !array_is_list($proof['result'])
            || ($proof['faces'] ?? null) !== array_column($proof['result'], 'total')) {
            return false;
        }

        /** @var list<array<string, mixed>> $claimed compared as a whole with the roll made again */
        $claimed = $proof['result'];

        try {
            if (!$this->roller->verify(Commitment::fromHex($proof['commitment']), Seed::fromHex($proof['seed']), PendingDraw::clientSeed($proof['client_seed']), $proof['nonce'], $pool, $claimed)) {
                return false;
            }

            /** @var non-empty-list<int> $faces the totals of a roll of the box's dice: one face of each table's die */
            $faces = $proof['faces'];

            return RevealedDraw::rewards(LootResult::ofFaces($box, $faces, DrawSource::Verifiable)) === ($proof['rewards'] ?? null);
        } catch (DiceException|InvalidLoot) {
            return false;
        }
    }
}
