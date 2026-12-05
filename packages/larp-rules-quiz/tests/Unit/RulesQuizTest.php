<?php

declare(strict_types=1);

namespace Tilttek\LarpRulesQuiz\Tests\Unit;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tilttek\LarpRulesQuiz\Exception\InvalidRulesQuiz;
use Tilttek\LarpRulesQuiz\RulesQuiz;
use Tilttek\LarpRulesQuiz\Tests\Unit\Fixture\Quizzes;
use Tilttek\Quiz\Answer\ChoiceAnswer;
use Tilttek\Quiz\Exception\InvalidQuiz;
use Tilttek\Quiz\Question\MultipleChoiceQuestion;
use Tilttek\Quiz\Question\SingleChoiceQuestion;

#[CoversClass(RulesQuiz::class)]
final class RulesQuizTest extends TestCase
{
    public function testItHoldsItsQuestionsByIdentifierAndItsMandatoryOnes(): void
    {
        $quiz = Quizzes::safety();

        self::assertSame('safety', $quiz->id);
        self::assertSame('2027', $quiz->rulesVersion);
        self::assertSame(['stop-word', 'pause', 'night', 'pyro'], array_keys($quiz->questions));
        self::assertSame(['stop-word'], $quiz->mandatory);
        self::assertSame(3, $quiz->draw);
        self::assertSame(2, $quiz->passMark);
        self::assertTrue($quiz->has('night'));
        self::assertFalse($quiz->has('archery'));
        self::assertSame('night', $quiz->question('night')->id());
    }

    public function testItTellsAnUnknownQuestion(): void
    {
        $this->expectException(InvalidRulesQuiz::class);
        $this->expectExceptionMessageIsOrContains('The rules quiz "safety" holds no question "archery".');

        Quizzes::safety()->question('archery');
    }

    public function testItDrawsAsManyQuestionsAsItHoldsAndPassesOnAllOfThem(): void
    {
        $quiz = Quizzes::safety(draw: 4, passMark: 4);

        self::assertSame(4, $quiz->draw);
        self::assertSame(4, $quiz->passMark);
        self::assertSame(1, Quizzes::safety(draw: 1, passMark: 1)->draw);
    }

    public function testItDrawsAtMostOneHundredQuestions(): void
    {
        $questions = [];

        for ($i = 0; $i < 101; ++$i) {
            $questions[] = Quizzes::question('q'.$i, 't'.$i);
        }

        self::assertSame(RulesQuiz::MOST_DRAWN, new RulesQuiz('long', '1', $questions, RulesQuiz::MOST_DRAWN, 1)->draw);

        $this->expectException(InvalidRulesQuiz::class);
        $this->expectExceptionMessageIsOrContains('The rules quiz "long" draws 1 to 100 questions, and no more than it holds (101); 101 asked.');

        new RulesQuiz('long', '1', $questions, RulesQuiz::MOST_DRAWN + 1, 1);
    }

    public function testItHoldsAtMostFiveHundredQuestions(): void
    {
        $questions = static function (int $count): iterable {
            for ($i = 0; $i < $count; ++$i) {
                yield Quizzes::question('q'.$i, 't'.$i);
            }
        };

        self::assertCount(RulesQuiz::MOST_QUESTIONS, new RulesQuiz('bank', '1', $questions(RulesQuiz::MOST_QUESTIONS), 1, 1)->questions);

        $this->expectException(InvalidRulesQuiz::class);
        $this->expectExceptionMessageIsOrContains('The rules quiz "bank" holds at most 500 questions.');

        new RulesQuiz('bank', '1', $questions(RulesQuiz::MOST_QUESTIONS + 1), 1, 1);
    }

    /**
     * @return iterable<string, array{int, int, string}>
     */
    public static function badCounts(): iterable
    {
        yield 'no question drawn' => [0, 1, 'The rules quiz "safety" draws 1 to 100 questions, and no more than it holds (4); 0 asked.'];
        yield 'more drawn than held' => [5, 1, 'and no more than it holds (4); 5 asked.'];
        yield 'no right answer to pass' => [3, 0, 'The pass mark of the rules quiz "safety" is 1 to 3 right answers; 0 asked.'];
        yield 'more right answers than drawn' => [3, 4, 'The pass mark of the rules quiz "safety" is 1 to 3 right answers; 4 asked.'];
    }

    #[DataProvider('badCounts')]
    public function testItRefusesBadCounts(int $draw, int $passMark, string $message): void
    {
        $this->expectException(InvalidRulesQuiz::class);
        $this->expectExceptionMessageIsOrContains($message);

        Quizzes::safety(draw: $draw, passMark: $passMark);
    }

