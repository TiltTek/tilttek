<?php

declare(strict_types=1);

namespace Tilttek\Pbp\Internal;

use Random\Randomizer;
use Tilttek\Dice\DiceRoller;
use Tilttek\Dice\Exception\DiceException;
use Tilttek\Pbp\Exception\InvalidPbp;
use Tilttek\Pbp\Post;
use Tilttek\Pbp\Roll;

/**
 * @internal the dice a post writes as `[roll]...[/roll]`, rolled when it is sent
 */
final readonly class DiceTags
{
    /** The tag forum games use for a roll: `[roll]1d20+5[/roll]`. Brackets stay free for the notation itself. */
    private const string ROLL = '~\[roll\]([^\n]*?)\[/roll\]~i';

    public function __construct(
        private DiceRoller $dice,
        private Randomizer $randomizer,
    ) {
    }

    public static function writesRoll(string $body): bool
    {
        return 1 === preg_match(self::ROLL, $body);
    }

    /**
     * @return list<Roll>
     *
     * @throws InvalidPbp when an expression is out of its shape or does not roll, or the post writes more than 20 rolls
     */
    public function roll(string $body): array
    {
        $notations = [];
        $offset = 0;

        // One match at a time, so that the count stops at the first roll too many.
        while (1 === preg_match(self::ROLL, $body, $match, \PREG_OFFSET_CAPTURE, $offset)) {
            if (Post::MAX_ROLLS === \count($notations)) {
                throw InvalidPbp::because(\sprintf('A post rolls %d dice expressions at most.', Post::MAX_ROLLS));
            }

            $notations[] = $match[1][0];
            $offset = $match[0][1] + \strlen($match[0][0]);
        }

        $rolls = [];

        foreach ($notations as $notation) {
            Guard::text($notation, Roll::MAX_NOTATION_BYTES, 'A dice expression');

            try {
                $pool = $this->dice->parse($notation);
                $result = $this->dice->roll($pool, $this->randomizer);
            } catch (DiceException $exception) {
                throw InvalidPbp::because(\sprintf('The dice expression "%s" does not roll: %s', $notation, $exception->getMessage()));
            }

            $rolls[] = new Roll($notation, $pool->canonical(), $result->outputs(), $result->toArray());
        }

        return $rolls;
    }
}
