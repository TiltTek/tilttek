<?php

declare(strict_types=1);

namespace Tilttek\LarpRulesQuiz\Tests\Unit;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tilttek\LarpRulesQuiz\Exception\InvalidRulesQuiz;
use Tilttek\LarpRulesQuiz\Identifier;
use Tilttek\LarpRulesQuiz\RuleQuestion;
use Tilttek\Quiz\Answer\ChoiceAnswer;
use Tilttek\Quiz\Question\Choice;
use Tilttek\Quiz\Question\MultipleChoiceQuestion;
use Tilttek\Quiz\Question\SingleChoiceQuestion;

#[CoversClass(RuleQuestion::class)]
#[CoversClass(Identifier::class)]
#[CoversClass(InvalidRulesQuiz::class)]
final class RuleQuestionTest extends TestCase
{
    public function testItHoldsTheRuleItTests(): void
    {
        $question = new RuleQuestion(SingleChoiceQuestion::trueOrFalse('night', 'Fighting after dark is allowed.', false), 'combat', 'No fighting after dark.', 'combat.night', true);

        self::assertSame('night', $question->id());
        self::assertSame('combat', $question->topic);
        self::assertSame('No fighting after dark.', $question->explanation);
        self::assertSame('combat.night', $question->section);
        self::assertTrue($question->mandatory);
    }

    public function testItIsNeitherMandatoryNorTiedToASectionByDefault(): void
    {
        $question = new RuleQuestion(SingleChoiceQuestion::trueOrFalse('night', 'Fighting after dark is allowed.', false), 'combat', 'No fighting after dark.');

        self::assertNull($question->section);
        self::assertFalse($question->mandatory);
    }

    public function testOnlyAnAnswerRightInFullIsRight(): void
    {
        $question = new RuleQuestion(new MultipleChoiceQuestion('gear', 'What is allowed?', [new Choice('foam', 'Foam swords'), new Choice('latex', 'Latex axes'), new Choice('steel', 'Steel blades')], ['foam', 'latex'], partialCredit: true), 'props', 'Foam and latex only.');

        self::assertTrue($question->isRight(ChoiceAnswer::of('foam', 'latex')));
        self::assertFalse($question->isRight(ChoiceAnswer::of('foam')));
        self::assertFalse($question->isRight(ChoiceAnswer::of('steel')));
    }

    public function testTheExplanationTakesUpToItsBound(): void
    {
        $question = new RuleQuestion(SingleChoiceQuestion::trueOrFalse('night', 'Allowed?', false), 'combat', str_repeat('é', RuleQuestion::MAX_EXPLANATION / 2));

        self::assertSame(RuleQuestion::MAX_EXPLANATION, \strlen($question->explanation));
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function badExplanations(): iterable
    {
        yield 'empty' => ['', 'is 1 to 2000 bytes of text'];
        yield 'blank' => [" \n ", 'is 1 to 2000 bytes of text'];
        yield 'one byte too long' => [str_repeat('x', RuleQuestion::MAX_EXPLANATION + 1), 'is 1 to 2000 bytes of text'];
        yield 'not UTF-8' => ["\xC3\x28", 'The explanation of the question "night" is not UTF-8 text.'];
    }

    #[DataProvider('badExplanations')]
    public function testItRefusesABadExplanation(string $explanation, string $message): void
    {
        $this->expectException(InvalidRulesQuiz::class);
        $this->expectExceptionMessageIsOrContains($message);

        new RuleQuestion(SingleChoiceQuestion::trueOrFalse('night', 'Allowed?', false), 'combat', $explanation);
    }

    public function testItRefusesATopicThatIsNotAnIdentifier(): void
    {
        $this->expectException(InvalidRulesQuiz::class);
        $this->expectExceptionMessageIsOrContains('The identifier of a topic is 1 to 128 letters');

        new RuleQuestion(SingleChoiceQuestion::trueOrFalse('night', 'Allowed?', false), 'night combat', 'No.');
    }

    public function testItRefusesASectionThatIsNotAnIdentifier(): void
    {
        $this->expectException(InvalidRulesQuiz::class);
        $this->expectExceptionMessageIsOrContains('The identifier of a section of the rules is');

        new RuleQuestion(SingleChoiceQuestion::trueOrFalse('night', 'Allowed?', false), 'combat', 'No.', '-combat');
    }

    public function testAnIdentifierTakesUpTo128Characters(): void
    {
        self::assertSame(str_repeat('a', 128), Identifier::check(str_repeat('a', 128), 'topic'));
        self::assertSame('a1_.:@-', Identifier::check('a1_.:@-', 'topic'));

        $this->expectException(InvalidRulesQuiz::class);

        Identifier::check(str_repeat('a', 129), 'topic');
    }

    public function testAnIdentifierEndsWithoutANewLine(): void
    {
        $this->expectException(InvalidRulesQuiz::class);

        Identifier::check("safety\n", 'topic');
    }
}