    public function testItDrawsAtLeastItsMandatoryQuestions(): void
    {
        $questions = [Quizzes::question('a', 'x', true), Quizzes::question('b', 'y', true), Quizzes::question('c', 'z')];

        self::assertSame(['a', 'b'], new RulesQuiz('q', '1', $questions, 2, 1)->mandatory);

        $this->expectException(InvalidRulesQuiz::class);
        $this->expectExceptionMessageIsOrContains('The rules quiz "q" draws 1 questions, fewer than its 2 mandatory ones.');

        new RulesQuiz('q', '1', $questions, 1, 1);
    }

    public function testItRefusesAQuestionTwice(): void
    {
        $this->expectException(InvalidRulesQuiz::class);
        $this->expectExceptionMessageIsOrContains('Two questions of the rules quiz "q" are "a".');

        new RulesQuiz('q', '1', [Quizzes::question('a', 'x'), Quizzes::question('a', 'y')], 1, 1);
    }

    public function testItRefusesBadIdentifiers(): void
    {
        try {
            new RulesQuiz('a quiz', '1', [Quizzes::question('a', 'x')], 1, 1);
            self::fail('A quiz identifier with a space passed.');
        } catch (InvalidRulesQuiz $invalidRulesQuiz) {
            self::assertStringContainsString('The identifier of a rules quiz is', $invalidRulesQuiz->getMessage());
        }

        $this->expectException(InvalidRulesQuiz::class);
        $this->expectExceptionMessageIsOrContains('The identifier of a version of the rules is');

        new RulesQuiz('quiz', '', [Quizzes::question('a', 'x')], 1, 1);
    }

    public function testItReadsAQuizFromAConfiguration(): void
    {
        $quiz = RulesQuiz::fromArray('gn-2027', [
            'rules_version' => '2027.1',
            'draw' => 3,
            'pass_mark' => 2,
            'questions' => [
                'stop-word' => [
                    'topic' => 'safety',
                    'prompt' => 'What stops the game at once?',
                    'choices' => ['cut' => 'Saying "cut"', 'pause' => 'Raising a hand'],
                    'correct' => 'cut',
                    'explanation' => 'Anyone may say "cut".',
                    'section' => 'safety.calls',
                    'mandatory' => true,
                ],
                'gear' => [
                    'topic' => 'props',
                    'prompt' => 'What may you fight with?',
                    'choices' => ['foam' => 'Foam', 'latex' => 'Latex', 'steel' => 'Steel'],
                    'correct' => ['foam', 'latex'],
                    'explanation' => 'Foam and latex only.',
                ],
                'night' => [
                    'topic' => 'combat',
                    'prompt' => 'Fighting is allowed after dark.',
                    'truth' => false,
                    'explanation' => 'No fighting after dark.',
                ],
                7 => [
                    'topic' => 'camp',
                    'prompt' => 'Campfires are allowed.',
                    'truth' => true,
                    'true_label' => 'Yes',
                    'false_label' => 'No',
                    'explanation' => 'In the pits only.',
                ],
            ],
        ]);

        self::assertSame('gn-2027', $quiz->id);
        self::assertSame('2027.1', $quiz->rulesVersion);
        self::assertSame(3, $quiz->draw);
        self::assertSame(2, $quiz->passMark);
        self::assertSame(['stop-word'], $quiz->mandatory);

        $stop = $quiz->question('stop-word');
        self::assertInstanceOf(SingleChoiceQuestion::class, $stop->question);
        self::assertSame('What stops the game at once?', $stop->question->prompt());
        self::assertSame('Saying "cut"', $stop->question->choices['cut']->label);
        self::assertSame('safety', $stop->topic);
        self::assertSame('Anyone may say "cut".', $stop->explanation);
        self::assertSame('safety.calls', $stop->section);
        self::assertTrue($stop->mandatory);
        self::assertTrue($stop->isRight(ChoiceAnswer::of('cut')));

        $gear = $quiz->question('gear');
        self::assertInstanceOf(MultipleChoiceQuestion::class, $gear->question);
        self::assertFalse($gear->question->partialCredit);
        self::assertFalse($gear->mandatory);
        self::assertNull($gear->section);
        self::assertTrue($gear->isRight(ChoiceAnswer::of('latex', 'foam')));

        $night = $quiz->question('night');
        self::assertTrue($night->isRight(ChoiceAnswer::of('false')));
        self::assertInstanceOf(SingleChoiceQuestion::class, $night->question);
        self::assertSame('True', $night->question->choices['true']->label);
        self::assertSame('False', $night->question->choices['false']->label);

        $camp = $quiz->question('7');
        self::assertInstanceOf(SingleChoiceQuestion::class, $camp->question);
        self::assertSame('Yes', $camp->question->choices['true']->label);
        self::assertSame('No', $camp->question->choices['false']->label);
        self::assertTrue($camp->isRight(ChoiceAnswer::of('true')));
    }

