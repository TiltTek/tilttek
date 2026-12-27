<?php

declare(strict_types=1);

/*
 * The fuzz target of the stored form of a character, run by `phil-dev fuzz`: any JSON text gives a character, a rebase
 * or the library's own exception, never another error; a character written back reads back to the same form, and its
 * sheet prints on both copies.
 */
use Tilttek\LarpCharacters\Batch;
use Tilttek\LarpCharacters\CharacterCodec;
use Tilttek\LarpCharacters\Copy;
use Tilttek\LarpCharacters\Exception\InvalidLarpCharacters;
use Tilttek\LarpCharacters\Field;
use Tilttek\LarpCharacters\HtmlSheets;
use Tilttek\LarpCharacters\Requirement;
use Tilttek\LarpCharacters\Section;
use Tilttek\LarpCharacters\SheetTemplate;

require getenv('PHIL_DEV_AUTOLOAD');

$template = SheetTemplate::of(
    'passes',
    1,
    Section::of(
        'identity',
        'Identity',
        Field::choice('faction', 'Faction', ['North', 'South'])->required(),
        Field::text('title', 'Title', 40),
        Field::number('hit-points', 'Hit points', -5, 10),
        Field::yesNo('killable', 'May be killed'),
    ),
    Section::of(
        'story',
        'Story',
        Field::longText('background', 'Background', 500),
        Field::choices('skills', 'Skills', ['Herbalism', 'Sword']),
        Field::list('contacts', 'Contacts', 3, 30)->forTeam(),
    ),
)->withRequirements(
    Requirement::of('skills', 'Sword', 'faction', 'North'),
    Requirement::of('skills', 'Herbalism', 'skills', 'Sword'),
);

/** @var PhpFuzzer\Config $config */
$config->setTarget(static function (string $input) use ($template): void {
    try {
        $data = json_decode($input, true, 8, \JSON_THROW_ON_ERROR);
    } catch (JsonException) {
        return;
    }

    if (!is_array($data)) {
        return;
    }

    $codec = new CharacterCodec();

    try {
        $rebase = $codec->rebase($data, $template);
    } catch (InvalidLarpCharacters) {
        return;
    }

    $written = $codec->toArray($rebase->character);

    if ($codec->toArray($codec->fromArray($written, $template)) !== $written) {
        throw new LogicException('A character written back does not read back to the same form.');
    }

    try {
        $codec->fromArray($data, $template);
        $strict = true;
    } catch (InvalidLarpCharacters) {
        $strict = false;
    }

    if ($strict && !$rebase->isLossless()) {
        throw new LogicException('A form read as it is set values aside when rebased.');
    }

    $renderer = new HtmlSheets();

    foreach (Copy::cases() as $copy) {
        $renderer->render(Batch::of($template, $copy, $rebase->character)->withIncomplete()->groupedBy('faction'));
    }
});
$config->setMaxLen(4_000);
