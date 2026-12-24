# Extension points

The package is at `0.x`: its extension points are stable only from its 1.0 release. Until then, a minor version may
change them, and its CHANGELOG says how.

| To | Do |
|---|---|
| Add the application's own tips | Build them as `Tip` and pass `BuiltInTips::english()->with(...$tips)`, or a book of your own, to `Advisor`. |
| Rewrite a built-in tip | Give a `Tip` with its identifier to `with()` or `merge()`: it replaces the built-in one at its place. |
| Remove a built-in tip | `without()` with its identifier. |
| Answer situations of your own | Tag your tips with your own slugs, and offer them in the form with `TipBook::tags()`. |
| Give the tips in another language | Build a book of the same identifiers in that language, and choose it from the locale. |
| Store the tips | Keep the identifier, the texts, the tags, the moments by value and the sources in the application, and build the values back from them. |
| Vary the advice by session | Pass the identifier of the session as the seed; keep the identifiers shown and pass them as `$exclude`. |

The draw among tips that share as many tags — the seed, a zero byte and the identifier, hashed with xxHash32 — is part
of the behaviour: a change of it would change the order of the advice, and would be told in the CHANGELOG.
