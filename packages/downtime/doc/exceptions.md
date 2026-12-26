# Exceptions

Every exception of the library implements `Exception\DowntimeException`: catch it to catch them all.

| Exception | Raised when |
|---|---|
| `Exception\InvalidDowntime` | A value is out of its shape or its bounds — an identifier, a key, a text, a dice expression, an amount, a change, a band, a list too long or empty, a key or a resource twice, a version below 0, a limit, the days of an advance —, an activity's resolution names an outcome it does not declare, the bands of a roll overlap or leave a gap, the requirements of the rules name what they do not declare or close a circle, the values of an entry do not agree with its stage, or the contributions of a project with its progress, or the game master names an outcome the activity lacks. |
| `Exception\UnknownActivity` | The rules of the system declare no activity of the key. It carries `system` and `activity`. |
| `Exception\RequirementsUnmet` | The character does not meet the requirements of the activity it chooses. It carries them in `requirements`. |
| `Exception\DowntimeRefused` | The service does not allow the change: the member neither plays the character nor runs the campaign, or does not run it for a call of the game master or to waive requirements; an entry has the identifier; the queue of the character is full; the campaign has more queued entries than one advance reads; the project joined or left is not a shared one, is full, has the character at work already, or does not have it, or the character that leaves is the one it was chosen for; or the entry is not at a stage the change starts from. |
| `Exception\EntryNotFound` | No entry has the identifier. |
| `Exception\DowntimeConflict` | An entry changed since it was read, or a new one has the identifier of a kept one: read it again and make the change anew. |

Nothing is kept and nothing is told when the library raises an exception. An exception of the observer comes after the
write: the change is kept, as [the observer](extension-points.md#the-observer-and-its-events) says.
