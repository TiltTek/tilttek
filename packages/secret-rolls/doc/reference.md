# Reference

| Type | Role |
|---|---|
| `SecretRolls` | Rolls out of sight in a mode, rolls decoys, reveals, closes a scene, tells what a person is shown, gives the journal and the sealed rolls |
| `HiddenRoll` | A sealed roll: its opening, who rolled it, when and in which mode; written and read back as plain values |
| `RollMode` | Who sees a roll before its reveal: public, game master, blind or for oneself; read from a chat command |
| `RollOpening` | Everything a roll is: identifier, scene, position, expression, rounding, seed, result, context and whether it is a decoy |
| `RollCommitment` | The SHA-256 of an opening, compared in constant time |
| `RollVerifier` | Checks an opening against its commitment and rolls it again from its seed |
| `Journal\SceneJournal` | The public journal of a scene: its state, its withheld rolls, its check and its JSON export |
| `Journal\JournalEntry` | One entry of the journal, chained to the one before by its hash |
| `Journal\JournalHead` | Where a journal stands without its entries: its length, its last hash, whether it is closed |
| `Journal\EntryKind` | `Committed`, `Revealed` or `Closed` |
| `Contract\SecretRollStore` | Where the journals and the sealed rolls are kept |
| `Contract\JournalPublisher` | Told of each entry appended |
| `Store\InMemorySecretRollStore` | The store in memory, for tests and scripts |
| `Store\NoPublisher` | The publisher that pushes nothing |
| `Exception\SecretRollsException` | The interface of every exception of the library |
| `Exception\InvalidSecretRoll` | A value or a document the library refuses |
| `Exception\SecretRollRefused` | A step the journal of a scene does not allow |
| `Exception\JournalConflict` | Two writers appended to a journal at once |

`Encoding` and `Instant` are internal: the checks, the canonical JSON and the one way the library writes a time.
