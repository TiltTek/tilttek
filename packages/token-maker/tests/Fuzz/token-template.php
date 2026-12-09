<?php

declare(strict_types=1);

/*
 * The fuzz target of the stored form of a template, run by `phil-dev fuzz`: any JSON text gives a template or the
 * library's own exception, never another error. A template written back reads back to the same form, and its layout on
 * a map of 16-pixel squares paints every pixel of every row at most once, inside the row.
 */
use Tilttek\TokenMaker\Exception\InvalidToken;
use Tilttek\TokenMaker\TemplateCodec;

require getenv('PHIL_DEV_AUTOLOAD');

/** @var PhpFuzzer\Config $config */
$config->setTarget(static function (string $input): void {
    try {
        $data = json_decode($input, true, 8, \JSON_THROW_ON_ERROR);
    } catch (JsonException) {
        return;
    }

    if (!is_array($data)) {
        return;
    }

    $codec = new TemplateCodec();

    try {
        $template = $codec->fromArray($data);
    } catch (InvalidToken) {
        return;
    }

    $written = $codec->toArray($template);

    if ($codec->toArray($codec->fromArray($written)) !== $written) {
        throw new LogicException('A template written back does not read back to the same form.');
    }

    $layout = $template->layout(16);

    foreach ($layout->rows() as $spans) {
        $next = 0;

        foreach ($spans as $span) {
            if ($span->from > $span->to || $span->to >= $layout->side) {
                throw new LogicException('A span lies outside its row.');
            }
        }

        usort($spans, static fn ($a, $b): int => $a->from <=> $b->from);

        foreach ($spans as $span) {
            if ($span->from < $next) {
                throw new LogicException('Two spans paint the same pixel.');
            }

            $next = $span->to + 1;
        }
    }
});
$config->setMaxLen(2_000);
