<?php

declare(strict_types=1);

namespace Tilttek\Bingo;

use Tilttek\Bingo\Exception\InvalidBingo;

/**
 * A square of the pool cards are drawn from: its identifier, the words shown, and, in a game ticked by activity, the
 * gesture that ticks it, and how hard it is, when the organiser says so.
 */
final readonly class Square
{
    public const int MAX_LABEL = 200;

    /** The hardest level; the easiest is 1. */
    public const int HARDEST = 10;

    /**
     * @param ?int $difficulty from 1, the easiest, to `HARDEST`: every card of the game then holds as many squares of each
     *                         level as any other
     */
    public function __construct(
        public string $id,
        public string $label,
        public ?Trigger $trigger = null,
        public ?int $difficulty = null,
    ) {
        Identifier::check($id, 'square');

        if ('' === trim($label) || \strlen($label) > self::MAX_LABEL) {
            throw InvalidBingo::because(\sprintf('The label of the square %s is 1 to %d bytes of text.', $id, self::MAX_LABEL));
        }

        if (null !== $difficulty && ($difficulty < 1 || $difficulty > self::HARDEST)) {
            throw InvalidBingo::because(\sprintf('The difficulty of the square %s is 1 to %d; %d is not allowed.', $id, self::HARDEST, $difficulty));
        }
    }
}
