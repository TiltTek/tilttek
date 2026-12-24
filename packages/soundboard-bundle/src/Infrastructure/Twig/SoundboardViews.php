<?php

declare(strict_types=1);

namespace Tilttek\SoundboardBundle\Infrastructure\Twig;

use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;
use Tilttek\Soundboard\Effect;
use Tilttek\SoundboardBundle\Application\RemoteAction;
use Tilttek\SoundboardBundle\Application\Seat;
use Tilttek\SoundboardBundle\Infrastructure\Http\RemoteController;
use Tilttek\SoundboardBundle\Infrastructure\Http\Routes;
use Tilttek\SoundboardBundle\Infrastructure\Mercure\SoundboardSubscriptions;

/**
 * What the player and the remote control draw for a seated listener. A player who is not the game master sees the
 * name and emoji of a hidden sound as null, the template's placeholder, and none of the ambiences and playlists.
 */
final readonly class SoundboardViews
{
    public function __construct(
        private SoundboardSubscriptions $subscriptions,
        private UrlGeneratorInterface $urls,
        private CsrfTokenManagerInterface $csrf,
    ) {
    }

    /**
     * @return array{table: string, hub: ?string, subscription_url: string, remote_url: ?string}
     */
    public function player(Seat $seat): array
    {
        $table = $seat->table->toString();

        return [
            'table' => $table,
            'hub' => $this->subscriptions->subscribe($seat),
            'subscription_url' => $this->urls->generate(Routes::SUBSCRIPTION, ['table' => $table]),
            'remote_url' => $seat->hasRemote() ? $this->urls->generate(Routes::REMOTE, ['table' => $table]) : null,
        ];
    }

    /**
     * @return array{table: string, action_url: string, player_url: string, token: string, game_master: bool, sent: ?string, effects: list<array{key: string, name: ?string, emoji: ?string}>, ambiences: list<array{key: string, name: string}>, playlists: list<array{key: string, name: string, mode: string, tracks: list<array{index: int, name: ?string}>}>}
     */
    public function remote(Seat $seat, ?RemoteAction $sent = null): array
    {
        $table = $seat->table->toString();
        $gameMaster = $seat->isGameMaster();
        $ambiences = [];
        $playlists = [];

        if ($gameMaster) {
            foreach ($seat->soundboard->ambiences as $key => $ambience) {
                $ambiences[] = ['key' => $key, 'name' => $ambience->name];
            }
            foreach ($seat->soundboard->playlists as $key => $playlist) {
                $tracks = [];
                foreach ($playlist->tracks as $index => $track) {
                    $tracks[] = ['index' => $index, 'name' => $track->nameShownTo(true)];
                }
                $playlists[] = ['key' => $key, 'name' => $playlist->name, 'mode' => $playlist->mode->value, 'tracks' => $tracks];
            }
        }

        return [
            'table' => $table,
            'action_url' => $this->urls->generate(Routes::PRESS, ['table' => $table]),
            'player_url' => $this->urls->generate(Routes::PLAYER, ['table' => $table]),
            'token' => $this->csrf->getToken(RemoteController::TOKEN)->getValue(),
            'game_master' => $gameMaster,
            'sent' => $sent?->value,
            'effects' => array_map(static fn (Effect $effect): array => ['key' => $effect->key, 'name' => $effect->nameShownTo($gameMaster), 'emoji' => $effect->hidden && !$gameMaster ? null : $effect->emoji], $seat->soundboard->board->effects()),
            'ambiences' => $ambiences,
            'playlists' => $playlists,
        ];
    }
}
