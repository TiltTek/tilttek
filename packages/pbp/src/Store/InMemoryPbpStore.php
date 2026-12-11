<?php

declare(strict_types=1);

namespace Tilttek\Pbp\Store;

use Override;
use Tilttek\Pbp\Absence;
use Tilttek\Pbp\Contract\PbpStoreInterface;
use Tilttek\Pbp\Exception\PbpConflict;
use Tilttek\Pbp\Game;
use Tilttek\Pbp\Player;
use Tilttek\Pbp\Post;
use Tilttek\Pbp\Scene;

/**
 * The games in memory, for tests: they last as long as the object.
 */
final class InMemoryPbpStore implements PbpStoreInterface
{
    /** @var array<string, Game> */
    private array $games = [];

    /** @var array<string, Player> by game and member, in the order first kept */
    private array $players = [];

    /** @var list<Absence> */
    private array $absences = [];

    /** @var array<string, Scene> by identifier, in the order first kept */
    private array $scenes = [];

    /** @var array<string, array<int, Post>> by scene, then by place */
    private array $posts = [];

    #[Override]
    public function game(string $id): ?Game
    {
        return $this->games[$id] ?? null;
    }

    #[Override]
    public function saveGame(Game $game): void
    {
        $this->games[$game->id] = $game;
    }

    #[Override]
    public function players(string $game): array
    {
        return array_values(array_filter($this->players, static fn (Player $player): bool => $player->game === $game));
    }

    #[Override]
    public function savePlayer(Player $player): void
    {
        $this->players[$player->game."\n".$player->member] = $player;
    }

    #[Override]
    public function removePlayer(string $game, string $member): void
    {
        unset($this->players[$game."\n".$member]);
    }

    #[Override]
    public function absences(string $game): array
    {
        return array_values(array_filter($this->absences, static fn (Absence $absence): bool => $absence->game === $game));
    }

    #[Override]
    public function saveAbsence(Absence $absence): void
    {
        $this->absences[] = $absence;
    }

    #[Override]
    public function scene(string $id): ?Scene
    {
        return $this->scenes[$id] ?? null;
    }

    #[Override]
    public function scenes(string $game): array
    {
        return array_values(array_filter($this->scenes, static fn (Scene $scene): bool => $scene->game === $game));
    }

    #[Override]
    public function saveScene(Scene $scene): void
    {
        if ($scene->revision !== ($this->scene($scene->id)->revision ?? 0) + 1) {
            throw PbpConflict::because(\sprintf('The scene "%s" has changed since it was read: reload it and try again.', $scene->id));
        }

        $this->scenes[$scene->id] = $scene;
    }

    #[Override]
    public function posts(string $scene): array
    {
        return array_values($this->posts[$scene] ?? []);
    }

    #[Override]
    public function post(string $scene, int $sequence): ?Post
    {
        return $this->posts[$scene][$sequence] ?? null;
    }

    #[Override]
    public function addPost(Post $post, Scene $scene): void
    {
        $this->saveScene($scene);
        $this->posts[$post->scene][$post->sequence] = $post;
    }

    #[Override]
    public function replacePost(Post $post): void
    {
        $this->posts[$post->scene][$post->sequence] = $post;
    }
}
