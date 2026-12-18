<?php

declare(strict_types=1);

namespace Tilttek\LarpCharacters;

/**
 * A value a newer template no longer holds: its key, the value as it was, and why it was set aside.
 */
final readonly class SetAside
{
    public function __construct(
        public string $key,
        public mixed $value,
        public string $reason,
    ) {
    }
}
