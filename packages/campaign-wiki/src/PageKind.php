<?php

declare(strict_types=1);

namespace Tilttek\CampaignWiki;

/**
 * What a page of the wiki describes.
 */
enum PageKind: string
{
    /** A character of the world, played or not. */
    case Person = 'person';

    /** A place: a city, a dungeon, a region, a tavern. */
    case Place = 'place';

    /** A group: a guild, a family, a cult, a kingdom's court. */
    case Faction = 'faction';

    /** A thing: an artefact, a ship, a letter. */
    case Item = 'item';

    /** What is known of the world: a god, a language, a law, a legend. */
    case Lore = 'lore';

    /** Something that happened or will happen: a war, a festival, an eclipse. */
    case Event = 'event';

    /** Anything else. */
    case Other = 'other';
}
