<?php

declare(strict_types=1);

namespace Tilttek\InCharacterMail;

use Tilttek\InCharacterMail\Internal\Guard;

/**
 * How the game master stopped a letter on its way: by whose hand, and whether it was opened.
 */
final readonly class Interception
{
    /**
     * @param string|null $by     the correspondent whose character took the letter, who then reads it if it was opened;
     *                            null for a hand of the game master's world
     * @param bool        $opened whether the letter was read: a sealed letter opened arrives with its seal broken
     * @param int         $onDay  the day of the campaign it was taken
     */
    public function __construct(
        public ?string $by,
        public bool $opened,
        public int $onDay,
    ) {
        if (null !== $by) {
            Guard::identifier($by, 'an interceptor');
        }

        Guard::range($onDay, -Campaign::MAX_DAY, Campaign::MAX_DAY, 'The day of an interception');
    }
}
