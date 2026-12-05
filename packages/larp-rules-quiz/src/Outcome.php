<?php

declare(strict_types=1);

namespace Tilttek\LarpRulesQuiz;

/**
 * How an attempt ended.
 */
enum Outcome: string
{
    /** Enough right answers, every mandatory question among them. */
    case Passed = 'passed';

    /** Too few right answers, or a mandatory question missed: the participant takes the quiz again. */
    case Retake = 'retake';
}
