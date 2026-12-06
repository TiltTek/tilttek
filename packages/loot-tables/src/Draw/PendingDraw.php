<?php

declare(strict_types=1);

namespace Tilttek\LootTables\Draw;

use Random\Randomizer;
use Tilttek\Dice\Exception\InvalidDefinition;
use Tilttek\Dice\Fairness\Commitment;
use Tilttek\Dice\Fairness\Seed;
use Tilttek\LootTables\Exception\InvalidLoot;
use Tilttek\LootTables\LootBox;

/**
 * A draw committed and not yet revealed: a secret seed whose commitment is published first, and the number of the roll
 * under that seed.
 *
 * The seed stays with whoever draws until the draw is revealed; the commitment and the nonce are shown at once, before
 * the payment, with `commitmentTo()`, which binds them to the version of the box drawn. The client seed is not part of it: the buyer gives it after seeing the commitment, and `LootDrawer`
 * mixes it in at the reveal, so that whoever drew the seed could not know the result when committing to it.
 */
final readonly class PendingDraw
{
    /** The longest client seed, in bytes. */
    public const int MAX_CLIENT_SEED = 256;

    /** What the commitment to a box hashes first, so that it is never the hash of anything else. */
    private const string BOX_COMMITMENT = "tilttek/loot-tables draw v1\n";

    private function __construct(
        public Seed $seed,
        public int $nonce,
    ) {
    }

    /**
     * A new draw, its seed drawn from a secure source of randomness.
     *
     * @throws InvalidLoot
     */
    public static function open(Randomizer $secure, int $nonce = 0): self
    {
        return self::checked(Seed::generate($secure), $nonce);
    }

    /**
     * A draw committed earlier, from its stored seed.
     *
     * @throws InvalidLoot
     */
    public static function restore(string $seed, int $nonce = 0): self
    {
        try {
            return self::checked(Seed::fromHex($seed), $nonce);
        } catch (InvalidDefinition $invalidDefinition) {
            throw InvalidLoot::because($invalidDefinition->getMessage());
        }
    }

    /**
     * The client seed a reveal mixes in, checked: 1 to 256 bytes of UTF-8 text, so that the proof writes out as JSON.
     *
     * @throws InvalidLoot
     */
    public static function clientSeed(string $clientSeed): string
    {
        if ('' === $clientSeed || \strlen($clientSeed) > self::MAX_CLIENT_SEED || 1 !== preg_match('//u', $clientSeed)) {
            throw InvalidLoot::because(\sprintf('A client seed is 1 to %d bytes of UTF-8 text.', self::MAX_CLIENT_SEED));
        }

        return $clientSeed;
    }

    /**
     * The commitment to the seed and the nonce of the draw, `Seed::commitment()`: published before the draw, it holds
     * for this draw only.
     */
    public function commitment(): Commitment
    {
        return $this->seed->commitment($this->nonce);
    }

    /**
     * The commitment to the seed and the nonce of the draw and to the box drawn, as it stands: the value to show the
     * buyer before the payment. A draw revealed from another version of the box — another entry, name, image or slot,
     * another table — does not verify against it.
     */
    public function commitmentTo(LootBox $box): string
    {
        return self::boxCommitment($this->commitment()->hex, $box->fingerprint());
    }

    /**
     * The SHA-256, in hexadecimal, of the commitment of `tilttek/dice` and of the fingerprint of the box.
     *
     * @param string $commitment  the commitment of `tilttek/dice`, in hexadecimal
     * @param string $fingerprint the fingerprint of the box, `LootBox::fingerprint()`
     */
    public static function boxCommitment(string $commitment, string $fingerprint): string
    {
        return hash('sha256', self::BOX_COMMITMENT.$commitment."\n".$fingerprint);
    }

    private static function checked(Seed $seed, int $nonce): self
    {
        if ($nonce < 0) {
            throw InvalidLoot::because(\sprintf('The nonce of a draw is 0 or more; %d is not.', $nonce));
        }

        return new self($seed, $nonce);
    }
}
