<?php

declare(strict_types=1);

namespace Tilttek\PlayLogBundle\Infrastructure\Twig;

use Twig\Attribute\AsTwigFunction;

/**
 * The function of the templates.
 */
final readonly class PlayLogExtension
{
    public function __construct(
        private KitComponents $kit,
    ) {
    }

    #[AsTwigFunction('play_log_kit')]
    public function kit(string $component): string
    {
        return $this->kit->name($component);
    }
}
