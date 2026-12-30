<?php

declare(strict_types=1);

namespace Tilttek\LarpCheckin\Progression;

/**
 * Tells whom the experience of the participants of a game goes to, from the registrations of the application.
 */
interface ExperienceSubjects
{
    /**
     * @param list<string> $participants
     *
     * @return array<array-key, ExperienceSubject> by participant identifier; a participant without an account, or whose
     *                                             character is not known yet, is left out
     */
    public function of(string $event, array $participants): array;
}
