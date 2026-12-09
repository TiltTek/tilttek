<?php

declare(strict_types=1);

namespace Tilttek\CosplayProgress;

use DateTimeImmutable;
use Tilttek\CosplayProgress\Exception\InvalidCosplayProgress;

/**
 * The convention a costume is made for: its identifier in the application — an event of phil/convention-bundle, for
 * one —, its name, and the instant the costume is due, kept in UTC.
 */
final readonly class Target
{
    public const int MAX_NAME = 200;

    private const int DAY = 86_400;

    public string $convention;

    public string $name;

    public DateTimeImmutable $deadline;

    /**
     * @throws InvalidCosplayProgress when the identifier or the name is out of its shape
     */
    public function __construct(string $convention, string $name, DateTimeImmutable $deadline)
    {
        $this->convention = Text::identifier($convention, 'A convention identifier');
        $this->name = Text::line($name, 'The name of a convention', self::MAX_NAME);
        $this->deadline = Text::utc($deadline);
    }

    /**
     * The whole days left from this instant to the deadline: 0 on its last day, negative once it has passed.
     */
    public function daysLeft(DateTimeImmutable $now): int
    {
        return (int) floor(($this->deadline->getTimestamp() - $now->getTimestamp()) / self::DAY);
    }
}
