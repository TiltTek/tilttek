<?php

declare(strict_types=1);

namespace Tilttek\CosplayContestBundle\Application\Contract;

use Tilttek\CosplayContestBundle\Application\Badge;

/**
 * The badges of the convention, whose QR code opens the page of the vote.
 */
interface BadgeReader
{
    /**
     * The badge of a code as it was scanned or typed, or null when no badge of this contest has it. The code is untrusted
     * text of 200 bytes at most: make codes nobody guesses, signed or drawn at random, compare them in constant time, and
     * limit the attempts here.
     */
    public function read(string $contest, string $code): ?Badge;
}
