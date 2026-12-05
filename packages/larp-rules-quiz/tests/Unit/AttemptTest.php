<?php

declare(strict_types=1);

namespace Tilttek\LarpRulesQuiz\Tests\Unit;

use DateTimeImmutable;
use Override;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tilttek\LarpRulesQuiz\Attempt;
use Tilttek\LarpRulesQuiz\Exception\InvalidRulesQuiz;
use Tilttek\LarpRulesQuiz\Outcome;
use Tilttek\LarpRulesQuiz\Result;
use Tilttek\LarpRulesQuiz\RulesQuiz;
use Tilttek\LarpRulesQuiz\Tests\Unit\Fixture\Quizzes;

#[CoversClass(Attempt::class)]
#[CoversClass(Result::class)]
final class AttemptTest extends TestCase
{
    private DateTimeImmutable $at;

    #[Override]
    protected function setUp(): void
    {
        $this->at = new DateTimeImmutable('2027-05-01T10:00:00.250+00:00');
    }

    public function testItBeginsWithTheQuestionsDrawnAndCopiesThePassMark(): void
    {
        $attempt = Attempt::begin(1, Quizzes::safety(), ['night', 'stop-word', 'pyro'], $this->at);

        self::assertSame(1, $attempt->number);
        self::assertSame('2027', $attempt->rulesVersion);
        self::assertSame(['night', 'stop-word', 'pyro'], $attempt->questions);
        self::assertSame(['stop-word'], $attempt->mandatory);
        self::assertSame(2, $attempt->passMark);
        self::assertSame([], $attempt->answers);
        self::assertSame($this->at, $attempt->startedAt);
        self::assertNull($attempt->finishedAt);
        self::assertFalse($attempt->isFinished());
        self::assertSame('night', $attempt->current());
        self::assertSame('night', $attempt->asking());
        self::assertSame('stop-word', $attempt->answer(true, $this->at)->asking());
        self::assertNull($attempt->result());
    }

    public function testEachAnswerMovesToTheNextQuestionAndTheLastFinishesIt(): void
    {
        $attempt = Attempt::begin(2, Quizzes::safety(), ['night', 'stop-word', 'pyro'], $this->at);
        $later = $this->at->modify('+1 minute');
        $first = $attempt->answer(true, $later);

        self::assertSame([], $attempt->answers);
        self::assertSame(['night' => true], $first->answers);
        self::assertSame('stop-word', $first->current());
        self::assertFalse($first->isFinished());

        $last = $first->answer(true, $later)->answer(false, $later);

        self::assertSame(['night' => true, 'stop-word' => true, 'pyro' => false], $last->answers);
        self::assertNull($last->current());
        self::assertTrue($last->isFinished());
        self::assertSame($later, $last->finishedAt);
        self::assertSame($this->at, $last->startedAt);
        self::assertSame(2, $last->number);
        self::assertSame(['stop-word'], $last->mandatory);
        self::assertSame(2, $last->passMark);
        self::assertSame('2027', $last->rulesVersion);
        self::assertSame(['night', 'stop-word', 'pyro'], $last->questions);
    }

    public function testItPassesOnEnoughRightAnswers(): void
    {
        $result = $this->finished([true, true, false])->result();

        self::assertInstanceOf(Result::class, $result);
        self::assertSame(Outcome::Passed, $result->outcome);
        self::assertTrue($result->passed());
        self::assertSame(2, $result->right);
        self::assertSame(3, $result->asked);
        self::assertSame(2, $result->passMark);
        self::assertSame(['pyro'], $result->missed);
        self::assertSame([], $result->missedMandatory);
    }

    public function testItAsksForARetakeOnTooFewRightAnswers(): void
    {
        $result = $this->finished([false, true, false])->result();

        self::assertInstanceOf(Result::class, $result);
        self::assertSame(Outcome::Retake, $result->outcome);
        self::assertFalse($result->passed());
        self::assertSame(1, $result->right);
        self::assertSame(['night', 'pyro'], $result->missed);
    }

    public function testAMissedMandatoryQuestionAsksForARetakeWhateverTheCount(): void
    {
        $result = $this->finished([true, false, true])->result();

        self::assertInstanceOf(Result::class, $result);
        self::assertSame(Outcome::Retake, $result->outcome);
        self::assertSame(2, $result->right);
        self::assertSame(['stop-word'], $result->missed);
        self::assertSame(['stop-word'], $result->missedMandatory);
    }

    public function testItListsTheMissedMandatoryQuestionsFromTheFirstPosition(): void
    {
        $result = $this->finished([false, false, true])->result();

        self::assertInstanceOf(Result::class, $result);
        self::assertSame(['night', 'stop-word'], $result->missed);
        self::assertSame(['stop-word'], $result->missedMandatory);
    }

