<?php

declare(strict_types=1);

/*
 * The fuzz target of the stored form of a LARP résumé, run by `phil-dev fuzz`: any JSON text gives a résumé or the
 * library's own exception, never another error; a résumé written back reads back to the same form, and nobody but its
 * owner reads a record it hides or reads anything without consent.
 */
use Tilttek\LarpCharacters\Exception\InvalidLarpCharacters;
use Tilttek\LarpCharacters\PlayHistoryCodec;
use Tilttek\LarpCharacters\PlayRecord;
use Tilttek\LarpCharacters\Reader;
use Tilttek\LarpCharacters\Sharing;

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

    $codec = new PlayHistoryCodec();

    try {
        $history = $codec->fromArray($data);
    } catch (InvalidLarpCharacters) {
        return;
    }

    $written = $codec->toArray($history);

    if ($codec->toArray($codec->fromArray($written)) !== $written) {
        throw new LogicException('A résumé written back does not read back to the same form.');
    }

    if ((Sharing::Nobody === $history->sharing) !== (!$history->consentedAt instanceof DateTimeImmutable)) {
        throw new LogicException('A résumé is shared without the moment of a consent.');
    }

    foreach ([Reader::anybody(), ...array_map(Reader::teamOf(...), [...$history->teams, 'stranger'])] as $reader) {
        $read = $history->readBy($reader);

        if (array_any($read, static fn (PlayRecord $record): bool => $record->hidden) || (Sharing::Nobody === $history->sharing && [] !== $read)) {
            throw new LogicException('A reader other than the owner reads more than the owner consented to.');
        }
    }
});
$config->setMaxLen(4_000);
