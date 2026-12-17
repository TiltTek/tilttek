<?php

declare(strict_types=1);

/*
 * The fuzz target of the game ciphers, run by `phil-dev fuzz`: the input is a key, a newline and a text. Caesar and
 * Vigenère give back the text without its accents, pigpen leaves no letter A to Z in what it enciphers, or the input is
 * refused with `InvalidCipher`, never another exception.
 */

use Tilttek\PuzzleBuilder\Cipher\Alphabet;
use Tilttek\PuzzleBuilder\Cipher\Caesar;
use Tilttek\PuzzleBuilder\Cipher\Pigpen;
use Tilttek\PuzzleBuilder\Cipher\Vigenere;
use Tilttek\PuzzleBuilder\Exception\InvalidCipher;

require getenv('PHIL_DEV_AUTOLOAD');

/** @var PhpFuzzer\Config $config */
$config->setTarget(static function (string $input): void {
    [$key, $text] = explode("\n", $input, 2) + ['', ''];

    foreach ([new Caesar(), new Vigenere()] as $cipher) {
        try {
            $back = $cipher->decipher($cipher->encipher($text, $key), $key);
        } catch (InvalidCipher) {
            continue;
        }

        if ($back !== implode('', Alphabet::characters($text))) {
            throw new LogicException(sprintf('%s does not give the text back.', $cipher->name()));
        }
    }

    try {
        $glyphs = new Pigpen()->encipher($text, $key);
    } catch (InvalidCipher) {
        return;
    }

    if (1 === preg_match('/[A-Za-z]/', $glyphs)) {
        throw new LogicException('Pigpen leaves a letter in the clear.');
    }
});
$config->setMaxLen(4096);
