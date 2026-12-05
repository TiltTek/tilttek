<?php

declare(strict_types=1);

namespace Tilttek\LarpRulesQuiz\Tests\Unit;

use DateTimeImmutable;
use Override;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Random\Engine\Mt19937;
use Random\Randomizer;
use Symfony\Component\Clock\MockClock;
use Tilttek\LarpRulesQuiz\Attempt;
use Tilttek\LarpRulesQuiz\Clearance;
use Tilttek\LarpRulesQuiz\Drawer;
use Tilttek\LarpRulesQuiz\Event\RulesQuizPassed;
use Tilttek\LarpRulesQuiz\Event\RulesQuizToRetake;
use Tilttek\LarpRulesQuiz\Exception\InvalidRulesQuiz;
use Tilttek\LarpRulesQuiz\Exception\RulesQuizConflict;
use Tilttek\LarpRulesQuiz\Exception\RulesQuizRefused;
use Tilttek\LarpRulesQuiz\Feedback;
use Tilttek\LarpRulesQuiz\Outcome;
use Tilttek\LarpRulesQuiz\Progress;
use Tilttek\LarpRulesQuiz\Result;
use Tilttek\LarpRulesQuiz\RuleQuestion;
use Tilttek\LarpRulesQuiz\RulesQuiz;
use Tilttek\LarpRulesQuiz\RulesQuizzes;
use Tilttek\LarpRulesQuiz\Store\InMemoryProgressStore;
use Tilttek\LarpRulesQuiz\Store\InMemoryRulesQuizCatalog;
use Tilttek\LarpRulesQuiz\Tests\Unit\Fixture\Quizzes;
use Tilttek\LarpRulesQuiz\Tests\Unit\Fixture\RecordingDispatcher;
use Tilttek\LarpRulesQuiz\TopicState;
use Tilttek\Quiz\Answer\ChoiceAnswer;

#[CoversClass(RulesQuizzes::class)]
#[CoversClass(Feedback::class)]
#[CoversClass(Clearance::class)]
#[CoversClass(RulesQuizRefused::class)]
#[CoversClass(RulesQuizPassed::class)]
#[CoversClass(RulesQuizToRetake::class)]
final class RulesQuizzesTest extends TestCase
{
    private InMemoryProgressStore $store;

    private RecordingDispatcher $events;

    private MockClock $clock;

    #[Override]
    protected function setUp(): void
    {
        $this->store = new InMemoryProgressStore();
        $this->events = new RecordingDispatcher();
        $this->clock = new MockClock('2027-05-01 10:00:00 UTC');
    }

    public function testABegunAttemptAsksItsFirstQuestion(): void
    {
        $quizzes = $this->quizzes(Quizzes::safety());
        $attempt = $quizzes->begin('safety', 'member:7');

        self::assertSame(1, $attempt->number);
        self::assertCount(3, $attempt->questions);
        self::assertContains('stop-word', $attempt->questions);
        self::assertEquals(new DateTimeImmutable('2027-05-01 10:00:00 UTC'), $attempt->startedAt);
        self::assertSame($attempt->questions[0], $quizzes->current('safety', 'member:7')?->id());
        self::assertSame(1, $this->store->find('safety', 'member:7')?->version);
        self::assertSame([], $this->events->events);
    }

    public function testNoQuestionIsAskedBeforeAnAttempt(): void
    {
        self::assertNull($this->quizzes(Quizzes::safety())->current('safety', 'member:7'));
    }

    public function testEachAnswerExplainsTheRuleAndNamesTheNextQuestion(): void
    {
        $quizzes = $this->quizzes(Quizzes::safety());
        $attempt = $quizzes->begin('safety', 'member:7');
        $this->clock->sleep(30);
        $feedback = $quizzes->answer('safety', 'member:7', ChoiceAnswer::of('false'));

        self::assertSame($attempt->questions[0], $feedback->question->id());
        self::assertFalse($feedback->right);
        self::assertSame('The rule '.$attempt->questions[0].' explained.', $feedback->explanation());
        self::assertSame($attempt->questions[1], $feedback->next);
        self::assertNull($feedback->result);
        self::assertFalse($feedback->isLast());
        self::assertSame($attempt->questions[1], $quizzes->current('safety', 'member:7')?->id());
        self::assertSame(TopicState::Missed, $this->store->find('safety', 'member:7')?->memory->stateOf($feedback->question->topic));
        self::assertSame([], $this->events->events);
    }

