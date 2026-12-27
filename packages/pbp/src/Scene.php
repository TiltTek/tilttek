<?php

declare(strict_types=1);

namespace Tilttek\Pbp;

use DateTimeImmutable;
use Tilttek\Pbp\Exception\InvalidPbp;
use Tilttek\Pbp\Internal\Guard;

/**
 * A scene thread: its game master invites the players who take part, the players post in turn or freely, and the
 * thread is archived once it goes quiet.
 */
final readonly class Scene
{
    public const int MAX_TITLE_BYTES = 200;

    public const int MAX_SUMMARY_BYTES = 2_000;

    public const int MAX_PARTICIPANTS = 20;

    public const int MAX_POSTS = 10_000;

    /**
     * @param list<string>           $participants   the players invited, in the order they take their turns; the game master
     *                                               is never one of them and reads every scene
     * @param int                    $turnIndex      the participant whose turn it is, in ordered mode
     * @param DateTimeImmutable|null $turnSince      when that turn began, null until the scene is kept
     * @param DateTimeImmutable|null $lastActivityAt null before the first post or reopening
     * @param int                    $posts          how many posts the scene holds; the next one takes the following number
     * @param int                    $revision       how many times the store has saved it: 0 for a scene not kept yet
     * @param string                 $summary        where the story stands, kept by the game master for everyone in the scene;
     *                                               empty for none
     *
     * @throws InvalidPbp when a value is out of its shape, or the scene does not hold together
     */
    public function __construct(
        public string $id,
        public string $game,
        public string $title,
        public DateTimeImmutable $openedAt,
        public array $participants = [],
        public TurnMode $turnMode = TurnMode::Free,
        public SceneStatus $status = SceneStatus::Open,
        public int $turnIndex = 0,
        public ?DateTimeImmutable $turnSince = null,
        public ?DateTimeImmutable $lastActivityAt = null,
        public int $posts = 0,
        public int $revision = 0,
        public string $summary = '',
    ) {
        Guard::identifier($id, 'a scene');
        Guard::identifier($game, 'a game');
        Guard::text($title, self::MAX_TITLE_BYTES, 'The title of a scene');
        Guard::range(\count($participants), 0, self::MAX_PARTICIPANTS, 'The participants of a scene');
        Guard::range($turnIndex, 0, max(0, \count($participants) - 1), 'The turn of a scene');
        Guard::range($posts, 0, self::MAX_POSTS, 'The posts of a scene');
        Guard::range($revision, 0, \PHP_INT_MAX, 'The revision of a scene');

        if ('' !== $summary) {
            Guard::text($summary, self::MAX_SUMMARY_BYTES, 'The summary of a scene', lines: true);
        }

        foreach ($participants as $participant) {
            Guard::identifier($participant, 'a participant');
        }

        if (array_unique($participants) !== $participants) {
            throw InvalidPbp::because('A scene invites each participant once.');
        }
    }

    public function isOpen(): bool
    {
        return SceneStatus::Open === $this->status;
    }

    public function isParticipant(string $member): bool
    {
        return \in_array($member, $this->participants, true);
    }

    /** The last post or reopening, or the opening of a scene quiet since. */
    public function lastActivity(): DateTimeImmutable
    {
        return $this->lastActivityAt ?? $this->openedAt;
    }

    /**
     * The scene with another list of participants. The turn stays with the same participant when they remain, and
     * otherwise passes to whoever now holds their place.
     *
     * @param list<string> $participants
     */
    public function withParticipants(array $participants): self
    {
        return $this->with(participants: $participants, turnIndex: $this->turnIndexAmong($participants));
    }

    /**
     * The scene after a post: one more, the last post now, and the turn where the post leaves it.
     */
    public function afterPost(DateTimeImmutable $at, int $turnIndex, DateTimeImmutable $turnSince): self
    {
        return $this->with(turnIndex: $turnIndex, turnSince: $turnSince, lastActivityAt: $at, posts: $this->posts + 1);
    }

    /** The scene with the turn passed to another participant, from $since. */
    public function turnPassed(int $turnIndex, DateTimeImmutable $since): self
    {
        return $this->with(turnIndex: $turnIndex, turnSince: $since);
    }

    public function summarized(string $summary): self
    {
        return $this->with(summary: $summary);
    }

    public function archived(): self
    {
        return $this->with(status: SceneStatus::Archived);
    }

    /**
     * The scene taken up again: open, the turn starting over from $at, and the quiet counted from then. Its
     * participants are those still seated at the game, the turn following them as in withParticipants().
     *
     * @param list<string> $participants
     */
    public function reopened(DateTimeImmutable $at, array $participants): self
    {
        return $this->with(participants: $participants, status: SceneStatus::Open, turnIndex: $this->turnIndexAmong($participants), turnSince: $at, lastActivityAt: $at);
    }

    /**
     * The scene as a member who is not its game master reads it: the posts they read, the last of them or the last
     * reopening, and no revision. The other counters move with whispers the member does not read; they stay in the
     * kept scene, and this one is never saved.
     */
    public function readAs(int $posts, ?DateTimeImmutable $lastActivityAt): self
    {
        return new self($this->id, $this->game, $this->title, $this->openedAt, $this->participants, $this->turnMode, $this->status, $this->turnIndex, $this->turnSince, $lastActivityAt, $posts, summary: $this->summary);
    }

    /**
     * The turn stays with the same participant when they remain, and otherwise passes to whoever now holds their place.
     *
     * @param list<string> $participants
     */
    private function turnIndexAmong(array $participants): int
    {
        $current = $this->participants[$this->turnIndex] ?? null;
        $kept = null === $current ? false : array_search($current, $participants, true);

        return false === $kept ? $this->turnIndex % max(1, \count($participants)) : $kept;
    }

    /**
     * The saved form of a scene, one revision on.
     *
     * @param list<string>|null $participants
     */
    private function with(
        ?array $participants = null,
        ?SceneStatus $status = null,
        ?int $turnIndex = null,
        ?DateTimeImmutable $turnSince = null,
        ?DateTimeImmutable $lastActivityAt = null,
        ?int $posts = null,
        ?string $summary = null,
    ): self {
        return new self(
            $this->id,
            $this->game,
            $this->title,
            $this->openedAt,
            $participants ?? $this->participants,
            $this->turnMode,
            $status ?? $this->status,
            $turnIndex ?? $this->turnIndex,
            $turnSince ?? $this->turnSince,
            $lastActivityAt ?? $this->lastActivityAt,
            $posts ?? $this->posts,
            $this->revision + 1,
            $summary ?? $this->summary,
        );
    }
}
