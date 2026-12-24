<?php

declare(strict_types=1);

namespace Tilttek\ReadingQuestsBundle\Application;

use Phil\ReadingProgress\Document;
use Phil\ReadingProgress\Exception\InvalidPosition;
use Phil\ReadingProgress\Exception\InvalidProgress;
use Phil\ReadingProgress\Position;
use Psr\Clock\ClockInterface;
use Psr\EventDispatcher\EventDispatcherInterface;
use Tilttek\ReadingQuests\Exception\InvalidReadingQuest;
use Tilttek\ReadingQuests\Exception\UnknownBook;
use Tilttek\ReadingQuests\ReadingRecorder;
use Tilttek\ReadingQuests\ReadingUpdate;
use Tilttek\ReadingQuestsBundle\Domain\Exception\ReadingConflict;
use Tilttek\ReadingQuestsBundle\Domain\Repository\ReadingRepository;
use Tilttek\ReadingQuestsBundle\Domain\ValueObject\StoredReading;

/**
 * Records where a reader is in a book: the stored reading read, the position and its activities recorded by
 * `ReadingRecorder`, the reading stored at its new progress, then `ReadingStarted` and `ReadingCompleted` dispatched.
 *
 * The time is the clock's, never the browser's. The journal and the reading are written as one unit of the repository:
 * a request that meets a conflict stores nothing and credits nothing, its journal entries undone with the transaction
 * when the journal shares the readings' connection, and the same position recorded again counts nothing twice. It keeps
 * no state between calls.
 */
final readonly class ReadingTracker
{
    public function __construct(
        private ReadingRepository $readings,
        private ReadingRecorder $recorder,
        private ClockInterface $clock,
        private ?EventDispatcherInterface $dispatcher = null,
        private int $completionPercent = 100,
    ) {
    }

    /**
     * @param string $reader the reader, a resource reference such as `member:44`
     *
     * @throws UnknownBook         when the shelf holds no book of the document
     * @throws InvalidReadingQuest when the reader is not a resource reference, or the book has no page count for a
     *                             measure in pages
     * @throws InvalidPosition     when the document holds no block of the position
     * @throws InvalidProgress     when the completion percent is outside 1 to 100
     * @throws ReadingConflict     when another request stored the same reading first
     */
    public function record(string $reader, Document $document, Position $position): ReadingUpdate
    {
        $reader = Readers::reference($reader);
        $stored = $this->readings->current($reader, $document->id) ?? StoredReading::first();
        $update = $this->readings->atomically(function () use ($reader, $document, $position, $stored): ReadingUpdate {
            $update = $this->recorder->record($stored->progress, $document, $reader, $position, $this->clock->now(), $this->completionPercent, $stored->reading, $stored->total);
            $this->readings->save($reader, $document->id, $stored->withProgress($update->update->progress, $update->total));

            return $update;
        });

        foreach ($update->update->events as $event) {
            $this->dispatcher?->dispatch($event);
        }

        return $update;
    }

    /**
     * The latest reading of the book by the reader, the first one not started when the reader never opened it.
     *
     * @throws InvalidReadingQuest when the reader is not a resource reference
     */
    public function current(string $reader, string $book): StoredReading
    {
        return $this->readings->current(Readers::reference($reader), $book) ?? StoredReading::first();
    }

    /**
     * Starts the next reading of a book the reader finished: its positions count again under the next number.
     *
     * @throws InvalidReadingQuest when the reader is not a resource reference, has not finished the book, or has read
     *                             it the most times a reader may
     * @throws ReadingConflict     when another request started it first
     */
    public function readAgain(string $reader, string $book): StoredReading
    {
        $reader = Readers::reference($reader);
        $current = $this->readings->current($reader, $book);

        if (!$current instanceof StoredReading || !$current->progress->isCompleted()) {
            throw InvalidReadingQuest::because(\sprintf('"%s" reads the book "%s" again once finished.', $reader, $book));
        }

        return $this->readings->save($reader, $book, $current->next());
    }
}