    /**
     * @return iterable<string, array{array<mixed>, string}>
     */
    public static function badDefinitions(): iterable
    {
        $question = ['topic' => 'combat', 'prompt' => 'Fighting after dark?', 'truth' => false, 'explanation' => 'No.'];
        $quiz = static fn (mixed $fields): array => ['rules_version' => '1', 'draw' => 1, 'pass_mark' => 1, 'questions' => ['night' => $fields]];

        yield 'unknown key of the quiz' => [['rules_version' => '1', 'draw' => 1, 'pass_mark' => 1, 'questions' => ['night' => $question], 'passmark' => 1], 'The rules quiz "q" has an unknown key "passmark"; it takes "rules_version", "draw", "pass_mark", "questions".'];
        yield 'no questions' => [['rules_version' => '1', 'draw' => 1, 'pass_mark' => 1], 'The rules quiz "q" has a list of questions.'];
        yield 'empty questions' => [['rules_version' => '1', 'draw' => 1, 'pass_mark' => 1, 'questions' => []], 'The rules quiz "q" has a list of questions.'];
        yield 'questions not a list' => [['rules_version' => '1', 'draw' => 1, 'pass_mark' => 1, 'questions' => 'night'], 'The rules quiz "q" has a list of questions.'];
        yield 'no version' => [['draw' => 1, 'pass_mark' => 1, 'questions' => ['night' => $question]], 'The rules quiz "q" has "rules_version", a text.'];
        yield 'version not text' => [['rules_version' => 2027, 'draw' => 1, 'pass_mark' => 1, 'questions' => ['night' => $question]], 'The rules quiz "q" has "rules_version", a text.'];
        yield 'draw not an integer' => [['rules_version' => '1', 'draw' => '1', 'pass_mark' => 1, 'questions' => ['night' => $question]], 'The rules quiz "q" has "draw", an integer.'];
        yield 'no pass mark' => [['rules_version' => '1', 'draw' => 1, 'questions' => ['night' => $question]], 'The rules quiz "q" has "pass_mark", an integer.'];
        yield 'question not a list' => [$quiz('night'), 'The question "night" is not a list of keys.'];
        yield 'unknown key of a question' => [$quiz([...$question, 'hint' => 'Look up']), 'The question "night" has an unknown key "hint"; it takes "topic", "prompt"'];
        yield 'no prompt' => [$quiz(['topic' => 'combat', 'truth' => false, 'explanation' => 'No.']), 'The question "night" has "prompt", a text.'];
        yield 'no topic' => [$quiz(['prompt' => 'Fight?', 'truth' => false, 'explanation' => 'No.']), 'The question "night" has "topic", a text.'];
        yield 'no explanation' => [$quiz(['topic' => 'combat', 'prompt' => 'Fight?', 'truth' => false]), 'The question "night" has "explanation", a text.'];
        yield 'mandatory not a boolean' => [$quiz([...$question, 'mandatory' => 'yes']), 'The question "night" is mandatory or not: true or false.'];
        yield 'section not text' => [$quiz([...$question, 'section' => 12]), 'The section of the question "night" is an identifier.'];
        yield 'truth not a boolean' => [$quiz([...$question, 'truth' => 'no']), 'The truth of the question "night" is true or false.'];
        yield 'truth and choices' => [$quiz([...$question, 'choices' => ['a' => 'A', 'b' => 'B']]), 'The question "night" takes "truth", or "choices" and "correct", not both.'];
        yield 'truth and correct' => [$quiz([...$question, 'correct' => 'a']), 'The question "night" takes "truth", or "choices" and "correct", not both.'];
        yield 'label of true not text' => [$quiz([...$question, 'true_label' => 1]), 'The question "night" has "true_label", a text.'];
        yield 'label of false not text' => [$quiz([...$question, 'false_label' => false]), 'The question "night" has "false_label", a text.'];
        yield 'labels without truth' => [$quiz(['topic' => 'combat', 'prompt' => 'Fight?', 'choices' => ['a' => 'A', 'b' => 'B'], 'correct' => 'a', 'explanation' => 'No.', 'false_label' => 'No']), 'The question "night" takes labels of true and false only with "truth".'];
        yield 'label of true without truth' => [$quiz(['topic' => 'combat', 'prompt' => 'Fight?', 'choices' => ['a' => 'A', 'b' => 'B'], 'correct' => 'a', 'explanation' => 'No.', 'true_label' => 'Yes']), 'The question "night" takes labels of true and false only with "truth".'];
        yield 'neither truth nor choices' => [$quiz(['topic' => 'combat', 'prompt' => 'Fight?', 'explanation' => 'No.']), 'The question "night" has "choices", a list of identifiers and labels, or "truth".'];
        yield 'label of a choice not text' => [$quiz(['topic' => 'combat', 'prompt' => 'Fight?', 'choices' => ['a' => 'A', 'b' => 2], 'correct' => 'a', 'explanation' => 'No.']), 'The label of the choice "b" of the question "night" is text.'];
        yield 'no right choice' => [$quiz(['topic' => 'combat', 'prompt' => 'Fight?', 'choices' => ['a' => 'A', 'b' => 'B'], 'explanation' => 'No.']), 'The right choice of the question "night" is an identifier, or a list of them.'];
        yield 'right choices not a list' => [$quiz(['topic' => 'combat', 'prompt' => 'Fight?', 'choices' => ['a' => 'A', 'b' => 'B'], 'correct' => ['x' => 'a'], 'explanation' => 'No.']), 'The right choice of the question "night" is an identifier, or a list of them.'];
        yield 'right choice not text' => [$quiz(['topic' => 'combat', 'prompt' => 'Fight?', 'choices' => ['a' => 'A', 'b' => 'B'], 'correct' => ['a', 1], 'explanation' => 'No.']), 'The right choice of the question "night" is an identifier, or a list of them.'];
        yield 'right choice unknown' => [$quiz(['topic' => 'combat', 'prompt' => 'Fight?', 'choices' => ['a' => 'A', 'b' => 'B'], 'correct' => 'c', 'explanation' => 'No.']), 'The right choice of the question night, c, is not one of its choices.'];
        yield 'one choice only' => [$quiz(['topic' => 'combat', 'prompt' => 'Fight?', 'choices' => ['a' => 'A'], 'correct' => 'a', 'explanation' => 'No.']), 'The question night offers 2 to 12 choices; it offers 1.'];
        yield 'choice identifier' => [$quiz(['topic' => 'combat', 'prompt' => 'Fight?', 'choices' => ['a b' => 'A', 'c' => 'C'], 'correct' => 'c', 'explanation' => 'No.']), 'The identifier of a choice is'];
        yield 'blank prompt' => [$quiz([...$question, 'prompt' => ' ']), 'The prompt of the question night is 1 to 1000 bytes of text.'];
    }