    public function testTheFeedbackNamesTheSectionOfTheRule(): void
    {
        $quiz = new RulesQuiz('safety', '2027', [Quizzes::question('stop-word', 'calls', true, 'safety.calls')], 1, 1);
        $feedback = $this->quizzes($quiz)->answerAfterBegin('safety', 'member:7', ChoiceAnswer::of('true'));

        self::assertSame('safety.calls', $feedback->section());
    }

    public function testTheLastAnswerPassesRecordsThePassAndTellsIt(): void
    {
        $quizzes = $this->quizzes(Quizzes::safety());
        $quizzes->begin('safety', 'member:7');
        $quizzes->answer('safety', 'member:7', ChoiceAnswer::of('true'));
        $quizzes->answer('safety', 'member:7', ChoiceAnswer::of('true'));

        $this->clock->sleep(120);
        $feedback = $quizzes->answer('safety', 'member:7', ChoiceAnswer::of('true'));

        self::assertTrue($feedback->right);
        self::assertTrue($feedback->isLast());
        self::assertNull($feedback->next);
        self::assertSame(Outcome::Passed, $feedback->result?->outcome);
        self::assertSame(3, $feedback->result->right);
        self::assertEquals([new RulesQuizPassed('safety', 'member:7', '2027', 1)], $this->events->events);
        self::assertNull($quizzes->current('safety', 'member:7'));
        self::assertEquals($feedback->result, $quizzes->lastResult('safety', 'member:7'));

        $clearance = $quizzes->clearance('safety', 'member:7');

        self::assertTrue($clearance->isCleared());
        self::assertSame('safety', $clearance->quiz);
        self::assertSame('member:7', $clearance->participant);
        self::assertSame('2027', $clearance->rulesVersion);
        self::assertEquals(new DateTimeImmutable('2027-05-01 10:02:00 UTC'), $clearance->passedAt);
    }

    public function testTooFewRightAnswersAskForARetake(): void
    {
        $quizzes = $this->quizzes(Quizzes::safety());
        $quizzes->begin('safety', 'member:7');
        $quizzes->answer('safety', 'member:7', ChoiceAnswer::of('false'));
        $quizzes->answer('safety', 'member:7', ChoiceAnswer::of('false'));

        $feedback = $quizzes->answer('safety', 'member:7', ChoiceAnswer::of('true'));

        self::assertSame(Outcome::Retake, $feedback->result?->outcome);
        self::assertEquals([new RulesQuizToRetake('safety', 'member:7', '2027', 1)], $this->events->events);
        self::assertFalse($quizzes->clearance('safety', 'member:7')->isCleared());
        self::assertNull($quizzes->clearance('safety', 'member:7')->passedAt);
    }

    public function testRetakesAreUnlimitedAndAskTheMissedTopicFirst(): void
    {
        $quiz = new RulesQuiz('safety', '2027', [
            Quizzes::question('a', 'alpha'),
            Quizzes::question('b', 'beta'),
            Quizzes::question('c', 'gamma'),
        ], 1, 1);
        $quizzes = $this->quizzes($quiz);
        $first = $quizzes->begin('safety', 'member:7')->questions;
        $quizzes->answer('safety', 'member:7', ChoiceAnswer::of('false'));

        for ($number = 2; $number <= 4; ++$number) {
            $attempt = $quizzes->begin('safety', 'member:7');
            self::assertSame($number, $attempt->number);
            self::assertSame($first, $attempt->questions);
            $feedback = $quizzes->answer('safety', 'member:7', ChoiceAnswer::of('false'));
            self::assertSame(Outcome::Retake, $feedback->result?->outcome);
            self::assertEquals(new RulesQuizToRetake('safety', 'member:7', '2027', $number), $this->events->events[$number - 1]);
        }

        $quizzes->begin('safety', 'member:7');
        $quizzes->answer('safety', 'member:7', ChoiceAnswer::of('true'));

        self::assertTrue($quizzes->clearance('safety', 'member:7')->isCleared());
        self::assertSame(5, $this->store->find('safety', 'member:7')?->attempts);
        self::assertEquals(new RulesQuizPassed('safety', 'member:7', '2027', 5), $this->events->events[4]);

        // Once the missed topic is known, the next attempt asks a topic never met.
        $next = $quizzes->begin('safety', 'member:7')->questions;
        self::assertNotSame($first, $next);
    }

