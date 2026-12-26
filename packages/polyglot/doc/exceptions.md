# Exceptions

Every exception of the library implements `Exception\PolyglotExceptionInterface`: catch it to catch them all.

| Exception | Thrown when | Example message |
|---|---|---|
| `Exception\InvalidLanguage` | An identifier, a name, a seed or a known word is blank, longer than 255 bytes or not UTF-8; a proficiency is out of 0 to 100; the share of a related language is out of 1 to 100, or a language is related to itself; a message has more than 64 known words; a content or an original is longer than 65 536 bytes or not UTF-8; a transliteration maps an empty sequence; a written message has no script; a translation is not reached the way its message is; a glyph is not one character. Extends `InvalidArgumentException`. | `A proficiency is 0 to 100, not 120.` |
