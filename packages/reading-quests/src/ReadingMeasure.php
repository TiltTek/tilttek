<?php

declare(strict_types=1);

namespace Tilttek\ReadingQuests;

use Phil\ReadingProgress\Document;
use Phil\ReadingProgress\Progress;
use Tilttek\ReadingQuests\Exception\InvalidReadingQuest;

/**
 * How the site counts an amount of reading: in the pages of the printed book, or in minutes at a set reading speed.
 *
 * Both are read on the furthest percent of `phil/reading-progress`, never on the time a page stays on screen: a reader
 * who leaves a tab open gains nothing, and one who reads offline gains it all once the position arrives.
 */
final readonly class ReadingMeasure
{
    public const int MAX_CHARACTERS_PER_MINUTE = Document::MAX_CHARACTERS_PER_MINUTE;

    private function __construct(
        public ReadingUnit $unit,
        public ?int $charactersPerMinute,
    ) {
    }

    /**
     * The printed pages: every book counted needs its page count; the reading speed is null.
     */
    public static function pages(): self
    {
        return new self(ReadingUnit::Pages, null);
    }

    /**
     * The minutes of a reader at `$charactersPerMinute`, the length of the document divided by that speed, rounded up.
     *
     * @throws InvalidReadingQuest when the speed is outside 1 to 100 000 characters a minute
     */
    public static function minutes(int $charactersPerMinute = 1_000): self
    {
        if ($charactersPerMinute < 1 || $charactersPerMinute > self::MAX_CHARACTERS_PER_MINUTE) {
            throw InvalidReadingQuest::because(\sprintf('A reading speed is 1 to %d characters a minute; %d is not.', self::MAX_CHARACTERS_PER_MINUTE, $charactersPerMinute));
        }

        return new self(ReadingUnit::Minutes, $charactersPerMinute);
    }

    /**
     * The amount the whole book counts.
     *
     * @throws InvalidReadingQuest when the measure is in pages and the book has no page count
     */
    public function total(Book $book, Document $document): int
    {
        if (null !== $this->charactersPerMinute) {
            return intdiv($document->length + $this->charactersPerMinute - 1, $this->charactersPerMinute);
        }

        return $book->pages ?? throw InvalidReadingQuest::because(\sprintf('The book "%s" has no page count: give it one, or measure in minutes.', $book->id));
    }

    /**
     * What a reading of the book started now counts, to be kept with its progress.
     *
     * @throws InvalidReadingQuest when the measure is in pages and the book has no page count
     */
    public function of(Book $book, Document $document): ReadingTotal
    {
        return new ReadingTotal($this->unit, $this->total($book, $document));
    }

    /**
     * The amount reached at a progress, by the page count and the length of today: see `ReadingTotal::reached()`.
     *
     * @throws InvalidReadingQuest when the measure is in pages and the book has no page count
     */
    public function reached(Book $book, Document $document, Progress $progress): int
    {
        return $this->of($book, $document)->reached($progress);
    }
}
