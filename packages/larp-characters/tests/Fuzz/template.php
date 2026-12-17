<?php

declare(strict_types=1);

/*
 * The fuzz target of the stored form of a sheet template, run by `phil-dev fuzz`: any JSON text gives a template or the
 * library's own exception, never another error; a template written back reads back to the same form, and a character
 * of it without values prints in a batch of the team.
 */
use Tilttek\LarpCharacters\Batch;
use Tilttek\LarpCharacters\Copy;
use Tilttek\LarpCharacters\Exception\InvalidLarpCharacters;
use Tilttek\LarpCharacters\HtmlSheets;
use Tilttek\LarpCharacters\TemplateCodec;

require getenv('PHIL_DEV_AUTOLOAD');

/** @var PhpFuzzer\Config $config */
$config->setTarget(static function (string $input): void {
    try {
        $data = json_decode($input, true, 16, \JSON_THROW_ON_ERROR);
    } catch (JsonException) {
        return;
    }

    if (!is_array($data)) {
        return;
    }

    $codec = new TemplateCodec();

    try {
        $template = $codec->fromArray($data);
    } catch (InvalidLarpCharacters) {
        return;
    }

    $written = $codec->toArray($template);

    if ($codec->toArray($codec->fromArray($written)) !== $written) {
        throw new LogicException('A template written back does not read back to the same form.');
    }

    new HtmlSheets()->render(Batch::of($template, Copy::Team, $template->character('c', 'C'))->withIncomplete()->withBlanks());
});
$config->setMaxLen(4_000);