    public function testItTellsMissedQuestionsWithNumericIdentifiersAsText(): void
    {
        $quiz = new RulesQuiz('q', '1', [Quizzes::question('12', 'a', true), Quizzes::question('13', 'b')], 2, 1);
        $result = Attempt::begin(1, $quiz, ['12', '13'], $this->at)->answer(false, $this->at)->answer(false, $this->at)->result();

        self::assertInstanceOf(Result::class, $result);
        self::assertSame(['12', '13'], $result->missed);
        self::assertSame(['12'], $result->missedMandatory);
    }

    public function testAFinishedAttemptAsksNothing(): void
    {
        $this->expectException(InvalidRulesQuiz::class);
        $this->expectExceptionMessageIsOrContains('The attempt 1 is finished.');

        $this->finished([true, false, true])->asking();
    }

    public function testItRefusesAnAnswerOnceFinished(): void
    {
        $this->expectException(InvalidRulesQuiz::class);
        $this->expectExceptionMessageIsOrContains('The attempt 1 is finished.');

        $this->finished([true, true, true])->answer(true, $this->at);
    }

    /**
     * @return iterable<string, array{int, list<string>, string}>
     */
    public static function badBeginnings(): iterable
    {
        yield 'number 0' => [0, ['night', 'stop-word', 'pyro'], 'The number of an attempt starts at 1; 0 is not one.'];
        yield 'too few questions' => [1, ['night', 'stop-word'], 'An attempt at the rules quiz "safety" asks 3 different questions.'];
        yield 'too many questions' => [1, ['night', 'stop-word', 'pyro', 'pause'], 'An attempt at the rules quiz "safety" asks 3 different questions.'];
        yield 'a question twice' => [1, ['stop-word', 'night', 'night'], 'An attempt at the rules quiz "safety" asks 3 different questions.'];
        yield 'an unknown question' => [1, ['stop-word', 'night', 'archery'], 'The rules quiz "safety" holds no question "archery".'];
        yield 'no mandatory question' => [1, ['pause', 'night', 'pyro'], 'An attempt at the rules quiz "safety" asks each of its mandatory questions.'];
    }

    /**
     * @param list<string> $questions
     */
    #[DataProvider('badBeginnings')]
    public function testItRefusesABadBeginning(int $number, array $questions, string $message): void
    {
        $this->expectException(InvalidRulesQuiz::class);
        $this->expectExceptionMessageIsOrContains($message);

        Attempt::begin($number, Quizzes::safety(), $questions, $this->at);
    }

    public function testItReadsWhatItWrites(): void
    {
        $open = Attempt::begin(3, Quizzes::safety(), ['night', 'stop-word', 'pyro'], $this->at)->answer(true, $this->at);
        $finished = $open->answer(false, $this->at->modify('+90 seconds'))->answer(true, $this->at->modify('+2 minutes'));

        self::assertSame([
            'number' => 3,
            'rules_version' => '2027',
            'questions' => ['night', 'stop-word', 'pyro'],
            'mandatory' => ['stop-word'],
            'pass_mark' => 2,
            'answers' => ['night' => true],
            'started_at' => '2027-05-01T10:00:00.250+00:00',
            'finished_at' => null,
        ], $open->toArray());
        self::assertSame('2027-05-01T10:02:00.250+00:00', $finished->toArray()['finished_at']);
        self::assertEquals($open, Attempt::fromArray($open->toArray()));
        self::assertEquals($finished, Attempt::fromArray($finished->toArray()));
        self::assertEquals($finished->result(), Attempt::fromArray($finished->toArray())->result());
    }

    public function testItReadsNumericQuestionIdentifiersAsText(): void
    {
        $quiz = new RulesQuiz('q', '1', [Quizzes::question('12', 'a'), Quizzes::question('13', 'b')], 2, 1);
        $attempt = Attempt::begin(1, $quiz, ['12', '13'], $this->at)->answer(true, $this->at);
        $decoded = json_decode(json_encode($attempt->toArray(), \JSON_THROW_ON_ERROR), true, 8, \JSON_THROW_ON_ERROR);
        self::assertIsArray($decoded);
        $read = Attempt::fromArray($decoded);

        self::assertSame([true], array_values($read->answers));
        self::assertSame(['12'], array_map(strval(...), array_keys($read->answers)));
        self::assertSame('13', $read->current());
    }

