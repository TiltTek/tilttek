<?php

declare(strict_types=1);

namespace Tilttek\SoundboardBundle\Infrastructure\Twig;

use Phil\Resource\ResourceReference;
use Tilttek\SoundboardBundle\Application\RemoteAction;
use Tilttek\SoundboardBundle\Application\Seat;
use Tilttek\SoundboardBundle\Application\SoundboardRemote;
use Twig\Attribute\AsTwigFunction;
use Twig\Environment;

/**
 * The soundboard in templates, for a page of the application that holds the table:
 *
 * - `soundboard_player(table)` draws the player of a table for a listener the application's `TableAccess` seats at
 *   it, and nothing for another;
 * - `soundboard_remote(table)` draws the remote control for the game master and for the players the board lets play
 *   a sound, and nothing for another;
 * - `soundboard_kit(component)` names a component of the UX kit the pages draw with.
 */
final readonly class SoundboardExtension
{
    public const string PLAYER = '@TilttekSoundboard/_player.html.twig';

    public const string REMOTE = '@TilttekSoundboard/_remote.html.twig';

    public function __construct(
        private SoundboardRemote $remote,
        private SoundboardViews $views,
        private KitComponents $kit = new KitComponents(),
    ) {
    }

    #[AsTwigFunction('soundboard_player', needsEnvironment: true, isSafe: ['html'])]
    public function player(Environment $twig, ResourceReference|Seat|string $table): string
    {
        $seat = $this->seat($table);

        return $seat instanceof Seat ? $twig->render(self::PLAYER, ['player' => $this->views->player($seat)]) : '';
    }

    #[AsTwigFunction('soundboard_remote', needsEnvironment: true, isSafe: ['html'])]
    public function remote(Environment $twig, ResourceReference|Seat|string $table, ?RemoteAction $sent = null): string
    {
        $seat = $this->seat($table);

        return !$seat instanceof Seat || !$seat->hasRemote() ? '' : $twig->render(self::REMOTE, ['remote' => $this->views->remote($seat, $sent)]);
    }

    #[AsTwigFunction('soundboard_kit')]
    public function kit(string $component): string
    {
        return $this->kit->name($component);
    }

    private function seat(ResourceReference|Seat|string $table): ?Seat
    {
        if ($table instanceof Seat) {
            return $table;
        }

        return $this->remote->seat($table instanceof ResourceReference ? $table : ResourceReference::fromString($table));
    }
}
