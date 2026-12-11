<?php

declare(strict_types=1);

namespace Tilttek\Pbp;

use DateTimeImmutable;
use Random\Engine\Secure;
use Random\Randomizer;
use Tilttek\Dice\DiceRoller;
use Tilttek\Dice\Exception\DiceException;
use Tilttek\Pbp\Contract\PbpStoreInterface;
use Tilttek\Pbp\Exception\GameNotFound;
use Tilttek\Pbp\Exception\InvalidPbp;
use Tilttek\Pbp\Exception\NotAllowed;
use Tilttek\Pbp\Exception\PbpConflict;
use Tilttek\Pbp\Exception\PostNotFound;
use Tilttek\Pbp\Exception\SceneNotFound;
use Tilttek\Pbp\Internal\Guard;

/**
 * A game played by post: the game master opens scene threads and invites the players, who post in character, out of
 * character, as an emote or in a whisper, at the pace the table announced, in turn or freely; dice written in a post
 * roll when it is sent, and a quiet scene is archived until it is taken up again.
 */
final readonly class PlayByPost
{
    public const int MAX_PLAYERS = 50;

    public const int MAX_SCENES = 1_000;

    public const int MAX_ABSENCES = 1_000;

    /** The tag forum games use for a roll: `[roll]1d20+5[/roll]`. Brackets stay free for the notation itself. */
    private const string ROLL = '~\[roll\]([^\n]*?)\[/roll\]~i';

    /** A web address, written with its scheme or from `www.`. */
    private const string LINK = '~\b[a-z][a-z0-9+.-]*://|\bwww\.~i';

    /**
     * @param Randomizer $randomizer a secure engine in production; a seeded one in tests
     */
    public function __construct(
        private PbpStoreInterface $store,
        private DiceRoller $dice = new DiceRoller(),
        private Randomizer $randomizer = new Randomizer(new Secure()),
    ) {
    }

    /**
     * @throws PbpConflict when a game already has the identifier
     */
    public function createGame(Game $game): Game
    {
        if ($this->store->game($game->id) instanceof Game) {
            throw PbpConflict::because(\sprintf('A game "%s" already exists.', $game->id));
        }

        $this->store->saveGame($game);

        return $game;
    }

    /**
     * @throws GameNotFound when no game has the identifier
     */
    public function game(string $id): Game
    {
        return $this->store->game($id) ?? throw GameNotFound::withId($id);
    }

    /**
     * Seats a player at the game with their character.
     *
     * @throws GameNotFound when no game has the identifier
     * @throws NotAllowed   when the member seating them is not the game master
     * @throws PbpConflict  when the member is the game master or already seated, or another player has the character
     * @throws InvalidPbp   when the game already has its 50 players
     */
    public function seat(Player $player, string $by): Player
    {
        $game = $this->gameMaster($player->game, $by);
        $players = $this->store->players($game->id);

        if ($player->member === $game->gameMaster) {
            throw PbpConflict::because('The game master runs the game and plays no character in it.');
        }

        foreach ($players as $seated) {
            if ($seated->member === $player->member || $seated->character === $player->character) {
                throw PbpConflict::because(\sprintf('"%s" or the character "%s" is already at the game.', $player->member, $player->character));
            }
        }

        if (\count($players) >= self::MAX_PLAYERS) {
            throw InvalidPbp::because(\sprintf('A game seats %d players at most.', self::MAX_PLAYERS));
        }

        $this->store->savePlayer($player);

        return $player;
    }

    /**
     * Takes a player away from the game, once they are out of every open scene. Their posts stay in the threads.
     *
     * @throws GameNotFound when no game has the identifier
     * @throws NotAllowed   when the member is not the game master
     * @throws PbpConflict  when the member is not seated, or still takes part in an open scene
     */
    public function unseat(string $game, string $member, string $by): void
    {
        $this->gameMaster($game, $by);
        $this->player($game, $member);

        foreach ($this->store->scenes($game) as $scene) {
            if ($scene->isOpen() && $scene->isParticipant($member)) {
                throw PbpConflict::because(\sprintf('"%s" leaves the open scene "%s" first.', $member, $scene->id));
            }
        }

        $this->store->removePlayer($game, $member);
    }

    /**
     * @return list<Player> in the order they joined
     */
    public function players(string $game): array
    {
        return $this->store->players($game);
    }

    /**
     * Declares an absence ahead, for the game master or a player.
     *
     * @throws GameNotFound when no game has the identifier
     * @throws NotAllowed   when the member is neither the game master nor a player of the game
     * @throws InvalidPbp   when the game already holds its 1,000 absences
     */
    public function declareAbsence(Absence $absence): Absence
    {
        $game = $this->game($absence->game);

        if ($absence->member !== $game->gameMaster && !$this->findPlayer($game->id, $absence->member) instanceof Player) {
            throw NotAllowed::because(\sprintf('"%s" is not at the game "%s".', $absence->member, $game->id));
        }

        if (\count($this->store->absences($game->id)) >= self::MAX_ABSENCES) {
            throw InvalidPbp::because(\sprintf('A game keeps %d absences at most.', self::MAX_ABSENCES));
        }

        $this->store->saveAbsence($absence);

        return $absence;
    }

    /**
     * @return list<Absence> in the order they were declared
     */
    public function absences(string $game): array
    {
        return $this->store->absences($game);
    }

    public function isAbsent(string $game, string $member, DateTimeImmutable $at): bool
    {
        return array_any($this->store->absences($game), static fn (Absence $absence): bool => $absence->member === $member && $absence->covers($at));
    }

    /**
     * Opens a scene thread with the players it invites; in ordered mode, the first of them takes the first turn.
     *
     * @throws GameNotFound when no game has the identifier
     * @throws NotAllowed   when the member is not the game master
     * @throws PbpConflict  when a scene already has the identifier, or a participant is not a player of the game
     * @throws InvalidPbp   when the scene is not new, or the game already has its 1,000 scenes
     */
    public function openScene(Scene $scene, string $by): Scene
    {
        $this->gameMaster($scene->game, $by);

        if (0 !== $scene->revision || 0 !== $scene->posts || !$scene->isOpen() || 0 !== $scene->turnIndex || $scene->turnSince instanceof DateTimeImmutable || $scene->lastActivityAt instanceof DateTimeImmutable) {
            throw InvalidPbp::because('A scene opens new, never saved before.');
        }

        if ($this->store->scene($scene->id) instanceof Scene) {
            throw PbpConflict::because(\sprintf('A scene "%s" already exists.', $scene->id));
        }

        foreach ($scene->participants as $participant) {
            $this->player($scene->game, $participant);
        }

        if (\count($this->store->scenes($scene->game)) >= self::MAX_SCENES) {
            throw InvalidPbp::because(\sprintf('A game holds %d scenes at most.', self::MAX_SCENES));
        }

        $kept = new Scene($scene->id, $scene->game, $scene->title, $scene->openedAt, $scene->participants, $scene->turnMode, turnSince: $scene->openedAt, revision: 1);
        $this->store->saveScene($kept);

        return $kept;
    }

    /**
     * @throws SceneNotFound when no scene has the identifier
     */
    public function scene(string $id): Scene
    {
        return $this->store->scene($id) ?? throw SceneNotFound::withId($id);
    }

    /**
     * The scenes the member reads: every scene for the game master, the scenes they are invited to for a player.
     *
     * @return list<Scene> in the order they were opened
     *
     * @throws GameNotFound when no game has the identifier
     */
    public function scenes(string $game, string $member): array
    {
        $gameMaster = $this->game($game)->gameMaster;

        return array_values(array_filter(
            $this->store->scenes($game),
            static fn (Scene $scene): bool => $member === $gameMaster || $scene->isParticipant($member),
        ));
    }

    /**
     * Invites a player into an open scene; in ordered mode, they take their turn after the others.
     *
     * @throws SceneNotFound when no scene has the identifier
     * @throws NotAllowed    when the member inviting is not the game master
     * @throws PbpConflict   when the scene is archived, the member is not a player of the game or is already invited
     * @throws InvalidPbp    when the scene already has its 20 participants
     */
    public function invite(string $scene, string $member, string $by): Scene
    {
        $kept = $this->openSceneRunBy($scene, $by);
        $this->player($kept->game, $member);

        if ($kept->isParticipant($member)) {
            throw PbpConflict::because(\sprintf('"%s" is already in the scene "%s".', $member, $scene));
        }

        $invited = $kept->withParticipants([...$kept->participants, $member]);
        $this->store->saveScene($invited);

        return $invited;
    }

    /**
     * Takes a player out of an open scene: they no longer post in it nor read it, and their turn passes on.
     *
     * @throws SceneNotFound when no scene has the identifier
     * @throws NotAllowed    when the member is not the game master
     * @throws PbpConflict   when the scene is archived, or the player is not in it
     */
    public function uninvite(string $scene, string $member, string $by): Scene
    {
        $kept = $this->openSceneRunBy($scene, $by);

        if (!$kept->isParticipant($member)) {
            throw PbpConflict::because(\sprintf('"%s" is not in the scene "%s".', $member, $scene));
        }

        $left = $kept->withParticipants(array_values(array_diff($kept->participants, [$member])));
        $this->store->saveScene($left);

        return $left;
    }

    /**
     * Sends a post. A post in character or an emote speaks for the author's character, or for the non-player character
     * the game master names; a whisper names its recipients. In ordered mode, a player speaks in character only on their
     * turn, which then passes to the next player; out of character and whispers wait for no turn. Every
     * `[roll]...[/roll]` in the body is rolled now, for good.
     *
     * @param list<string> $recipients who reads a whisper, besides the game master
     * @param string|null  $npc        who the game master speaks for, in character
     *
     * @throws SceneNotFound when no scene has the identifier
     * @throws NotAllowed    when the author is neither the game master nor in the scene
     * @throws PbpConflict   when the scene is archived, the post is dated before the last one, a recipient is not in
     *                       the scene, or it is another player's turn
     * @throws InvalidPbp    when a value is out of its shape, a player names a non-player character, the game master
     *                       speaks in character without one, the game refuses links, a dice expression does not roll,
     *                       or the scene already holds its 10,000 posts
     */
    public function post(
        string $scene,
        string $author,
        PostKind $kind,
        string $body,
        DateTimeImmutable $at,
        array $recipients = [],
        bool $silent = false,
        ?string $npc = null,
    ): Post {
        $kept = $this->openOne($scene);
        $game = $this->game($kept->game);
        $isGameMaster = $author === $game->gameMaster;

        if (!$isGameMaster && !$kept->isParticipant($author)) {
            throw NotAllowed::because(\sprintf('"%s" is not in the scene "%s".', $author, $scene));
        }

        if ($at < $kept->lastActivity()) {
            throw PbpConflict::because(\sprintf('A post in the scene "%s" is dated at or after its last activity.', $scene));
        }

        if ($kept->posts >= Scene::MAX_POSTS) {
            throw InvalidPbp::because(\sprintf('A scene holds %d posts at most: open the next one.', Scene::MAX_POSTS));
        }

        foreach ($recipients as $recipient) {
            if ($recipient !== $game->gameMaster && !$kept->isParticipant($recipient)) {
                throw PbpConflict::because(\sprintf('"%s" is not in the scene "%s".', $recipient, $scene));
            }
        }

        [$character, $characterName] = $this->speaker($game, $author, $kind, $npc);
        $this->refuseLinks($game, $body);
        $turnIndex = $kept->turnIndex;
        $turnSince = $kept->turnSince ?? $kept->openedAt;

        if (!$isGameMaster && TurnMode::Ordered === $kept->turnMode && $kind->isInCharacter()) {
            $turn = $this->turnAt($kept, $game, $at);

            if ($turn?->member !== $author) {
                throw PbpConflict::because(\sprintf('It is not the turn of "%s" in the scene "%s".', $author, $scene));
            }

            $turnIndex = (array_flip($kept->participants)[$author] + 1) % \count($kept->participants);
            $turnSince = $at;
        }

        $post = new Post($scene, $kept->posts + 1, $author, $kind, $body, $at, $character, $characterName, $recipients, $this->roll($body), $silent);
        $this->store->addPost($post, $kept->afterPost($at, $turnIndex, $turnSince));

        return $post;
    }

    /**
     * Corrects the body of a post. A post that rolled dice is never edited, and an edit rolls none: the dice stay as
     * they fell, under the words they were rolled with.
     *
     * @throws SceneNotFound when no scene has the identifier
     * @throws PostNotFound  when the scene has no post at this place
     * @throws NotAllowed    when the member is not the author of the post
     * @throws PbpConflict   when the scene is archived, the post is hidden or rolled dice, or the new body writes a roll
     * @throws InvalidPbp    when the body is out of its shape, carries a link the game refuses, or is dated before
     *                       the post
     */
    public function edit(string $scene, int $sequence, string $author, string $body, DateTimeImmutable $at): Post
    {
        $kept = $this->openOne($scene);
        $post = $this->onePost($scene, $sequence);

        if ($post->author !== $author) {
            throw NotAllowed::because('Only its author edits a post.');
        }

        if ($post->isHidden() || [] !== $post->rolls || 1 === preg_match(self::ROLL, $body)) {
            throw PbpConflict::because('A hidden post, a post that rolled dice, or an edit that writes a roll is refused: post again instead.');
        }

        $this->refuseLinks($this->game($kept->game), $body);
        $edited = $post->edited($body, $at);
        $this->store->replacePost($edited);

        return $edited;
    }

    /**
     * Hides a post from the players, for moderation; the game master still reads it, with the reason.
     *
     * @throws SceneNotFound when no scene has the identifier
     * @throws PostNotFound  when the scene has no post at this place
     * @throws NotAllowed    when the member is not the game master
     * @throws PbpConflict   when the post is already hidden
     * @throws InvalidPbp    when the reason is too long
     */
    public function hide(string $scene, int $sequence, string $by, string $reason = ''): Post
    {
        $this->gameMaster($this->scene($scene)->game, $by);
        $post = $this->onePost($scene, $sequence);

        if ($post->isHidden()) {
            throw PbpConflict::because(\sprintf('The post %d of the scene "%s" is already hidden.', $sequence, $scene));
        }

        $hidden = $post->hidden($by, $reason);
        $this->store->replacePost($hidden);

        return $hidden;
    }

    /**
     * The thread of a scene as the member reads it: every post for the game master; for a player in the scene, every
     * post but the hidden ones and the whispers not theirs.
     *
     * @return list<Post> in their order
     *
     * @throws SceneNotFound when no scene has the identifier
     * @throws NotAllowed    when the member is neither the game master nor in the scene
     */
    public function thread(string $scene, string $member): array
    {
        $kept = $this->scene($scene);
        $gameMaster = $this->game($kept->game)->gameMaster;

        if ($member !== $gameMaster && !$kept->isParticipant($member)) {
            throw NotAllowed::because(\sprintf('"%s" is not in the scene "%s".', $member, $scene));
        }

        return array_values(array_filter($this->store->posts($scene), static fn (Post $post): bool => $post->isReadBy($member, $gameMaster)));
    }

    /**
     * Whose turn it is in an open scene played in order: the participant the turn rests with, or the next one not away
     * on a declared absence. Null in free mode, in an archived scene, or when every participant is away.
     *
     * @throws SceneNotFound when no scene has the identifier
     */
    public function turn(string $scene, DateTimeImmutable $at): ?Turn
    {
        $kept = $this->scene($scene);

        return $kept->isOpen() ? $this->turnAt($kept, $this->game($kept->game), $at) : null;
    }

    /**
     * Passes the turn of a late or silent player to the next one, from $at.
     *
     * @throws SceneNotFound when no scene has the identifier
     * @throws NotAllowed    when the member is not the game master
     * @throws PbpConflict   when the scene is archived, is played freely, or nobody holds the turn
     */
    public function skipTurn(string $scene, string $by, DateTimeImmutable $at): Scene
    {
        $kept = $this->openSceneRunBy($scene, $by);
        $turn = $this->turnAt($kept, $this->game($kept->game), $at);

        if (!$turn instanceof Turn) {
            throw PbpConflict::because(\sprintf('Nobody holds a turn in the scene "%s".', $scene));
        }

        $next = (array_flip($kept->participants)[$turn->member] + 1) % \count($kept->participants);
        $skipped = $kept->turnPassed($next, $at);
        $this->store->saveScene($skipped);

        return $skipped;
    }

    /**
     * Archives an open scene: it keeps its thread and takes no post until it is taken up again.
     *
     * @throws SceneNotFound when no scene has the identifier
     * @throws NotAllowed    when the member is not the game master
     * @throws PbpConflict   when the scene is already archived
     */
    public function archive(string $scene, string $by): Scene
    {
        $archived = $this->openSceneRunBy($scene, $by)->archived();
        $this->store->saveScene($archived);

        return $archived;
    }

    /**
     * Takes an archived scene up again, from $at: the turn starts over with the participant it rested with.
     *
     * @throws SceneNotFound when no scene has the identifier
     * @throws NotAllowed    when the member is not the game master
     * @throws PbpConflict   when the scene is open, or $at comes before its last activity
     */
    public function reopen(string $scene, string $by, DateTimeImmutable $at): Scene
    {
        $kept = $this->scene($scene);
        $this->gameMaster($kept->game, $by);

        if ($kept->isOpen() || $at < $kept->lastActivity()) {
            throw PbpConflict::because(\sprintf('The scene "%s" is taken up again once archived, after its last activity.', $scene));
        }

        $reopened = $kept->reopened($at);
        $this->store->saveScene($reopened);

        return $reopened;
    }

    /**
     * Archives every open scene of the game quiet for the days the game allows, as a scheduled task does.
     *
     * @return list<Scene> the scenes archived now
     *
     * @throws GameNotFound when no game has the identifier
     */
    public function archiveQuiet(string $game, DateTimeImmutable $now): array
    {
        $days = $this->game($game)->archiveAfterDays;
        $archived = [];

        foreach ($this->store->scenes($game) as $scene) {
            if ($scene->isOpen() && $scene->lastActivity()->modify(\sprintf('+%d days', $days)) <= $now) {
                $archived[] = $scene->archived();
                $this->store->saveScene(array_last($archived));
            }
        }

        return $archived;
    }

    /**
     * Where each player stands against the pace of the table. An open scene waits for a player on their turn in
     * ordered mode, and in free mode from the first post they read after their own last one; the player is late once
     * the pace has passed since the earliest wait, unless a declared absence covers $now.
     *
     * @return list<PaceStatus> in the order the players joined
     *
     * @throws GameNotFound when no game has the identifier
     */
    public function pace(string $game, DateTimeImmutable $now): array
    {
        $kept = $this->game($game);
        $scenes = $this->store->scenes($game);
        $statuses = [];

        foreach ($this->store->players($game) as $player) {
            $lastPostAt = null;
            $dueAt = null;

            foreach ($scenes as $scene) {
                $waiting = null;

                foreach ($this->store->posts($scene->id) as $post) {
                    if ($post->author === $player->member) {
                        $lastPostAt = max($lastPostAt ?? $post->postedAt, $post->postedAt);
                        $waiting = null;
                    } elseif (null === $waiting && $post->isReadBy($player->member, $kept->gameMaster)) {
                        $waiting = $post->postedAt;
                    }
                }

                $due = $this->dueIn($scene, $kept, $player->member, $waiting, $now);
                $dueAt = $due instanceof DateTimeImmutable ? min($dueAt ?? $due, $due) : $dueAt;
            }

            $absent = $this->isAbsent($game, $player->member, $now);
            $statuses[] = new PaceStatus($player->member, $lastPostAt, $dueAt, $absent, !$absent && null !== $dueAt && $now > $dueAt);
        }

        return $statuses;
    }

    /**
     * When the scene expects the member's post, or null when it waits for nothing from them.
     */
    private function dueIn(Scene $scene, Game $game, string $member, ?DateTimeImmutable $waitingSince, DateTimeImmutable $now): ?DateTimeImmutable
    {
        if (!$scene->isOpen() || !$scene->isParticipant($member)) {
            return null;
        }

        if (TurnMode::Ordered === $scene->turnMode) {
            $turn = $this->turnAt($scene, $game, $now);

            return $turn?->member === $member ? $turn->dueAt : null;
        }

        return $waitingSince?->modify(\sprintf('+%d hours', $game->paceHours));
    }

    private function turnAt(Scene $scene, Game $game, DateTimeImmutable $at): ?Turn
    {
        $count = \count($scene->participants);

        if (TurnMode::Ordered !== $scene->turnMode) {
            return null;
        }

        $since = $scene->turnSince ?? $scene->openedAt;

        for ($step = 0; $step < $count; ++$step) {
            $member = $scene->participants[($scene->turnIndex + $step) % $count];

            if (!$this->isAbsent($game->id, $member, $at)) {
                return new Turn($member, $since, $since->modify(\sprintf('+%d hours', $game->paceHours)));
            }
        }

        return null;
    }

    /**
     * Who a post speaks for: the author's character, or the non-player character the game master names.
     *
     * @return array{?string, ?string} the identifier of the character's sheet and its name
     */
    private function speaker(Game $game, string $author, PostKind $kind, ?string $npc): array
    {
        if (!$kind->isInCharacter() || $author === $game->gameMaster) {
            return [null, $npc];
        }

        if (null !== $npc) {
            throw InvalidPbp::because('Only the game master speaks for a non-player character.');
        }

        $player = $this->player($game->id, $author);

        return [$player->character, $player->characterName];
    }

    /**
     * @return list<Roll>
     *
     * @throws InvalidPbp when an expression is out of its shape or does not roll, or the post writes more than 20 rolls
     */
    private function roll(string $body): array
    {
        if (preg_match_all(self::ROLL, $body, $matches) > Post::MAX_ROLLS) {
            throw InvalidPbp::because(\sprintf('A post rolls %d dice expressions at most.', Post::MAX_ROLLS));
        }

        $rolls = [];

        foreach ($matches[1] as $notation) {
            Guard::text($notation, Roll::MAX_NOTATION_BYTES, 'A dice expression');

            try {
                $pool = $this->dice->parse($notation);
                $result = $this->dice->roll($pool, $this->randomizer);
            } catch (DiceException $exception) {
                throw InvalidPbp::because(\sprintf('The dice expression "%s" does not roll: %s', $notation, $exception->getMessage()));
            }

            $rolls[] = new Roll($notation, $pool->canonical(), $result->outputs(), $result->toArray());
        }

        return $rolls;
    }

    private function refuseLinks(Game $game, string $body): void
    {
        if (!$game->linksAllowed && 1 === preg_match(self::LINK, $body)) {
            throw InvalidPbp::because(\sprintf('The game "%s" takes no link in its posts.', $game->id));
        }
    }

    private function gameMaster(string $game, string $member): Game
    {
        $kept = $this->game($game);

        if ($member !== $kept->gameMaster) {
            throw NotAllowed::because(\sprintf('Only the game master of "%s" does this.', $game));
        }

        return $kept;
    }

    private function findPlayer(string $game, string $member): ?Player
    {
        foreach ($this->store->players($game) as $player) {
            if ($player->member === $member) {
                return $player;
            }
        }

        return null;
    }

    private function player(string $game, string $member): Player
    {
        return $this->findPlayer($game, $member) ?? throw PbpConflict::because(\sprintf('"%s" is not a player of the game "%s".', $member, $game));
    }

    private function openOne(string $scene): Scene
    {
        $kept = $this->scene($scene);

        if (!$kept->isOpen()) {
            throw PbpConflict::because(\sprintf('The scene "%s" is archived.', $scene));
        }

        return $kept;
    }

    private function openSceneRunBy(string $scene, string $by): Scene
    {
        $kept = $this->openOne($scene);
        $this->gameMaster($kept->game, $by);

        return $kept;
    }

    private function onePost(string $scene, int $sequence): Post
    {
        return $this->store->post($scene, $sequence) ?? throw PostNotFound::at($scene, $sequence);
    }
}
