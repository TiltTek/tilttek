<?php

declare(strict_types=1);

namespace Tilttek\LarpCheckin\Progression;

/**
 * Whom the experience of a participant goes to, as `kind:identifier` references of the application: the member, and
 * their character of this game when a track follows characters (`Subject::Object`).
 */
final readonly class ExperienceSubject
{
    public function __construct(
        public string $member,
        public ?string $character = null,
    ) {
    }
}
