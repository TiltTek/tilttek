<?php

declare(strict_types=1);

namespace Tilttek\ReadingQuests\Tests\Benchmark;

use DateTimeImmutable;
use Phil\ReadingProgress\Block;
use Phil\ReadingProgress\Document;
use Phil\ReadingProgress\Position;
use Phil\ReadingProgress\Progress;
use Phil\ReadingProgress\ProgressUpdate;
use Tilttek\ReadingQuests\Book;
use Tilttek\ReadingQuests\InMemoryBookShelf;
use Tilttek\ReadingQuests\ReadingActivities;
use Tilttek\ReadingQuests\ReadingMeasure;

/**
 * What one position of reading costs on the hot path, for the largest document: find the book on a shelf of 100 000
 * books, record the position, and build the activities it gives, in pages and in minutes.
 */
final readonly class ReadingBench
{
    private InMemoryBookShelf $shelf;

    private Document $document;

    private Progress $before;

    private ProgressUpdate $update;

    private DateTimeImmutable $at;

    private Position $position;

    private ReadingActivities $pages;

    private ReadingActivities $minutes;

    public function __construct()
    {
        $books = [];

        for ($i = 0; $i < InMemoryBookShelf::MAX_BOOKS; ++$i) {
            $books[] = new Book('book-'.$i, 1 + $i % 900, ['system' => 'bench', 'level' => $i % 20]);
        }

        $this->shelf = new InMemoryBookShelf($books);
        $blocks = [];

        for ($i = 0; $i < Document::MAX_BLOCKS; ++$i) {
            $blocks[] = new Block('b'.$i, str_repeat('x', 199));
        }

        $this->document = new Document('book-99999', $blocks);
        $this->at = new DateTimeImmutable('2026-12-01 10:00:00 UTC');
        $this->before = Progress::none()->record($this->document, 'member:44', $this->document->positionAt('b5000'), $this->at->modify('-1 hour'))->progress;
        $this->position = $this->document->positionAt('b15000', 20);
        $this->update = $this->before->record($this->document, 'member:44', $this->position, $this->at);
        $this->pages = new ReadingActivities(ReadingMeasure::pages());
        $this->minutes = new ReadingActivities(ReadingMeasure::minutes());
    }

    public function benchPages(): void
    {
        $book = $this->shelf->get($this->document->id);
        $update = $this->before->record($this->document, 'member:44', $this->position, $this->at);
        $this->pages->between($book, $this->document, 'member:44', $this->before, $update, $this->at);
    }

    public function benchMinutes(): void
    {
        $this->minutes->between($this->shelf->get($this->document->id), $this->document, 'member:44', $this->before, $this->update, $this->at);
    }
}