    public function testANewVersionOfTheRulesAsksToPassAgain(): void
    {
        $this->quizzes(Quizzes::safety('2027'))->passAll('safety', 'member:7');
        $quizzes = $this->quizzes(Quizzes::safety('2028'));
        $clearance = $quizzes->clearance('safety', 'member:7');

        self::assertFalse($clearance->isCleared());
        self::assertSame('2028', $clearance->rulesVersion);
    }

    public function testAnAttemptBegunOnOlderRulesIsRefused(): void
    {
        $this->quizzes(Quizzes::safety('2027'))->begin('safety', 'member:7');
        $quizzes = $this->quizzes(Quizzes::safety('2028'));

        try {
            $quizzes->current('safety', 'member:7');
            self::fail('A question of older rules was asked.');
        } catch (RulesQuizRefused $rulesQuizRefused) {
            self::assertSame('The rules of the quiz "safety" changed since the attempt 1 began: begin a new one.', $rulesQuizRefused->getMessage());
        }

        $this->expectException(RulesQuizRefused::class);
        $this->expectExceptionMessageIsOrContains('changed since the attempt 1 began');

        $quizzes->answer('safety', 'member:7', ChoiceAnswer::of('true'));
    }

    public function testAnAttemptWhoseQuestionLeftTheQuizIsRefused(): void
    {
        $first = new RulesQuiz('safety', '2027', [Quizzes::question('a', 'alpha', true)], 1, 1);
        $this->quizzes($first)->begin('safety', 'member:7');
        $quizzes = $this->quizzes(new RulesQuiz('safety', '2027', [Quizzes::question('b', 'beta')], 1, 1));

        $this->expectException(RulesQuizRefused::class);
        $this->expectExceptionMessageIsOrContains('changed since the attempt 1 began');

        $quizzes->answer('safety', 'member:7', ChoiceAnswer::of('true'));
    }

    public function testAnAnswerWithoutAnAttemptIsRefused(): void
    {
        $this->expectException(RulesQuizRefused::class);
        $this->expectExceptionMessageIsOrContains('"member:7" has no attempt under way at the rules quiz "safety": begin one first.');

        $this->quizzes(Quizzes::safety())->answer('safety', 'member:7', ChoiceAnswer::of('true'));
    }

    public function testAnAnswerOfAParticipantWhoseIdentifierIsNotOneIsRefused(): void
    {
        $this->expectException(InvalidRulesQuiz::class);
        $this->expectExceptionMessageIsOrContains('The identifier of a participant is');

        $this->quizzes(Quizzes::safety())->answer('safety', 'member 7', ChoiceAnswer::of('true'));
    }

    public function testAnAnswerAfterTheLastIsRefused(): void
    {
        $quizzes = $this->quizzes(Quizzes::safety());
        $quizzes->passAll('safety', 'member:7');

        $this->expectException(RulesQuizRefused::class);
        $this->expectExceptionMessageIsOrContains('has no attempt under way');

        $quizzes->answer('safety', 'member:7', ChoiceAnswer::of('true'));
    }

    public function testAnUnknownQuizIsRefused(): void
    {
        $quizzes = $this->quizzes(Quizzes::safety());

        foreach ([
            static fn (): mixed => $quizzes->begin('combat', 'member:7'),
            static fn (): mixed => $quizzes->current('combat', 'member:7'),
            static fn (): mixed => $quizzes->answer('combat', 'member:7', ChoiceAnswer::of('true')),
            static fn (): mixed => $quizzes->lastResult('combat', 'member:7'),
            static fn (): mixed => $quizzes->clearance('combat', 'member:7'),
        ] as $call) {
            try {
                $call();
                self::fail('An unknown quiz was taken.');
            } catch (RulesQuizRefused $rulesQuizRefused) {
                self::assertSame('No rules quiz has the identifier "combat".', $rulesQuizRefused->getMessage());
            }
        }
    }

    public function testAPassedParticipantMayTakeTheQuizAgainAndKeepsTheirPass(): void
    {
        $quizzes = $this->quizzes(Quizzes::safety());
        $quizzes->passAll('safety', 'member:7');

        $again = $quizzes->begin('safety', 'member:7');
        $quizzes->answer('safety', 'member:7', ChoiceAnswer::of('false'));

        self::assertSame(2, $again->number);
        self::assertTrue($quizzes->clearance('safety', 'member:7')->isCleared());
        self::assertNull($quizzes->lastResult('safety', 'member:7'));
    }

