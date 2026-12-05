# Exceptions

Every exception of the library implements `Exception\GmScreenException`: catch it to catch them all.

| Exception | Raised when |
|---|---|
| `Exception\InvalidScreen` | A value is out of its shape or its bounds — an identifier, a key, a reference, a text, a list too long, a key or an entry twice, a version below 0, a limit —, a panel of tables or conditions holds a text or a panel of text names an entry, a placement names the panel itself or a panel the screen lacks, placements loop, a panel added has the key of another, or a call names a panel the screen does not hold. |
| `Exception\UnknownReference` | A panel names a table or a condition its index lacks. It carries `panel`, `kind` and `reference`. |
| `Exception\ScreenRefused` | The service does not allow the change: a new screen is not at version 0 or has the identifier of a kept one, the member is not the game master, or a change moves a screen to another campaign or to another game master. |
| `Exception\ScreenNotFound` | No screen has the identifier. |
| `Exception\ScreenConflict` | The screen changed since it was read, or a new one has the identifier of a kept one: read it again and make the change anew. |

Nothing is kept and nothing is told when an exception is raised.
