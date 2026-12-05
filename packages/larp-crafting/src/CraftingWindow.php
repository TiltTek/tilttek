<?php

declare(strict_types=1);

namespace Tilttek\LarpCrafting;

/**
 * When a recipe may be crafted: during the game on the field — the default, so crafting stays part of the game —,
 * between two games, or both. A context is on the field or between games, never both.
 */
enum CraftingWindow: string
{
    case Field = 'field';
    case Downtime = 'downtime';
    case Both = 'both';

    /**
     * Whether a recipe of this window may be crafted at this moment.
     */
    public function allows(self $moment): bool
    {
        return self::Both === $this || $moment === $this;
    }
}
