# Exceptions

Every exception of the library implements `Exception\PolyglotExceptionInterface`: catch it to catch them all.

| Exception | Thrown when | Example message |
|---|---|---|
| `Exception\InvalidLanguage` | An identifier, a name or a seed is blank, longer than 255 bytes or not UTF-8; a proficiency is out of 0 to 100; a content or an original is longer than 65 536 bytes or not UTF-8; a transliteration maps an empty sequence; a written message has no script; a translation is not reached the way its message is; a glyph is not one character. Extends `InvalidArgumentException`. | `A proficiency is 0 to 100, not 120.` |
