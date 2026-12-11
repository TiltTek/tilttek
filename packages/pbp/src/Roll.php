<?php

declare(strict_types=1);

namespace Tilttek\Pbp;

use Tilttek\Pbp\Internal\Guard;

/**
 * A dice expression written in a post and rolled by tilttek/dice when the post was sent, kept with every die so that the
 * table sees how the result came. A roll never changes: the post that holds it is never edited.
 */
final readonly class Roll
{
    public const int MAX_NOTATION_BYTES = 200;

    /**
     * @param string                            $notation  as the author wrote it between `[[` and `]]`
     * @param string                            $canonical as tilttek/dice writes it back
     * @param list<int|string|list<int|string>> $outputs   what each instruction gave
     * @param list<array<string, mixed>>        $detail    every die, as `PoolResult::toArray()` gives it
     */
    public function __construct(
        public string $notation,
        public string $canonical,
        public array $outputs,
        public array $detail = [],
    ) {
        Guard::text($notation, self::MAX_NOTATION_BYTES, 'A dice expression');
        Guard::text($canonical, self::MAX_NOTATION_BYTES * 4, 'The canonical form of a dice expression');
    }
}
