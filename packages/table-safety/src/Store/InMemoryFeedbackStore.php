<?php

declare(strict_types=1);

namespace Tilttek\TableSafety\Store;

use Closure;
use DateTimeImmutable;
use Override;
use Phil\Resource\ResourceReference;
use Tilttek\TableSafety\Contract\FeedbackStore;
use Tilttek\TableSafety\Feedback\Feedback;

/**
 * The stars and wishes in memory, for tests and for a process that keeps nothing. A session's feedback is listed in
 * the order of the participants' references, not of their answers.
 */
final class InMemoryFeedbackStore implements FeedbackStore
{
    /** @var array<string, array<string, array<string, Feedback>>> by table, session, then participant */
    private array $feedback = [];

    #[Override]
    public function save(Feedback $feedback): void
    {
        $given = $this->feedback[$feedback->table->toString()][$feedback->session] ?? [];
        $participant = $feedback->participant->toString();
        /** @var list<int> $places */
        $places = array_column($given, 'place');
        $place = $given[$participant]->place ?? 1 + max([0, ...$places]);

        $this->feedback[$feedback->table->toString()][$feedback->session][$participant] = $feedback->placed($place);
    }

    #[Override]
    public function ofSession(ResourceReference $table, string $session): array
    {
        $feedback = $this->feedback[$table->toString()][$session] ?? [];
        ksort($feedback, \SORT_STRING);

        return array_values($feedback);
    }

    #[Override]
    public function ofParticipant(ResourceReference $participant): array
    {
        $found = [];

        foreach ($this->feedback as $sessions) {
            foreach ($sessions as $feedback) {
                if (isset($feedback[$participant->toString()])) {
                    $found[] = $feedback[$participant->toString()];
                }
            }
        }

        return $found;
    }

    #[Override]
    public function eraseParticipant(ResourceReference $participant): int
    {
        return $this->takeOut(static fn (Feedback $given): bool => $given->participant->equals($participant));
    }

    #[Override]
    public function purge(DateTimeImmutable $before): int
    {
        return $this->takeOut(static fn (Feedback $given): bool => $given->givenAt < $before);
    }

    /**
     * @param Closure(Feedback): bool $leaves
     */
    private function takeOut(Closure $leaves): int
    {
        $taken = 0;

        foreach ($this->feedback as $table => $sessions) {
            foreach ($sessions as $session => $feedback) {
                $left = [];
                $named = false;

                foreach ($feedback as $given) {
                    if (!$given->isVacated() && $leaves($given)) {
                        $given = $given->vacated();
                        ++$taken;
                    }

                    $named = $named || !$given->isVacated();
                    $left[$given->participant->toString()] = $given;
                }

                $this->feedback[$table][$session] = $named ? $left : [];
            }
        }

        return $taken;
    }
}
