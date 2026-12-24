# Extension points

The package is at `0.x`: its extension points are stable only from its 1.0 release. Until then, a minor version may
change them, and its CHANGELOG says how.

| To | Do |
|---|---|
| Show something else in place of a word not understood | Implement `Obscurer` and pass it to `Interpreter`. What it returns reaches the audience: it must not contain the word. |
| Map the ranks of a game system | Turn each rank into a proficiency of 0 to 100 before calling `LanguageSkills::with()`. |
| Lend skills for a scene | Build the skills of the spell or the interpreter, and pass `combinedWith()` of both to the interpreter. |
| Store the languages and the skills | Keep the identifiers, the names, the transliterations and the proficiencies in the application, and build the values back from them. |
| Show the words of an invented language | Give the message its original wording, or an `Obscurer` that draws words from the application's own lexicon. |
| Keep the same words across pages | Store the seed with the message; the draw depends on nothing else. |

The draw of a word — the seed, a zero byte and its place, hashed with xxHash32, modulo 100 — is part of the behaviour:
a change of it would change which words a character gets, and would be told in the CHANGELOG.