    /**
     * @param array<mixed> $definition
     */
    #[DataProvider('badDefinitions')]
    public function testItRefusesABadDefinition(array $definition, string $message): void
    {
        $this->expectException(InvalidRulesQuiz::class);
        $this->expectExceptionMessageIsOrContains($message);

        RulesQuiz::fromArray('q', $definition);
    }

    public function testItKeepsTheErrorOfTheQuizLibrary(): void
    {
        try {
            RulesQuiz::fromArray('q', ['rules_version' => '1', 'draw' => 1, 'pass_mark' => 1, 'questions' => ['night' => ['topic' => 'combat', 'prompt' => ' ', 'truth' => false, 'explanation' => 'No.']]]);
            self::fail('A blank prompt passed.');
        } catch (InvalidRulesQuiz $invalidRulesQuiz) {
            self::assertInstanceOf(InvalidQuiz::class, $invalidRulesQuiz->getPrevious());
        }
    }

    public function testItReadsAtMostFiveHundredQuestions(): void
    {
        $questions = [];

        for ($i = 0; $i <= RulesQuiz::MOST_QUESTIONS; ++$i) {
            $questions['q'.$i] = 'not read';
        }

        $this->expectException(InvalidRulesQuiz::class);
        $this->expectExceptionMessageIsOrContains('The rules quiz "q" holds at most 500 questions.');

        RulesQuiz::fromArray('q', ['rules_version' => '1', 'draw' => 1, 'pass_mark' => 1, 'questions' => $questions]);
    }

    public function testItReadsFiveHundredQuestions(): void
    {
        $questions = [];

        for ($i = 0; $i < RulesQuiz::MOST_QUESTIONS; ++$i) {
            $questions['q'.$i] = ['topic' => 't', 'prompt' => 'P?', 'truth' => true, 'explanation' => 'E.'];
        }

        self::assertCount(RulesQuiz::MOST_QUESTIONS, RulesQuiz::fromArray('q', ['rules_version' => '1', 'draw' => 1, 'pass_mark' => 1, 'questions' => $questions])->questions);
    }
}
