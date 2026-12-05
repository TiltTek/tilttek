<?php

declare(strict_types=1);

namespace Tilttek\LarpRulesQuiz\Store;

use Override;
use Tilttek\LarpRulesQuiz\Contract\ProgressStoreInterface;
use Tilttek\LarpRulesQuiz\Exception\RulesQuizConflict;
use Tilttek\LarpRulesQuiz\Progress;

/**
 * The progresses held in memory, for tests and for a process that keeps nothing.
 */
final class InMemoryProgressStore implements ProgressStoreInterface
{
    /** @var array<string, array<string, Progress>> by participant, then by quiz */
    private array $progresses = [];

    #[Override]
    public function find(string $quiz, string $participant): ?Progress
    {
        return $this->progresses[$participant][$quiz] ?? null;
    }

    #[Override]
    public function save(Progress $progress): void
    {
        $stored = $this->progresses[$progress->participant][$progress->quiz]->version ?? 0;

        if ($stored !== $progress->version - 1) {
            throw RulesQuizConflict::at($progress->quiz, $progress->participant, $progress->version - 1, $stored);
        }

        $this->progresses[$progress->participant][$progress->quiz] = $progress;
    }

    #[Override]
    public function eraseParticipant(string $participant): int
    {
        $erased = \count($this->progresses[$participant] ?? []);
        unset($this->progresses[$participant]);

        return $erased;
    }
}
