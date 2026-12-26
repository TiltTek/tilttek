<?php

declare(strict_types=1);

namespace Tilttek\DiceBundle\Application;

/**
 * What a proof page proves: a roll of `tilttek/dice`, a hidden roll of `tilttek/secret-rolls` revealed, or a draw of
 * `tilttek/loot-tables` revealed. Each one says how a player checks it alone.
 */
enum ProofKind: string
{
    case Roll = 'roll';
    case SecretRoll = 'secret_roll';
    case LootDraw = 'loot_draw';

    /**
     * How to check the proof without trusting the page, as a translation key in English.
     */
    public function recipe(): string
    {
        return match ($this) {
            self::Roll => 'The SHA-256 of "tilttek/dice commitment v2", a zero byte, the 32 bytes of the seed and the nonce as 8 big-endian bytes gives the commitment; rolling the expression with the seed, the client seed and the nonce gives the result.',
            self::SecretRoll => 'The SHA-256 of the JSON ["tilttek-secret-rolls/1", roll, scene, position, expression, rounding, seed, result, context], with true added at the end for a decoy, gives the commitment; rolling the expression with the seed, the roll as the client seed and the nonce 0 gives the result.',
            self::LootDraw => 'The SHA-256 of "tilttek/loot-tables draw v1", a line break, the commitment, a line break and the fingerprint of the box gives the box commitment; rolling the expression of the box with the seed, the client seed and the nonce gives the faces, and the faces the rewards.',
        };
    }
}
