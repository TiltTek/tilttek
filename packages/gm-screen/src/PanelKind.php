<?php

declare(strict_types=1);

namespace Tilttek\GmScreen;

/**
 * What a panel of the screen shows.
 */
enum PanelKind: string
{
    /** Rules of the table, written by the game master. */
    case Rules = 'rules';

    /** Reference tables, by their keys in the table index. */
    case Tables = 'tables';

    /** Conditions, by their identifiers in the condition index. */
    case Conditions = 'conditions';

    /** A free note of the game master, empty or not. */
    case Note = 'note';

    /**
     * Whether the panel names entries of an index rather than holding a text.
     */
    public function references(): bool
    {
        return self::Tables === $this || self::Conditions === $this;
    }
}
