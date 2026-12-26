<?php

declare(strict_types=1);

namespace Tilttek\LuckTokens;

use Phil\Resource\ResourceReference;

/**
 * What replacing a holder by another would do now, before anything is written: the preview a game master confirms.
 */
final readonly class Replacement
{
    /**
     * @param list<ReplacedKind> $kinds in the order of the rules
     */
    public function __construct(
        public ResourceReference $from,
        public ResourceReference $to,
        public array $kinds,
    ) {
    }

    /**
     * Whether every kind fits the new holder; when one does not, `LuckTokens::replaceHolder()` moves none of them.
     */
    public function isPossible(): bool
    {
        return array_all($this->kinds, static fn (ReplacedKind $kind): bool => $kind->fits());
    }
}
