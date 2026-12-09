<?php

declare(strict_types=1);

namespace Tilttek\TokenMaker;

/**
 * The pixels of one row of a layout from the column `from` to the column `to`, both included, and what they are
 * painted with.
 */
final readonly class Span
{
    public function __construct(
        public int $from,
        public int $to,
        public Paint $paint,
    ) {
    }
}
