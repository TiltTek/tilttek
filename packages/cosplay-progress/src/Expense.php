<?php

declare(strict_types=1);

namespace Tilttek\CosplayProgress;

use DateTimeImmutable;
use Tilttek\CosplayProgress\Exception\InvalidCosplayProgress;

/**
 * Money spent on a project: what for, the amount in the minor unit of the project's currency, when, kept in UTC, and
 * the step it went to, or none.
 */
final readonly class Expense
{
    public const int MAX_LABEL = 200;

    public string $id;

    public string $label;

    public DateTimeImmutable $spentAt;

    public ?string $step;

    /**
     * @throws InvalidCosplayProgress when the identifier, the label or the step is out of its shape, or the amount is
     *                                out of its range
     */
    public function __construct(string $id, string $label, public int $amount, DateTimeImmutable $spentAt, ?string $step = null)
    {
        $this->id = Text::identifier($id, 'An expense identifier');
        $this->label = Text::line($label, 'The label of an expense', self::MAX_LABEL);

        if ($amount < 1 || $amount > Budget::MAX_AMOUNT) {
            throw InvalidCosplayProgress::because(\sprintf('Expense "%s" is 1 to %d in the minor unit of the currency.', $id, Budget::MAX_AMOUNT));
        }

        $this->spentAt = Text::utc($spentAt);
        $this->step = null === $step ? null : Text::identifier($step, 'A step identifier');
    }
}
