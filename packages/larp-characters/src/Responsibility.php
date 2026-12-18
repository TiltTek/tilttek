<?php

declare(strict_types=1);

namespace Tilttek\LarpCharacters;

/**
 * What a member of the team answers for at the event, and so which care notes they read by the name of the characters.
 */
enum Responsibility: string
{
    /** The kitchen: the diets and the allergies to cook for. */
    case Kitchen = 'kitchen';

    /** The safety team: what to know to help a player in trouble. */
    case Safety = 'safety';
}
