<?php

declare(strict_types=1);

namespace Tilttek\ReadingQuests;

use DateTimeImmutable;
use Phil\ReadingProgress\Document;
use Phil\ReadingProgress\Position;
use Phil\ReadingProgress\Progress;
use Tilttek\Activity\Journal;
use Tilttek\ReadingQuests\Exception\InvalidReadingQuest;
use Tilttek\ReadingQuests\Exception\UnknownBook;

/**
 * Records a position of reading and the activities it gives, in one call: the application then stores the progress
 * and dispatches its events. It keeps no state between calls.
 */
final readonly class ReadingRecorder
{
    public function __construct(
        private Journal $journal,
        private BookShelfInterface $shelf,
        private ReadingActivities $activities,
    ) {
    }

    /**
     * Records that `$readerId` is at `$position` in `$document` at `$at`, from the progress `$before` stored for this
     * reading, then records the activities of the step in the journal.
     *
     * The journal is written first: when it refuses an activity, nothing is to be stored, and the same call made again
     * with the same progress counts nothing twice. The application runs this call and the write of the progress in
     * one transaction, so that a progress refused at its version leaves no credit in the journal.
     *
     * @param ReadingTotal|null $total the `total` of the update that started this reading, stored with its progress;
     *                                 null for a reading that has none yet
     *
     * @throws UnknownBook         when the shelf holds no book of the document
     * @throws InvalidReadingQuest see `ReadingActivities::between()`
     */
    public function record(Progress $before, Document $document, string $readerId, Position $position, DateTimeImmutable $at, int $completionPercent = 100, int $reading = 1, ?ReadingTotal $total = null): ReadingUpdate
    {
        $book = $this->shelf->get($document->id);
        $update = $before->record($document, $readerId, $position, $at, $completionPercent);
        $total ??= $this->activities->measure()->of($book, $document);
        $appended = [];
        $gained = 0;

        foreach ($this->activities->between($book, $document, $readerId, $before, $update, $at, $reading, $total) as $activity) {
            $entry = $this->journal->record($activity);
            $appended[] = $entry;

            if ($entry->new && ReadingVerbs::READ === $activity->verb->value) {
                $gained += $activity->quantity;
            }
        }

        return new ReadingUpdate($update, $total, $appended, $gained);
    }
}
