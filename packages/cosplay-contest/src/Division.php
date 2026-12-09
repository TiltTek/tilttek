<?php

declare(strict_types=1);

namespace Tilttek\CosplayContest;

use Tilttek\CosplayContest\Exception\InvalidCosplayContest;

/**
 * A division of a contest — beginners, intermediates, masters, a children's or a group division —: an identifier, a
 * label, the entries it takes before it waitlists the next ones, or no limit, and the seconds an entry may spend on
 * stage.
 */
final readonly class Division
{
    public const int MAX_LABEL = 100;

    public const int MAX_CAPACITY = 1_000;

    public const int MIN_STAGE_SECONDS = 10;

    public const int MAX_STAGE_SECONDS = 900;

    public const int DEFAULT_STAGE_SECONDS = 120;

    public string $id;

    public string $label;

    /**
     * @throws InvalidCosplayContest when the identifier or the label is out of its shape, or a bound out of its range
     */
    public function __construct(
        string $id,
        string $label,
        public ?int $capacity = null,
        public int $maxStageSeconds = self::DEFAULT_STAGE_SECONDS,
    ) {
        $this->id = Text::identifier($id, 'A division identifier');
        $this->label = Text::line($label, 'The label of a division', self::MAX_LABEL);

        if (null !== $capacity && ($capacity < 1 || $capacity > self::MAX_CAPACITY)) {
            throw InvalidCosplayContest::because(\sprintf('Division "%s" takes 1 to %d entries, or has no limit.', $id, self::MAX_CAPACITY));
        }

        if ($maxStageSeconds < self::MIN_STAGE_SECONDS || $maxStageSeconds > self::MAX_STAGE_SECONDS) {
            throw InvalidCosplayContest::because(\sprintf('Division "%s" gives an entry %d to %d seconds on stage.', $id, self::MIN_STAGE_SECONDS, self::MAX_STAGE_SECONDS));
        }
    }

    /**
     * The three divisions by experience many contests use — beginner, intermediate, master —, without limits; a contest
     * checks its own rules and declares its own when they differ.
     *
     * @return list<self>
     */
    public static function byExperience(): array
    {
        return [
            new self('beginner', 'Beginner'),
            new self('intermediate', 'Intermediate'),
            new self('master', 'Master'),
        ];
    }
}
