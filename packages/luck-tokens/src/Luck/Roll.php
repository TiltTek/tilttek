<?php

declare(strict_types=1);

namespace Tilttek\LuckTokens\Luck;

use Tilttek\LuckTokens\Exception\InvalidTokenRule;

/**
 * The result of a roll and the lowest and highest results it could give: 9 on 2d6 is 9 from 2 to 12.
 */
final readonly class Roll
{
    /**
     * The farthest a result lies from zero, either way.
     */
    public const int MAX_RESULT = 1_000_000_000;

    /**
     * @throws InvalidTokenRule when the range is empty or out of its bounds, or the result out of the range
     */
    public function __construct(
        public int $result,
        public int $lowest,
        public int $highest,
    ) {
        if ($lowest < -self::MAX_RESULT || $highest > self::MAX_RESULT || $lowest >= $highest) {
            throw InvalidTokenRule::because(\sprintf('A roll gives from a lowest to a higher result, within %d of zero; not %d to %d.', self::MAX_RESULT, $lowest, $highest));
        }

        if ($result < $lowest || $result > $highest) {
            throw InvalidTokenRule::because(\sprintf('The result of this roll is %d to %d; not %d.', $lowest, $highest, $result));
        }
    }
}
