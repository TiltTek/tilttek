<?php

declare(strict_types=1);

namespace Tilttek\LarpRulesQuiz\Contract;

use Tilttek\LarpRulesQuiz\RulesQuiz;

/**
 * Where the rules quizzes of the application live.
 */
interface RulesQuizCatalogInterface
{
    public function find(string $quiz): ?RulesQuiz;
}
