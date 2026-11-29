<?php

declare(strict_types=1);

namespace Tilttek\CharacterSheet\Internal;

/**
 * One step of a formula in postfix order: an operation, with the number it carries (the value of a number, the count of
 * arguments of a call) or the name it reads.
 *
 * @internal
 */
final readonly class Step
{
    /**
     * @param string $operation `n` for a number, `v` for a name, `neg`, a function, or `+`, `-`, `*`, `/`
     * @param int    $number    the value of a number, the count of arguments of a call; 0 for the others
     * @param string $name      the name `v` reads; empty for the others
     */
    public function __construct(public string $operation, public int $number = 0, public string $name = '')
    {
    }
}
