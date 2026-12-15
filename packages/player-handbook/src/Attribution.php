<?php

declare(strict_types=1);

namespace Tilttek\PlayerHandbook;

use Tilttek\PlayerHandbook\Internal\Guard;

/**
 * Where a section's text was taken from and under which licence, for a section that is not the table's own writing.
 */
final readonly class Attribution
{
    public const int MAX_SOURCE_BYTES = 500;

    public const int MAX_LICENCE_BYTES = 100;

    /**
     * @param string $source  the work and its authors, as its licence asks them credited
     * @param string $licence its name or SPDX identifier: CC-BY-4.0, OGL-1.0a
     *
     * @throws Exception\InvalidHandbook when a text is too long, blank or not on one line
     */
    public function __construct(
        public string $source,
        public string $licence,
    ) {
        Guard::line($source, self::MAX_SOURCE_BYTES, 'The source of an attribution');
        Guard::line($licence, self::MAX_LICENCE_BYTES, 'The licence of an attribution');
    }
}
