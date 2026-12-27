<?php

declare(strict_types=1);

/*
 * The fuzz target of what a character gets of a message, run by `phil-dev fuzz`: the first byte gives the proficiency,
 * the rest the content. Any input gives a comprehension or the library's own exception, never another error. The text
 * keeps the length of the content, each of its characters is the content's own or the glyph of an obscured word; at
 * 0 it shows no letter, digit nor symbol, at 100 it is the content.
 */
use Tilttek\Polyglot\Exception\InvalidLanguage;
use Tilttek\Polyglot\Interpreter;
use Tilttek\Polyglot\Language;
use Tilttek\Polyglot\LanguageSkills;
use Tilttek\Polyglot\Message;
use Tilttek\Polyglot\Skill;

require getenv('PHIL_DEV_AUTOLOAD');

/** @var PhpFuzzer\Config $config */
$config->setTarget(static function (string $input): void {
    if ('' === $input) {
        return;
    }

    $language = new Language('dwarvish', 'Dwarvish');
    $proficiency = ord($input[0]) % 101;
    $content = substr($input, 1);

    try {
        $message = Message::spoken($content, $language, 'fuzz');
    } catch (InvalidLanguage) {
        return;
    }

    $interpreter = new Interpreter();
    $text = $interpreter->understand($message, LanguageSkills::none()->with($language, Skill::Understand, $proficiency))->text;
    $hidden = $interpreter->understand($message, LanguageSkills::none())->text;
    $clear = $interpreter->understand($message, LanguageSkills::none()->with($language, Skill::Understand, 100))->text;

    $characters = mb_str_split($text, 1, 'UTF-8');
    $original = mb_str_split($content, 1, 'UTF-8');

    $known = mb_substr($content, 0, 3, 'UTF-8');

    if ('' !== trim($known)) {
        $marked = $interpreter->understand($message->withKnownWords($known), LanguageSkills::none())->text;

        if (mb_strlen($marked, 'UTF-8') !== count($original)) {
            throw new LogicException('A known word changes the length of the text.');
        }
    }

    if (count($characters) !== count($original)) {
        throw new LogicException('The text does not keep the length of the content.');
    }

    foreach ($characters as $place => $character) {
        if ($character !== $original[$place] && '•' !== $character) {
            throw new LogicException('The text shows a character the content does not have there.');
        }
    }

    if (1 === preg_match('/[\p{L}\p{N}\p{S}\p{Co}]/u', $hidden)) {
        throw new LogicException('A character without the language sees a letter, a digit or a symbol.');
    }

    if ($clear !== $content) {
        throw new LogicException('A fluent character does not get the content.');
    }
});
$config->setMaxLen(2_000);
