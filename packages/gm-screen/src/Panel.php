<?php

declare(strict_types=1);

namespace Tilttek\GmScreen;

use Tilttek\GmScreen\Exception\InvalidScreen;
use Tilttek\GmScreen\Internal\Identifier;
use Tilttek\GmScreen\Internal\Text;

/**
 * A panel of the screen, found by its key: rules or a note written by the game master, or reference tables or
 * conditions named by their keys in their index. It may be placed before or after another panel.
 */
final readonly class Panel
{
    /** The longest title, in characters. */
    public const int MAX_TITLE = 120;

    /** The longest text of rules or of a note, in characters. */
    public const int MAX_BODY = 20_000;

    /** The most tables or conditions one panel names. */
    public const int MAX_REFERENCES = 64;

    public string $title;

    /** The text of rules or of a note; empty on a panel of tables or conditions. */
    public string $body;

    /** @var list<string> the keys of the tables, or the identifiers of the conditions, in the order shown; empty on rules and notes */
    public array $references;

    /**
     * @param string       $key        1 to 64 letters, digits, "_", ".", ":" or "-", starting with a letter
     * @param string       $title      one line of 1 to `MAX_TITLE` characters
     * @param string       $body       the rules, 1 to `MAX_BODY` characters; a note, 0 to `MAX_BODY`; nothing on tables and
     *                                 conditions
     * @param list<string> $references 1 to `MAX_REFERENCES` distinct tables or conditions; none on rules and notes
     *
     * @throws InvalidScreen when a value is out of its shape or its bounds, or does not fit the kind
     */
    public function __construct(
        public string $key,
        public PanelKind $kind,
        string $title,
        string $body = '',
        array $references = [],
        public ?Placement $placement = null,
    ) {
        Identifier::key($key);
        $this->title = Text::line($title, self::MAX_TITLE, 'title of a panel');

        if ($kind->references()) {
            if ('' !== $body) {
                throw InvalidScreen::because(\sprintf('The panel %s shows %s: it holds no text.', $key, $kind->value));
            }

            $this->body = '';
            $this->references = Identifier::references($references, self::MAX_REFERENCES);
        } else {
            if ([] !== $references) {
                throw InvalidScreen::because(\sprintf('The panel %s holds a text: it names no table or condition.', $key));
            }

            $this->body = Text::block($body, self::MAX_BODY, 'text of a panel', PanelKind::Rules === $kind);
            $this->references = [];
        }

        if ($placement?->panel === $key) {
            throw InvalidScreen::because(\sprintf('The panel %s cannot be placed next to itself.', $key));
        }
    }

    /**
     * Rules of the table, never empty.
     *
     * @throws InvalidScreen
     */
    public static function rules(string $key, string $title, string $body, ?Placement $placement = null): self
    {
        return new self($key, PanelKind::Rules, $title, $body, placement: $placement);
    }

    /**
     * A free note, empty or not.
     *
     * @throws InvalidScreen
     */
    public static function note(string $key, string $title, string $body = '', ?Placement $placement = null): self
    {
        return new self($key, PanelKind::Note, $title, $body, placement: $placement);
    }

    /**
     * Reference tables, by their keys.
     *
     * @param list<string> $tables
     *
     * @throws InvalidScreen
     */
    public static function tables(string $key, string $title, array $tables, ?Placement $placement = null): self
    {
        return new self($key, PanelKind::Tables, $title, references: $tables, placement: $placement);
    }

    /**
     * Conditions, by their identifiers.
     *
     * @param list<string> $conditions
     *
     * @throws InvalidScreen
     */
    public static function conditions(string $key, string $title, array $conditions, ?Placement $placement = null): self
    {
        return new self($key, PanelKind::Conditions, $title, references: $conditions, placement: $placement);
    }

    /**
     * Whether the other panel has the same key, kind, title, text, entries and placement.
     */
    public function equals(self $other): bool
    {
        return $other->key === $this->key
            && $other->kind === $this->kind
            && $other->title === $this->title
            && $other->body === $this->body
            && $other->references === $this->references
            && ($this->placement?->equals($other->placement) ?? !$other->placement instanceof Placement);
    }

    /**
     * The panel placed elsewhere, or keeping the place it is given when null.
     *
     * @throws InvalidScreen when it is placed next to itself
     */
    public function withPlacement(?Placement $placement): self
    {
        return new self($this->key, $this->kind, $this->title, $this->body, $this->references, $placement);
    }
}
