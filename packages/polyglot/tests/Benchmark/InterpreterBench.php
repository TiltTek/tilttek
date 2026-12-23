<?php

declare(strict_types=1);

namespace Tilttek\Polyglot\Tests\Benchmark;

use Tilttek\Polyglot\Comprehension;
use Tilttek\Polyglot\Interpreter;
use Tilttek\Polyglot\Language;
use Tilttek\Polyglot\LanguageSkills;
use Tilttek\Polyglot\Message;
use Tilttek\Polyglot\Skill;

/**
 * What the hot path costs: the longest message, 64 KiB of words, got in half by one character.
 */
final readonly class InterpreterBench
{
    private Message $message;

    private LanguageSkills $skills;

    public function __construct()
    {
        $language = new Language('dwarvish', 'Dwarvish');
        $this->message = Message::spoken(str_repeat('The bridge falls at dawn. ', 2_520), $language, 'bench');
        $this->skills = LanguageSkills::none()->with($language, Skill::Understand, 50);
    }

    public function benchUnderstandTheLongestMessage(): Comprehension
    {
        return new Interpreter()->understand($this->message, $this->skills);
    }
}
