<?php

declare(strict_types=1);

namespace Tilttek\Conditions\View;

use DateTimeImmutable;
use DateTimeInterface;
use Tilttek\Conditions\Duration;

/**
 * One condition on a character, to show the table: an application, or a condition brought by others — then without
 * instance, value, source or duration, and with the conditions that bring it. An application the character is immune to
 * is suspended: it keeps its place and runs out as any other, and has no effect meanwhile.
 */
final readonly class ConditionState
{
    /**
     * @param list<string>  $impliedBy   the applied conditions that bring it, empty for an application
     * @param ?list<string> $suspendedBy null for a condition in force; for a suspended one, the conditions that give the
     *                                   immunity, none when it is the character's own alone
     */
    public function __construct(
        public string $condition,
        public ?string $instance,
        public ?int $value,
        public ?string $source,
        public ?Duration $remaining,
        public ?DateTimeImmutable $expiresAt,
        public array $impliedBy = [],
        public ?array $suspendedBy = null,
    ) {
    }

    public function isSuspended(): bool
    {
        return null !== $this->suspendedBy;
    }

    /**
     * @return array{condition: string, instance: ?string, value: ?int, source: ?string, remaining: ?array{kind: string, amount: int, boundary: string, anchor: string}, expiresAt: ?string, impliedBy: list<string>, suspendedBy: ?list<string>}
     */
    public function toArray(): array
    {
        return [
            'condition' => $this->condition,
            'instance' => $this->instance,
            'value' => $this->value,
            'source' => $this->source,
            'remaining' => $this->remaining?->toArray(),
            'expiresAt' => $this->expiresAt?->format(DateTimeInterface::RFC3339_EXTENDED),
            'impliedBy' => $this->impliedBy,
            'suspendedBy' => $this->suspendedBy,
        ];
    }
}
