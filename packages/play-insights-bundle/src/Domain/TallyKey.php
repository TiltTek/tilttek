<?php

declare(strict_types=1);

namespace Tilttek\PlayInsightsBundle\Domain;

use Tilttek\PlayInsightsBundle\Domain\Exception\InvalidTally;

/**
 * What one count is kept under: a kind, a name — the quest, the badge, the track or the die —, a part — the step or the
 * level — and, for a quest step, its outcome. Never a person or a session: names and parts are codes of a catalogue,
 * and a value shaped like an identifier (a UUID, a ULID, a long hexadecimal or decimal number, an address) is refused,
 * so that a count cannot be turned into a trail of one player.
 */
final readonly class TallyKey
{
    public const int MAX_LENGTH = 64;

    private const string CODE = '/^[A-Za-z0-9%][A-Za-z0-9%._-]*$/D';

    /** UUIDs of any version, ULIDs, and runs of 16 hexadecimal or 10 decimal digits: what record identifiers look like. */
    private const string IDENTIFIER = '/[0-9a-f]{8}-?[0-9a-f]{4}-?[0-9a-f]{4}-?[0-9a-f]{4}-?[0-9a-f]{12}|^[0-9A-HJKMNP-TV-Z]{26}$|[0-9a-f]{16}|[0-9]{10}/i';

    private function __construct(
        public TallyKind $kind,
        public string $name,
        public string $part = '',
        public ?StepOutcome $outcome = null,
    ) {
        $this->check($name, 'name');

        if ('' !== $part) {
            $this->check($part, 'part');
        }
    }

    public static function questStep(string $quest, string $step, StepOutcome $outcome): self
    {
        return new self(TallyKind::QuestStep, $quest, self::required($step, 'step'), $outcome);
    }

    public static function badge(string $badge): self
    {
        return new self(TallyKind::Badge, $badge);
    }

    public static function level(string $track, int $level): self
    {
        if ($level < 1) {
            throw InvalidTally::because(\sprintf('a level is 1 or more, not %d', $level));
        }

        return new self(TallyKind::Level, $track, (string) $level);
    }

    public static function die(string $die): self
    {
        return new self(TallyKind::Die, $die);
    }

    /**
     * The key as the stores keep it, from its columns: an outcome only for a quest step.
     */
    public static function fromColumns(TallyKind $kind, string $name, string $part, string $outcome): self
    {
        return match ($kind) {
            TallyKind::QuestStep => self::questStep($name, $part, StepOutcome::from($outcome)),
            TallyKind::Level => self::level($name, (int) $part),
            TallyKind::Badge => self::badge($name),
            TallyKind::Die => self::die($name),
        };
    }

    public function outcomeColumn(): string
    {
        return $this->outcome->value ?? '';
    }

    private static function required(string $value, string $what): string
    {
        if ('' === $value) {
            throw InvalidTally::because(\sprintf('the %s is empty', $what));
        }

        return $value;
    }

    private function check(string $value, string $what): void
    {
        if ('' === $value || \strlen($value) > self::MAX_LENGTH || 1 !== preg_match(self::CODE, $value)) {
            throw InvalidTally::because(\sprintf('the %s "%s" is not a code of 1 to %d letters, digits, dots, dashes, underscores or %%', $what, $value, self::MAX_LENGTH));
        }

        if (1 === preg_match(self::IDENTIFIER, $value)) {
            throw InvalidTally::because(\sprintf('the %s "%s" looks like an identifier, which a count never keeps', $what, $value));
        }
    }
}
