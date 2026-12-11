<?php

declare(strict_types=1);

namespace Tilttek\Pbp\Contract;

use Tilttek\Pbp\Absence;
use Tilttek\Pbp\Exception\PbpConflict;
use Tilttek\Pbp\Game;
use Tilttek\Pbp\Player;
use Tilttek\Pbp\Post;
use Tilttek\Pbp\Scene;

/**
 * Keeps the games, their players and absences, the scenes and their posts. The service checks every rule before it
 * writes; the store keeps what it is given, and saves a scene only over the revision it was read at, so that two
 * players never both take the same turn nor the same place in the thread.
 */
interface PbpStoreInterface
{
    /** The game, or null when none has the identifier. */
    public function game(string $id): ?Game;

    public function saveGame(Game $game): void;

    /**
     * The players of the game, in the order they joined.
     *
     * @return list<Player>
     */
    public function players(string $game): array;

    public function savePlayer(Player $player): void;

    public function removePlayer(string $game, string $member): void;

    /**
     * The absences declared in the game, in the order they were declared.
     *
     * @return list<Absence>
     */
    public function absences(string $game): array;

    public function saveAbsence(Absence $absence): void;

    /** The scene, or null when none has the identifier. */
    public function scene(string $id): ?Scene;

    /**
     * The scenes of the game, in the order they were first kept.
     *
     * @return list<Scene>
     */
    public function scenes(string $game): array;

    /**
     * @throws PbpConflict when the scene does not follow the revision kept: another writer saved it first
     */
    public function saveScene(Scene $scene): void;

    /**
     * The posts of the scene, in their order.
     *
     * @return list<Post>
     */
    public function posts(string $scene): array;

    /** The post at this place of the scene, or null. */
    public function post(string $scene, int $sequence): ?Post;

    /**
     * Keeps a new post and the scene it moves on, both or neither.
     *
     * @throws PbpConflict when the scene does not follow the revision kept
     */
    public function addPost(Post $post, Scene $scene): void;

    /** Keeps a post edited or hidden in place of the one at its place. */
    public function replacePost(Post $post): void;
}
