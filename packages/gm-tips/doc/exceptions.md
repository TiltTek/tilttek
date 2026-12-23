# Exceptions

Every exception of the library implements `Exception\GmTipsExceptionInterface`: catch it to catch them all.

| Exception | Thrown when | Example message |
|---|---|---|
| `Exception\InvalidTip` | An identifier or a tag is not a slug of 64 bytes at most; a title or an author is blank, longer than 255 bytes or not UTF-8; an advice is blank, longer than 4 096 bytes or not UTF-8; a link is not an http or https URL of 2 048 bytes at most; a tip has no tag; a situation has no tag or more than 16; a limit is out of 1 to 50. Extends `InvalidArgumentException`. | `A situation has 1 to 16 tags, not 0.` |
| `Exception\UnknownTip` | `TipBook::get()` is asked an identifier the book does not hold. Extends `OutOfBoundsException`. | `The book holds no tip "three-clues".` |
