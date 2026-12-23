# Reference

Every public type of the package, with its role.

| Type | Role |
|---|---|
| `Tip` | A piece of advice: identifier, title, advice, tags, moments, sources; `fits()`, `tagsAmong()`. |
| `Source` | A work a tip draws on: title, author, link. |
| `Tag` | The thirteen tags of the built-in tips; `all()`. |
| `Moment` | Preparation, opening, play, closing, afterwards. |
| `TipBook` | The tips by identifier: `empty()`, `of()`, `with()`, `merge()`, `without()`, `has()`, `get()`, `all()`, `tags()`, `count()`. |
| `Situation` | What the game master faces: a moment and 1 to 16 tags; `at()`. |
| `Advisor` | The tips of a book that answer a situation: `advise()`. |
| `Advice` | A tip picked, with the tags it was picked for. |
| `BuiltInTips` | The seventeen tips of the library: `english()`, `french()`, `forLocale()`. |
| `Exception\GmTipsExceptionInterface` | Every exception of the library. |
| `Exception\InvalidTip` | A value out of its shape or its bounds. |
| `Exception\UnknownTip` | A tip asked by an identifier the book does not hold. |
