<?php

declare(strict_types=1);

namespace Tilttek\Polyglot;

use Tilttek\Polyglot\Exception\InvalidLanguage;

/**
 * A writing system, such as runes or an alphabet, apart from the languages written with it: knowing a script lets a
 * character sound out a text without understanding its language. Its transliteration renders a text written with it
 * in the letters of the table.
 */
final readonly class Script
{
    public string $id;

    public string $name;

    /** @var array<int|string, string> a numeric sequence is keyed as an integer by PHP */
    public array $transliteration;

    /**
     * @param array<int|string, string> $transliteration each sequence of the script and the letters it is rendered with
     */
    public function __construct(string $id, string $name, array $transliteration = [])
    {
        $this->id = Guard::name($id, 'The identifier of a script');
        $this->name = Guard::name($name, 'The name of a script');

        foreach ($transliteration as $from => $to) {
            $from = (string) $from;

            if ('' === $from || !mb_check_encoding($from, 'UTF-8') || !mb_check_encoding($to, 'UTF-8')) {
                throw InvalidLanguage::because('A transliteration maps non-empty UTF-8 sequences to UTF-8 letters.');
            }
        }

        $this->transliteration = $transliteration;
    }

    /**
     * The text in the letters of the table, the longest sequence of the script first; what the map does not name stays.
     */
    public function transliterate(string $text): string
    {
        return strtr($text, $this->transliteration);
    }
}