    /**
     * @return iterable<string, array{array<mixed>}>
     */
    public static function badStoredAttempts(): iterable
    {
        $valid = [
            'number' => 1,
            'rules_version' => '2027',
            'questions' => ['night', 'stop-word', 'pyro'],
            'mandatory' => ['stop-word'],
            'pass_mark' => 2,
            'answers' => ['night' => true],
            'started_at' => '2027-05-01T10:00:00.250+00:00',
            'finished_at' => null,
        ];
        $finished = [...$valid, 'answers' => ['night' => true, 'stop-word' => true, 'pyro' => false], 'finished_at' => '2027-05-01T10:05:00.000+00:00'];

        yield 'number 0' => [[...$valid, 'number' => 0]];
        yield 'number not an integer' => [[...$valid, 'number' => '1']];
        yield 'no version' => [[...$valid, 'rules_version' => null]];
        yield 'version not an identifier' => [[...$valid, 'rules_version' => '20 27']];
        yield 'pass mark not an integer' => [[...$valid, 'pass_mark' => '2']];
        yield 'pass mark 0' => [[...$valid, 'pass_mark' => 0]];
        yield 'pass mark above the questions' => [[...$valid, 'pass_mark' => 4]];
        yield 'start not text' => [[...$valid, 'started_at' => 12]];
        yield 'start not a time' => [[...$valid, 'started_at' => '2027-05-01 10:00']];
        yield 'end not text' => [[...$finished, 'finished_at' => 12]];
        yield 'end not a time' => [[...$finished, 'finished_at' => 'yesterday']];
        yield 'questions not a list' => [[...$valid, 'questions' => ['a' => 'night']]];
        yield 'question not text' => [[...$valid, 'questions' => ['night', 2, 'pyro']]];
        yield 'question not text, none mandatory' => [[...$valid, 'questions' => ['night', 2, 'pyro'], 'mandatory' => []]];
        yield 'question not an identifier, none mandatory' => [[...$valid, 'questions' => ['night', 'stop word', 'pyro'], 'mandatory' => []]];
        yield 'mandatory question not an identifier' => [[...$valid, 'questions' => ['night', 'stop word', 'pyro'], 'mandatory' => ['stop word']]];
        yield 'question not an identifier' => [[...$valid, 'questions' => ['night', 'stop word', 'pyro']]];
        yield 'no question' => [[...$valid, 'questions' => [], 'mandatory' => [], 'answers' => [], 'pass_mark' => 1]];
        yield 'a question twice' => [[...$valid, 'questions' => ['night', 'stop-word', 'night']]];
        yield 'mandatory not a list' => [[...$valid, 'mandatory' => 'stop-word']];
        yield 'mandatory not asked' => [[...$valid, 'mandatory' => ['pause']]];
        yield 'answers not a list' => [[...$valid, 'answers' => 'night']];
        yield 'answers out of order' => [[...$valid, 'answers' => ['stop-word' => true]]];
        yield 'answer not a boolean' => [[...$valid, 'answers' => ['night' => 1]]];
        yield 'more answers than questions' => [[...$finished, 'answers' => ['night' => true, 'stop-word' => true, 'pyro' => false, 'extra' => true]]];
        yield 'finished with a question left' => [[...$valid, 'finished_at' => '2027-05-01T10:05:00.000+00:00']];
        yield 'every answer given but not finished' => [[...$finished, 'finished_at' => null]];
    }

    /**
     * @param array<mixed> $stored
     */
    #[DataProvider('badStoredAttempts')]
    public function testItRefusesABadStoredAttempt(array $stored): void
    {
        $this->expectException(InvalidRulesQuiz::class);

        Attempt::fromArray($stored);
    }

    public function testItReadsAStoredAttemptOfOneHundredQuestions(): void
    {
        $questions = array_map(static fn (int $i): string => 'q'.$i, range(1, 100));
        $stored = ['number' => 1, 'rules_version' => '1', 'questions' => $questions, 'mandatory' => [], 'pass_mark' => 100, 'answers' => [], 'started_at' => '2027-05-01T10:00:00.000+00:00'];

        self::assertSame('q1', Attempt::fromArray($stored)->current());

        $this->expectException(InvalidRulesQuiz::class);

        Attempt::fromArray([...$stored, 'questions' => [...$questions, 'q101']]);
    }

    public function testItReadsAStoredAttemptThatPassesOnOne(): void
    {
        $stored = ['number' => 1, 'rules_version' => '1', 'questions' => ['a', 'b'], 'mandatory' => [], 'pass_mark' => 1, 'answers' => [], 'started_at' => '2027-05-01T10:00:00.000+00:00'];

        self::assertSame(1, Attempt::fromArray($stored)->passMark);
        self::assertSame(2, Attempt::fromArray([...$stored, 'pass_mark' => 2])->passMark);
    }

    /**
     * @param list<bool> $answers
     */
    private function finished(array $answers): Attempt
    {
        $attempt = Attempt::begin(1, Quizzes::safety(), ['night', 'stop-word', 'pyro'], $this->at);

        foreach ($answers as $right) {
            $attempt = $attempt->answer($right, $this->at);
        }

        return $attempt;
    }
}
