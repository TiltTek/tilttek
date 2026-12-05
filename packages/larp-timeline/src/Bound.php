<?php

declare(strict_types=1);

namespace Tilttek\LarpTimeline;

use Tilttek\LarpTimeline\Exception\InvalidLarpTimeline;

/**
 * The start or the end of an entry: a known world date, an unknown one, or open. Its text is the world date, an empty
 * text when unknown, `..` when open, as in EDTF, so that a stored form keeps the difference.
 */
final readonly class Bound
{
    private function __construct(public BoundKind $kind, public ?WorldDate $date)
    {
    }

    public static function known(WorldDate $date): self
    {
        return new self(BoundKind::Known, $date);
    }

    public static function unknown(): self
    {
        return new self(BoundKind::Unknown, null);
    }

    public static function open(): self
    {
        return new self(BoundKind::Open, null);
    }

    /**
     * @throws InvalidLarpTimeline when the text is neither empty, `..` nor a world date
     */
    public static function fromString(string $text): self
    {
        return match ($text) {
            '' => self::unknown(),
            '..' => self::open(),
            default => self::known(WorldDate::fromString($text)),
        };
    }

    public function toString(): string
    {
        return $this->date?->toString() ?? (BoundKind::Open === $this->kind ? '..' : '');
    }

    public function isKnown(): bool
    {
        return BoundKind::Known === $this->kind;
    }
}
