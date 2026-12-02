<?php

declare(strict_types=1);

namespace Tilttek\ReadingQuests;

use DateTimeImmutable;
use Phil\ReadingProgress\Document;
use Phil\ReadingProgress\Progress;
use Phil\ReadingProgress\ProgressUpdate;
use Phil\ReadingProgress\ReadingCompleted;
use Phil\ReadingProgress\ReadingStarted;
use Phil\Resource\InvalidResource;
use Phil\Resource\ResourceReference;
use Tilttek\Activity\Activity;
use Tilttek\ReadingQuests\Exception\InvalidReadingQuest;

/**
 * Turns one step of reading — the progress before, the update `Progress::record()` gave — into the activities a quest
 * counts: `book.started` and `book.finished` from the events, `book.read` for the pages or minutes gained.
 *
 * Every activity has an idempotency key built from the reader, the book, the reading and, for an amount, the amount
 * reached: the same step given twice gives the same keys, and the journal counts it once. It keeps no state.
 */
final readonly class ReadingActivities
{
    /** How many times one reader may read one book again, each reading counted on its own. */
    public const int MAX_READINGS = 1_000;

    public function __construct(
        private ReadingMeasure $measure,
    ) {
    }

    public function measure(): ReadingMeasure
    {
        return $this->measure;
    }

    /**
     * @param string $readerId the reader identifier given to `Progress::record()`, a resource reference such as
     *                         `member:44`, which becomes the member of the activities
     * @param int    $reading  the reading of this book by this reader, from 1: a book read again from a new progress
     *                         counts again under the next number
     *
     * @return list<Activity> in the order started, read, finished; empty when the step gained nothing
     *
     * @throws InvalidReadingQuest when the book is not the document's, the reader is not a resource reference, the
     *                             reading is outside 1 to 1 000, or the book has no page count for a measure in pages
     */
    public function between(Book $book, Document $document, string $readerId, Progress $before, ProgressUpdate $update, DateTimeImmutable $at, int $reading = 1): array
    {
        if ($book->id !== $document->id) {
            throw InvalidReadingQuest::because(\sprintf('The book "%s" is not the document "%s".', $book->id, $document->id));
        }

        if ($reading < 1 || $reading > self::MAX_READINGS) {
            throw InvalidReadingQuest::because(\sprintf('A reading is numbered 1 to %d; %d is not.', self::MAX_READINGS, $reading));
        }

        try {
            $member = ResourceReference::fromString($readerId)->toString();
        } catch (InvalidResource $invalidResource) {
            throw InvalidReadingQuest::because(\sprintf('The reader "%s" is not a resource reference such as "member:44".', $readerId), $invalidResource);
        }

        $key = 'reading:'.hash('sha256', $member."\n".$book->id."\n".$reading);
        $object = 'book:'.$book->id;
        $facts = $book->context()->values;
        $started = null;
        $finished = null;

        foreach ($update->events as $event) {
            if ($event instanceof ReadingStarted) {
                $started = Activity::of($key.':started', $member, ReadingVerbs::STARTED, $event->startedAt, $object, context: $facts);
            } elseif ($event instanceof ReadingCompleted) {
                $finished = Activity::of($key.':finished', $member, ReadingVerbs::FINISHED, $event->completedAt, $object, context: $facts);
            }
        }

        $from = $this->measure->reached($book, $document, $before);
        $to = $this->measure->reached($book, $document, $update->progress);
        $activities = $started instanceof Activity ? [$started] : [];

        if ($to > $from) {
            $activities[] = Activity::of($key.':read:'.$to, $member, ReadingVerbs::READ, $at, $object, $to - $from, $book->context($this->measure->unit)->values);
        }

        if ($finished instanceof Activity) {
            $activities[] = $finished;
        }

        return $activities;
    }
}
