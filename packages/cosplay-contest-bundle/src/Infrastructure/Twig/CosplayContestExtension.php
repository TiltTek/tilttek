<?php

declare(strict_types=1);

namespace Tilttek\CosplayContestBundle\Infrastructure\Twig;

use Twig\Attribute\AsTwigFunction;

/**
 * The function of the templates.
 */
final readonly class CosplayContestExtension
{
    public function __construct(
        private KitComponents $kit,
    ) {
    }

    #[AsTwigFunction('cosplay_contest_kit')]
    public function kit(string $component): string
    {
        return $this->kit->name($component);
    }
}
