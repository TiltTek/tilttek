<?php

declare(strict_types=1);

namespace Tilttek\LarpRulesQuiz;

use Psr\Clock\ClockInterface;
use Psr\EventDispatcher\EventDispatcherInterface;
use Tilttek\LarpRulesQuiz\Contract\ProgressStoreInterface;
use Tilttek\LarpRulesQuiz\Contract\RulesQuizCatalogInterface;
use Tilttek\LarpRulesQuiz\Event\RulesQuizPassed;
use Tilttek\LarpRulesQuiz\Event\RulesQuizToRetake;
use Tilttek\LarpRulesQuiz\Exception\InvalidRulesQuiz;
use Tilttek\LarpRulesQuiz\Exception\RulesQuizConflict;
use Tilttek\LarpRulesQuiz\Exception\RulesQuizRefused;
use Tilttek\Quiz\Contract\Answer;

/**
 * The rules quiz a participant takes before their first game: begin an attempt, answer its questions one at a time,
 * reading the explanation of each rule right after, and take it again as many times as needed to pass. A check-in desk
 * reads the clearance: passed on the current version of the rules, or not yet.
 *
 * It keeps no state between calls: the progress lives in the store, each call reads it and saves it once.
 */
final readonly class RulesQuizzes
{
    public function __construct(
        private RulesQuizCatalogInterface $quizzes,
        private ProgressStoreInterface $progresses,
        private EventDispatcherInterface $events,
        private ClockInterface $clock,
        private Drawer $drawer = new Drawer(),
    ) {
    }

    /**
     * Begins an attempt for the participant, with questions drawn from what they missed and never met first. An
     * attempt left unfinished is dropped and counts for nothing; a participant who passed may take the quiz again.
     *
     * @throws RulesQuizRefused  when no quiz has this identifier
     * @throws RulesQuizConflict when another request changed the progress first
     * @throws InvalidRulesQuiz  when the participant's identifier is not one
     */
    public function begin(string $quiz, string $participant): Attempt
    {
        $taken = $this->quiz($quiz);
        $progress = $this->progress($taken->id, $participant);
        $attempt = Attempt::begin($progress->attempts + 1, $taken, $this->drawer->draw($taken, $progress->memory), $this->clock->now());
        $this->progresses->save($progress->begin($attempt));

        return $attempt;
    }

    /**
     * The question to answer now, or null when no attempt is under way.
     *
     * @throws RulesQuizRefused when no quiz has this identifier, or the rules changed since the attempt began
     */
    public function current(string $quiz, string $participant): ?RuleQuestion
    {
        $taken = $this->quiz($quiz);
        $attempt = $this->progresses->find($taken->id, $participant)?->open();

        if (!$attempt instanceof Attempt) {
            return null;
        }

        $this->checkRules($taken, $attempt);

        return $taken->question($attempt->asking());
    }

    /**
     * Answers the current question of the participant's attempt. The feedback tells whether the answer was right,
     * explains the rule and names the next question; the last answer also gives the result, records a pass, and
     * dispatches `RulesQuizPassed` or `RulesQuizToRetake`.
     *
     * @throws RulesQuizRefused  when no attempt is under way, or the rules changed since it began
     * @throws RulesQuizConflict when another request answered first
     * @throws InvalidRulesQuiz  when the participant's identifier is not one
     */
    public function answer(string $quiz, string $participant, Answer $answer): Feedback
    {
        $taken = $this->quiz($quiz);
        $progress = $this->progress($taken->id, $participant);
        $attempt = $progress->open();

        if (!$attempt instanceof Attempt) {
            throw RulesQuizRefused::because(\sprintf('"%s" has no attempt under way at the rules quiz "%s": begin one first.', $participant, $taken->id));
        }

        $this->checkRules($taken, $attempt);
        $question = $taken->question($attempt->asking());
        $right = $question->isRight($answer);
        $now = $this->clock->now();
        $after = $progress->answer($question->topic, $right, $now);
        $this->progresses->save($after);
        $finished = $attempt->answer($right, $now);
        $result = $finished->result();

        if ($result instanceof Result) {
            $this->events->dispatch($result->passed()
                ? new RulesQuizPassed($taken->id, $after->participant, $finished->rulesVersion, $finished->number)
                : new RulesQuizToRetake($taken->id, $after->participant, $finished->rulesVersion, $finished->number));
        }

        return new Feedback($question, $right, $finished->current(), $result);
    }

    /**
     * The result of the participant's last finished attempt, or null when none is finished. It is for the participant
     * and the organizers: show it to no one else.
     *
     * @throws RulesQuizRefused when no quiz has this identifier
     */
    public function lastResult(string $quiz, string $participant): ?Result
    {
        return $this->progresses->find($this->quiz($quiz)->id, $participant)?->attempt?->result();
    }

    /**
     * Whether the participant passed the quiz on its current version of the rules.
     *
     * @throws RulesQuizRefused when no quiz has this identifier
     */
    public function clearance(string $quiz, string $participant): Clearance
    {
        $taken = $this->quiz($quiz);
        $pass = $this->progresses->find($taken->id, $participant)?->pass;

        return new Clearance(
            $taken->id,
            $participant,
            $taken->rulesVersion,
            $pass?->rulesVersion === $taken->rulesVersion ? $pass->at : null,
        );
    }

    /**
     * Forgets everything of the participant in every quiz, and tells how many progresses were erased.
     */
    public function erase(string $participant): int
    {
        return $this->progresses->eraseParticipant($participant);
    }

    private function quiz(string $quiz): RulesQuiz
    {
        return $this->quizzes->find($quiz) ?? throw RulesQuizRefused::unknownQuiz($quiz);
    }

    private function progress(string $quiz, string $participant): Progress
    {
        return $this->progresses->find($quiz, $participant) ?? Progress::none($quiz, $participant);
    }

    private function checkRules(RulesQuiz $quiz, Attempt $attempt): void
    {
        if ($attempt->rulesVersion !== $quiz->rulesVersion || !$quiz->has($attempt->asking())) {
            throw RulesQuizRefused::because(\sprintf('The rules of the quiz "%s" changed since the attempt %d began: begin a new one.', $quiz->id, $attempt->number));
        }
    }
}
