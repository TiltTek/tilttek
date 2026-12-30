<?php

declare(strict_types=1);

namespace Tilttek\DeckBuilder;

/**
 * What a format counts copies by. A game whose cards are printed again under the same name, each printing with its own
 * identifier in the catalog, limits the name: four copies in all, whichever printings they come from.
 */
enum CopiesPer: string
{
    /** Each identifier of the catalog on its own. */
    case Card = 'card';

    /** Every card of the same name together, compared as the catalog writes it. */
    case Name = 'name';
}
