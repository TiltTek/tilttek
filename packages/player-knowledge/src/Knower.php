<?php

declare(strict_types=1);

namespace Tilttek\PlayerKnowledge;

use Tilttek\PlayerKnowledge\Exception\InvalidKnowledge;
use Tilttek\PlayerKnowledge\Internal\Identifier;

/**
 * One who knows a secret: a character or a player by their identifier, or every character or every player of the
 * campaign — "*" —, those who join later included.
 */
final readonly class Knower
{
    /** The identifier that stands for every character, or every player, of the campaign. */
    public const string EVERYONE = '*';

    private function __construct(public KnowerKind $kind, public string $id)
    {
    }

    /**
     * @throws InvalidKnowledge when the identifier is not one
     */
    public static function character(string $id): self
    {
        return new self(KnowerKind::Character, Identifier::check($id, 'a character'));
    }

    /**
     * @throws InvalidKnowledge when the identifier is not one
     */
    public static function player(string $id): self
    {
        return new self(KnowerKind::Player, Identifier::check($id, 'a player'));
    }

    /** Every character of the campaign, those who join later included. */
    public static function allCharacters(): self
    {
        return new self(KnowerKind::Character, self::EVERYONE);
    }

    /** Every player of the campaign, those who join later included. */
    public static function allPlayers(): self
    {
        return new self(KnowerKind::Player, self::EVERYONE);
    }

    /**
     * Reads back a key written by key(): "character:wren", "player:*".
     *
     * @throws InvalidKnowledge when the text is not a key
     */
    public static function fromKey(string $key): self
    {
        $parts = explode(':', $key, 2);
        $kind = KnowerKind::tryFrom($parts[0]);
        $id = $parts[1] ?? '';

        if (null === $kind) {
            throw InvalidKnowledge::because('The key of a knower starts with "character:" or "player:".');
        }

        if (self::EVERYONE === $id) {
            return new self($kind, self::EVERYONE);
        }

        return KnowerKind::Character === $kind ? self::character($id) : self::player($id);
    }

    /** The knower as one text, "character:wren" or "player:*", which fromKey() reads back. */
    public function key(): string
    {
        return $this->kind->value.':'.$this->id;
    }

    /** Whether it stands for every character, or every player, of the campaign. */
    public function isEveryone(): bool
    {
        return self::EVERYONE === $this->id;
    }

    public function equals(self $other): bool
    {
        return $this->kind === $other->kind && $this->id === $other->id;
    }
}
