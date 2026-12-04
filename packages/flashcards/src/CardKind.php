<?php

declare(strict_types=1);

namespace Tilttek\Flashcards;

/**
 * Where a card was drawn from.
 */
enum CardKind: string
{
    /** A rule of `tilttek/rules-lookup`: a term, an attribute, a named roll or a rule written in code. */
    case Rule = 'rule';

    /** A row of a table of `tilttek/reference-tables`, and the cell of one of its columns. */
    case TableRow = 'table-row';

    /** A card the application writes itself. */
    case Custom = 'custom';
}
