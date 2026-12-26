<?php

declare(strict_types=1);

namespace Tilttek\GameNightBundle\Infrastructure\Twig;

use Twig\Attribute\AsTwigFunction;

/**
 * The function of the templates.
 */
final readonly class GameNightExtension
{
    public function __construct(
        private KitComponents $kit,
    ) {
    }

    #[AsTwigFunction('game_night_kit')]
    public function kit(string $component): string
    {
        return $this->kit->name($component);
    }
}
