<?php

declare(strict_types=1);

namespace Tilttek\LarpRulesQuiz\Tests\Benchmark;

use DateTimeImmutable;
use Psr\Clock\ClockInterface;
use Psr\EventDispatcher\EventDispatcherInterface;
use Tilttek\LarpRulesQuiz\Attempt;
use Tilttek\LarpRulesQuiz\Drawer;
use Tilttek\LarpRulesQuiz\Memory;
use Tilttek\LarpRulesQuiz\Progress;
use Tilttek\LarpRulesQuiz\RuleQuestion;
use Tilttek\LarpRulesQuiz\RulesQuiz;
use Tilttek\LarpRulesQuiz\RulesQuizzes;
use Tilttek\LarpRulesQuiz\Store\InMemoryProgressStore;
use Tilttek\LarpRulesQuiz\Store\InMemoryRulesQuizCatalog;
use Tilttek\Quiz\Answer\ChoiceAnswer;
use Tilttek\Quiz\Question\SingleChoiceQuestion;

/**
 * What the hot paths cost on the largest quiz, 500 questions on 250 topics drawing 100 with 10 mandatory: a draw
 * against a full memory, an answer through the service, and a progress read back from its stored form.
 */
final class RulesQuizBench
{
    private readonly RulesQuiz $quiz;

    private readonly Memory $memory;

    private readonly Drawer $drawer;

    /** @var array<string, mixed> */
    private readonly array $stored;

    private readonly RulesQuizzes $quizzes;

    private int $participant = 0;

    public function __construct()
    {
        $questions = [];

        for ($i = 0; $i < RulesQuiz::MOST_QUESTIONS; ++$i) {
            $questions[] = new RuleQuestion(SingleChoiceQuestion::trueOrFalse('q'.$i, 'Is rule '.$i.' true?', true), 't'.($i % 250), str_repeat('Explained. ', 50), 'section.'.$i, $i < 10);
        }

        $this->quiz = new RulesQuiz('bench', '2027', $questions, RulesQuiz::MOST_DRAWN, 80);
        $memory = Memory::empty();

        for ($i = 0; $i < 250; ++$i) {
            $memory = $memory->with('t'.$i, 0 === $i % 3);
        }

        $this->memory = $memory;
        $this->drawer = new Drawer();
        $progress = Progress::none('bench', 'member:1');
        $progress = $progress->begin(Attempt::begin(1, $this->quiz, $this->drawer->draw($this->quiz, $memory), new DateTimeImmutable()));

        for ($i = 0; $i < 99; ++$i) {
            $progress = $progress->answer('t'.$i, true, new DateTimeImmutable());
        }

        $this->stored = $progress->toArray();
        $this->quizzes = $this->service();
    }

    public function benchDraw(): void
    {
        $this->drawer->draw($this->quiz, $this->memory);
    }

    public function benchBeginAndAnswer(): void
    {
        $participant = 'member:'.++$this->participant;
        $this->quizzes->begin('bench', $participant);
        $this->quizzes->answer('bench', $participant, ChoiceAnswer::of('true'));
    }

    public function benchReadStoredProgress(): void
    {
        Progress::fromArray($this->stored);
    }

    private function service(): RulesQuizzes
    {
        return new RulesQuizzes(
            new InMemoryRulesQuizCatalog($this->quiz),
            new InMemoryProgressStore(),
            new class implements EventDispatcherInterface {
                public function dispatch(object $event): object
                {
                    return $event;
                }
            },
            new class implements ClockInterface {
                public function now(): DateTimeImmutable
                {
                    return new DateTimeImmutable();
                }
            },
        );
    }
}
