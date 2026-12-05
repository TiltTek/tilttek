<?php

declare(strict_types=1);

namespace Tilttek\LarpRulesQuiz\Tests\Unit\Fixture;

use Tilttek\LarpRulesQuiz\RuleQuestion;
use Tilttek\LarpRulesQuiz\RulesQuiz;
use Tilttek\Quiz\Question\SingleChoiceQuestion;

/**
 * Rules quizzes built in code for the tests.
 */
final class Quizzes
{
    private function __construct()
    {
    }

    /**
     * A true-or-false question whose right answer is "true".
     */
    public static function question(string $id, string $topic, bool $mandatory = false, ?string $section = null): RuleQuestion
    {
        return new RuleQuestion(
            SingleChoiceQuestion::trueOrFalse($id, 'Is the rule '.$id.' true?', true),
            $topic,
            'The rule '.$id.' explained.',
            $section,
            $mandatory,
        );
    }

    /**
     * Four questions on three topics, one mandatory; an attempt draws three and passes on two.
     */
    public static function safety(string $rulesVersion = '2027', int $draw = 3, int $passMark = 2): RulesQuiz
    {
        return new RulesQuiz('safety', $rulesVersion, [
            self::question('stop-word', 'calls', true, 'safety.calls'),
            self::question('pause', 'calls'),
            self::question('night', 'combat'),
            self::question('pyro', 'props'),
        ], $draw, $passMark);
    }
}
