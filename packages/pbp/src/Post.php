<?php

declare(strict_types=1);

namespace Tilttek\Pbp;

use DateTimeImmutable;
use Tilttek\Pbp\Exception\InvalidPbp;
use Tilttek\Pbp\Internal\Guard;

/**
 * A post in a scene thread, numbered from 1 in the order it was sent. A post in character carries the character it
 * speaks for, linked to its sheet; a whisper names its recipients; the dice it rolled stay with it.
 */
final readonly class Post
{
    public const int MAX_BODY_BYTES = 20_000;

    public const int MAX_RECIPIENTS = 20;

    public const int MAX_ROLLS = 20;

    public const int MAX_HIDDEN_REASON_BYTES = 500;

    /**
     * @param string|null  $character     the identifier of the player's character sheet; null for the non-player
     *                                    characters the game master voices, and out of character
     * @param string|null  $characterName who speaks or acts, required in character and refused out of it
     * @param list<string> $recipients    who reads a whisper besides its author and the game master
     * @param list<Roll>   $rolls         the dice rolled when the post was sent, in the order they were written
     * @param bool         $silent        true when the post notifies nobody, as a minor correction or a late aside
     * @param string|null  $hiddenBy      the game master who hid the post from the players, null while it shows
     *
     * @throws InvalidPbp when a value is out of its shape, or the post does not hold together
     */
    public function __construct(
        public string $scene,
        public int $sequence,
        public string $author,
        public PostKind $kind,
        public string $body,
        public DateTimeImmutable $postedAt,
        public ?string $character = null,
        public ?string $characterName = null,
        public array $recipients = [],
        public array $rolls = [],
        public bool $silent = false,
        public ?DateTimeImmutable $editedAt = null,
        public ?string $hiddenBy = null,
        public string $hiddenReason = '',
    ) {
        Guard::identifier($scene, 'a scene');
        Guard::range($sequence, 1, Scene::MAX_POSTS, 'The place of a post in its scene');
        Guard::identifier($author, 'the author of a post');
        Guard::text($body, self::MAX_BODY_BYTES, 'The body of a post', lines: true);
        Guard::range(\count($recipients), 0, self::MAX_RECIPIENTS, 'The recipients of a whisper');
        Guard::range(\count($rolls), 0, self::MAX_ROLLS, 'The dice rolls of a post');
        Guard::text($hiddenReason, self::MAX_HIDDEN_REASON_BYTES, 'The reason a post is hidden', blank: true);

        if (null !== $character) {
            Guard::identifier($character, 'a character');
        }

        if (null !== $characterName) {
            Guard::text($characterName, Player::MAX_CHARACTER_NAME_BYTES, 'The name of a character');
        }

        if ($kind->isInCharacter() !== (null !== $characterName) || (null !== $character && null === $characterName)) {
            throw InvalidPbp::because('A post in character or an emote names who speaks; a post out of character or a whisper names no character.');
        }

        foreach ($recipients as $recipient) {
            Guard::identifier($recipient, 'a recipient');
        }

        if ((PostKind::Whisper === $kind) === ([] === $recipients) || array_unique($recipients) !== $recipients || \in_array($author, $recipients, true)) {
            throw InvalidPbp::because('A whisper names its recipients, each once and never its author; another post names none.');
        }

        if ($editedAt instanceof DateTimeImmutable && $editedAt < $postedAt) {
            throw InvalidPbp::because('A post is edited after it is sent.');
        }

        if (null !== $hiddenBy) {
            Guard::identifier($hiddenBy, 'a game master');
        } elseif ('' !== $hiddenReason) {
            throw InvalidPbp::because('Only a hidden post has a reason to be hidden.');
        }
    }

    public function isHidden(): bool
    {
        return null !== $this->hiddenBy;
    }

    /**
     * Whether the member reads this post: the game master reads every post; the others read neither a hidden post nor
     * a whisper that is not theirs.
     */
    public function isReadBy(string $member, string $gameMaster): bool
    {
        if ($member === $gameMaster) {
            return true;
        }

        if ($this->isHidden()) {
            return false;
        }

        return PostKind::Whisper !== $this->kind || $member === $this->author || \in_array($member, $this->recipients, true);
    }

    public function edited(string $body, DateTimeImmutable $at): self
    {
        return new self($this->scene, $this->sequence, $this->author, $this->kind, $body, $this->postedAt, $this->character, $this->characterName, $this->recipients, $this->rolls, $this->silent, $at, $this->hiddenBy, $this->hiddenReason);
    }

    public function hidden(string $by, string $reason): self
    {
        return new self($this->scene, $this->sequence, $this->author, $this->kind, $this->body, $this->postedAt, $this->character, $this->characterName, $this->recipients, $this->rolls, $this->silent, $this->editedAt, $by, $reason);
    }
}
