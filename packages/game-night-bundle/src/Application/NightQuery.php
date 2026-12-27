<?php

declare(strict_types=1);

namespace Tilttek\GameNightBundle\Application;

use DateTimeImmutable;
use Tilttek\GameNight\Exception\InvalidNight;
use Tilttek\GameNight\Registration;

/**
 * The nights to read.
 */
final readonly class NightQuery
{
    private function __construct(
        public NightQueryKind $kind,
        public ?string $member = null,
        public ?DateTimeImmutable $now = null,
    ) {
    }

    public static function upcoming(DateTimeImmutable $now): self
    {
        return new self(NightQueryKind::Upcoming, now: $now);
    }

    /**
     * @throws InvalidNight when the member is not an identifier
     */
    public static function signedUp(string $member): self
    {
        return self::of(NightQueryKind::SignedUp, $member);
    }

    /**
     * @throws InvalidNight when the member is not an identifier
     */
    public static function hostedBy(string $member): self
    {
        return self::of(NightQueryKind::Hosted, $member);
    }

    public static function all(): self
    {
        return new self(NightQueryKind::All);
    }

    /**
     * @throws InvalidNight when the member is not an identifier
     */
    public static function naming(string $member): self
    {
        return self::of(NightQueryKind::Naming, $member);
    }

    private static function of(NightQueryKind $kind, string $member): self
    {
        // A sign-up checks the shape of its member.
        return new self($kind, new Registration($member)->member);
    }
}
