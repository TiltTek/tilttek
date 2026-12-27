<?php

declare(strict_types=1);

namespace Tilttek\GameNightBundle\Infrastructure\Http;

/**
 * A member signed up for a night, for those who may read who comes.
 *
 * @internal
 */
final readonly class MemberLine
{
    /**
     * @param ?string $table the identifier of the table they sit at
     */
    public function __construct(
        public string $id,
        public string $name,
        public bool $guest,
        public bool $confirmed,
        public ?string $table,
    ) {
    }
}
