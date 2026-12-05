<?php

declare(strict_types=1);

namespace Tilttek\LarpRulesQuiz;

/**
 * What a participant showed of a topic the last time a question asked it.
 */
enum TopicState: string
{
    /** The last answer on the topic was wrong. */
    case Missed = 'missed';

    /** The last answer on the topic was right. */
    case Known = 'known';
}
