<?php

declare(strict_types=1);

namespace Tilttek\PlayerHandbook;

/**
 * Where a section of the handbook comes from, so that the application groups and sources them.
 */
enum SectionKind: string
{
    /** A house rule of the table, as tilttek/table-rules keeps it. */
    case HouseRules = 'house-rules';

    /** A page of the setting revealed to the players, as tilttek/campaign-wiki keeps it. */
    case Setting = 'setting';

    /** What a player may pick when making a character: ancestries, classes, backgrounds, equipment. */
    case CharacterOptions = 'character-options';

    /** A safety tool the table chose, as tilttek/table-safety keeps it. */
    case SafetyTools = 'safety-tools';
}
