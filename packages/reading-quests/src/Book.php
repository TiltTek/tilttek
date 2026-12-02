<?php

declare(strict_types=1);

namespace Tilttek\ReadingQuests;

use Phil\ReadingProgress\Document;
use Tilttek\Activity\Context;
use Tilttek\Activity\Exception\InvalidActivity;
use Tilttek\ReadingQuests\Exception\InvalidReadingQuest;

/**
 * A book a reading quest can count: the identifier of its `Document`, its printed page count when it has one, and the
 * facts a challenge reads — a genre, a game system, where the author comes from, a rules supplement.
 *
 * The facts are copied into the context of every activity the book gives, so a quest step selects books by them.
 */
final readonly class Book
{
    public const int MAX_PAGES = 100_000;

    /** The context holds at most 16 entries; the library adds `unit` to the activities of reading. */
    public const int MAX_FACTS = Context::MAX_ENTRIES - 1;

    /** The fact name the library sets itself on the activities of reading. */
    public const string UNIT_FACT = 'unit';

    /**
     * @param array<string, bool|int|string> $facts
     */
    public function __construct(
        public string $id,
        public ?int $pages = null,
        public array $facts = [],
    ) {
        if (1 !== preg_match(Document::ID_PATTERN, $id)) {
            throw InvalidReadingQuest::because('A book identifier is the identifier of its document: 1 to 128 letters, digits, "_", ".", ":" or "-", not starting with a punctuation mark.');
        }

        if (null !== $pages && ($pages < 1 || $pages > self::MAX_PAGES)) {
            throw InvalidReadingQuest::because(\sprintf('A book has 1 to %d pages; "%s" has %d.', self::MAX_PAGES, $id, $pages));
        }

        self::checkFacts($facts, \sprintf('The book "%s"', $id));
    }

    /**
     * The facts as an activity context, with `unit` when the activity counts an amount.
     */
    public function context(?ReadingUnit $unit = null): Context
    {
        $facts = $this->facts;

        if ($unit instanceof ReadingUnit) {
            $facts[self::UNIT_FACT] = $unit->value;
        }

        return new Context($facts);
    }

    /**
     * Checks facts a book holds or a step selects by: at most 15, named as a context entry, `unit` reserved, booleans,
     * integers or strings of at most 100 bytes.
     *
     * @param array<mixed> $facts
     *
     * @return array<string, bool|int|string> the facts, checked
     *
     * @throws InvalidReadingQuest
     */
    public static function checkFacts(array $facts, string $owner): array
    {
        if (\count($facts) > self::MAX_FACTS) {
            throw InvalidReadingQuest::because(\sprintf('%s has at most %d facts; it has %d.', $owner, self::MAX_FACTS, \count($facts)));
        }

        if (\array_key_exists(self::UNIT_FACT, $facts)) {
            throw InvalidReadingQuest::because(\sprintf('%s cannot set the fact "unit": the library sets it on the activities of reading.', $owner));
        }

        $checked = [];

        foreach ($facts as $name => $value) {
            if (!\is_string($name)) {
                throw InvalidReadingQuest::because(\sprintf('%s has a fact named %d; a fact name starts with a letter.', $owner, $name));
            }

            if (!\is_bool($value) && !\is_int($value) && !\is_string($value)) {
                throw InvalidReadingQuest::because(\sprintf('%s gives the fact "%s" a value that is not a boolean, an integer or a string.', $owner, $name));
            }

            $checked[$name] = $value;
        }

        try {
            new Context($checked);
        } catch (InvalidActivity $invalidActivity) {
            throw InvalidReadingQuest::because(\sprintf('%s has a fact out of shape: %s', $owner, $invalidActivity->getMessage()), $invalidActivity);
        }

        return $checked;
    }
}
