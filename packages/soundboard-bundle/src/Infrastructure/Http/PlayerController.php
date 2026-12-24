<?php

declare(strict_types=1);

namespace Tilttek\SoundboardBundle\Infrastructure\Http;

use Symfony\Component\HttpFoundation\Response;
use Tilttek\SoundboardBundle\Application\SoundboardRemote;
use Twig\Environment;

/**
 * `GET /soundboard/{table}`: the page of the player, for a listener the application's `TableAccess` seats at the table,
 * drawn in the application's layout. The answer is never cached: it carries the listener's subscription.
 */
final readonly class PlayerController
{
    public const string TEMPLATE = '@TilttekSoundboard/player.html.twig';

    public function __construct(
        private SoundboardRemote $remote,
        private Environment $twig,
        private string $layout,
    ) {
    }

    public function __invoke(string $table): Response
    {
        $response = new Response($this->twig->render(self::TEMPLATE, ['layout' => $this->layout, 'seat' => Routes::seat($this->remote, $table)]));
        $response->headers->addCacheControlDirective('no-store');

        return $response;
    }
}
