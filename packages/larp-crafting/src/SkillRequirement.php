<?php

declare(strict_types=1);

namespace Tilttek\LarpCrafting;

use Tilttek\LarpCrafting\Exception\InvalidLarpCrafting;

/**
 * A skill a recipe asks for, at a level of 1 to 20.
 */
final readonly class SkillRequirement
{
    public const int MAX_LEVEL = 20;

    /**
     * @throws InvalidLarpCrafting
     */
    public function __construct(
        public string $skill,
        public int $level = 1,
    ) {
        Text::code($skill, 'a skill');

        if ($level < 1 || $level > self::MAX_LEVEL) {
            throw InvalidLarpCrafting::because(\sprintf('The level of the skill "%s" is 1 to %d; it is %d.', $skill, self::MAX_LEVEL, $level));
        }
    }
}
