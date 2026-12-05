<?php

declare(strict_types=1);

namespace Tilttek\LarpRulesQuiz;

use Tilttek\LarpRulesQuiz\Exception\InvalidRulesQuiz;
use Tilttek\Quiz\Contract\Answer;
use Tilttek\Quiz\Contract\Question;

/**
 * A question of a rules quiz: a question of `tilttek/quiz`, the rule it tests, the explanation of that rule shown after
 * the answer, and the section of the rules where the participant reads more.
 *
 * Several questions may test the same topic: the draw asks one of them at a time. A mandatory question is asked at
 * every attempt and must be answered right to pass, whatever the count of right answers: a safety call, a stop word.
 */
final readonly class RuleQuestion
{
    public const int MAX_EXPLANATION = 2_000;

    public function __construct(
        public Question $question,
        public string $topic,
        public string $explanation,
        public ?string $section = null,
        public bool $mandatory = false,
    ) {
        Identifier::check($topic, 'topic');

        if (null !== $section) {
            Identifier::check($section, 'section of the rules');
        }

        if ('' === trim($explanation) || \strlen($explanation) > self::MAX_EXPLANATION) {
            throw InvalidRulesQuiz::because(\sprintf('The explanation of the question "%s" is 1 to %d bytes of text.', $question->id(), self::MAX_EXPLANATION));
        }

        if (false === mb_check_encoding($explanation, 'UTF-8')) {
            throw InvalidRulesQuiz::because(\sprintf('The explanation of the question "%s" is not UTF-8 text.', $question->id()));
        }
    }

    public function id(): string
    {
        return $this->question->id();
    }

    /**
     * Whether the answer is right in full: a partly right answer is a wrong one, since a rule is known or it is not.
     */
    public function isRight(Answer $answer): bool
    {
        return $this->question->grade($answer)->isRight();
    }
}
