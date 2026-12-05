<?php

declare(strict_types=1);

namespace Tilttek\LarpCrafting;

use Tilttek\LarpCrafting\Exception\InvalidLarpCrafting;

/**
 * The skills of a character and their levels, as the application reads them from the character sheet.
 */
final readonly class Skills
{
    /** The most skills read of one character. */
    public const int MAX_SKILLS = 200;

    /**
     * @param array<string, int> $levels the level of each skill, 1 to 20
     */
    private function __construct(
        public array $levels,
    ) {
    }

    /**
     * @param array<mixed> $levels the level of each skill, by its code
     *
     * @throws InvalidLarpCrafting
     */
    public static function of(array $levels): self
    {
        if (\count($levels) > self::MAX_SKILLS) {
            throw InvalidLarpCrafting::because(\sprintf('A character has at most %d skills; %d were given.', self::MAX_SKILLS, \count($levels)));
        }

        $checked = [];

        foreach ($levels as $skill => $level) {
            if (!\is_string($skill) || !\is_int($level)) {
                throw InvalidLarpCrafting::because('The skills of a character are a map of skills to levels.');
            }

            $checked[$skill] = new SkillRequirement($skill, $level)->level;
        }

        return new self($checked);
    }

    public static function none(): self
    {
        return new self([]);
    }

    /**
     * The level of a skill, 0 when the character does not have it.
     */
    public function level(string $skill): int
    {
        return $this->levels[$skill] ?? 0;
    }

    public function meets(SkillRequirement $requirement): bool
    {
        return $this->level($requirement->skill) >= $requirement->level;
    }
}
