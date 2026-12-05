<?php

declare(strict_types=1);

namespace Tilttek\LarpCrafting;

use Tilttek\LarpCrafting\Exception\InvalidLarpCrafting;

/**
 * Where and when a character crafts: on the field during a game or between two games, at a workshop or at none.
 */
final readonly class CraftingContext
{
    /**
     * @throws InvalidLarpCrafting
     */
    private function __construct(
        public CraftingWindow $moment,
        public ?string $workshop,
    ) {
        if (null !== $workshop) {
            Text::code($workshop, 'a workshop');
        }
    }

    /**
     * During the game, at a workshop or at none.
     *
     * @throws InvalidLarpCrafting
     */
    public static function onField(?string $workshop = null): self
    {
        return new self(CraftingWindow::Field, $workshop);
    }

    /**
     * Between two games, at a workshop or at none.
     *
     * @throws InvalidLarpCrafting
     */
    public static function downtime(?string $workshop = null): self
    {
        return new self(CraftingWindow::Downtime, $workshop);
    }
}