    public function testNoResultForAProgressWithoutAnAttempt(): void
    {
        $this->store->save(Progress::fromArray([...Progress::none('safety', 'member:7')->toArray(), 'version' => 1]));

        self::assertNull($this->quizzes(Quizzes::safety())->lastResult('safety', 'member:7'));
    }

    public function testNoResultBeforeAnAttempt(): void
    {
        self::assertNull($this->quizzes(Quizzes::safety())->lastResult('safety', 'member:7'));
    }

    public function testAConcurrentAnswerIsAConflict(): void
    {
        $quizzes = $this->quizzes(Quizzes::safety());
        $quizzes->begin('safety', 'member:7');

        $stale = $this->store->find('safety', 'member:7');
        self::assertInstanceOf(Progress::class, $stale);
        $quizzes->answer('safety', 'member:7', ChoiceAnswer::of('true'));

        $this->expectException(RulesQuizConflict::class);

        $this->store->save($stale->answer('calls', true, $this->clock->now()));
    }

    public function testErasingAParticipantForgetsTheirProgress(): void
    {
        $quizzes = $this->quizzes(Quizzes::safety());
        $quizzes->passAll('safety', 'member:7');

        self::assertSame(1, $quizzes->erase('member:7'));
        self::assertFalse($quizzes->clearance('safety', 'member:7')->isCleared());
        self::assertNull($this->store->find('safety', 'member:7'));
    }

    public function testItDrawsWithTheDrawerGiven(): void
    {
        $quiz = new RulesQuiz('q', '1', array_map(static fn (int $i): RuleQuestion => Quizzes::question('q'.$i, 't'.$i), range(1, 10)), 3, 1);
        $first = new RulesQuizzes(new InMemoryRulesQuizCatalog($quiz), new InMemoryProgressStore(), $this->events, $this->clock, new Drawer(new Randomizer(new Mt19937(11))))->begin('q', 'member:7');
        $second = new RulesQuizzes(new InMemoryRulesQuizCatalog($quiz), new InMemoryProgressStore(), $this->events, $this->clock, new Drawer(new Randomizer(new Mt19937(11))))->begin('q', 'member:7');

        self::assertSame($first->questions, $second->questions);
        self::assertInstanceOf(Attempt::class, new RulesQuizzes(new InMemoryRulesQuizCatalog($quiz), new InMemoryProgressStore(), $this->events, $this->clock)->begin('q', 'member:7'));
    }

    private function quizzes(RulesQuiz $quiz): RulesQuizzesHarness
    {
        return new RulesQuizzesHarness(new RulesQuizzes(new InMemoryRulesQuizCatalog($quiz), $this->store, $this->events, $this->clock));
    }
}

/**
 * The service with two shortcuts for the tests.
 *
 * @internal
 */
final readonly class RulesQuizzesHarness
{
    public function __construct(
        private RulesQuizzes $quizzes,
    ) {
    }

    public function begin(string $quiz, string $participant): Attempt
    {
        return $this->quizzes->begin($quiz, $participant);
    }

    public function current(string $quiz, string $participant): ?RuleQuestion
    {
        return $this->quizzes->current($quiz, $participant);
    }

    public function answer(string $quiz, string $participant, ChoiceAnswer $answer): Feedback
    {
        return $this->quizzes->answer($quiz, $participant, $answer);
    }

    public function lastResult(string $quiz, string $participant): ?Result
    {
        return $this->quizzes->lastResult($quiz, $participant);
    }

    public function clearance(string $quiz, string $participant): Clearance
    {
        return $this->quizzes->clearance($quiz, $participant);
    }

    public function erase(string $participant): int
    {
        return $this->quizzes->erase($participant);
    }

    public function answerAfterBegin(string $quiz, string $participant, ChoiceAnswer $answer): Feedback
    {
        $this->quizzes->begin($quiz, $participant);

        return $this->quizzes->answer($quiz, $participant, $answer);
    }

    /**
     * Begins an attempt and answers each of its questions right: every fixture question is true.
     */
    public function passAll(string $quiz, string $participant): void
    {
        $count = \count($this->quizzes->begin($quiz, $participant)->questions);

        for ($i = 0; $i < $count; ++$i) {
            $this->quizzes->answer($quiz, $participant, ChoiceAnswer::of('true'));
        }
    }
}
