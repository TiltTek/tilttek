# Exceptions

Every exception of the library implements `Exception\MailExceptionInterface`: catch it to catch them all.

| Exception | Thrown when | Example message |
|---|---|---|
| `Exception\InvalidMail` | An identifier is out of the shape of tilttek/player-knowledge; a title, a name, a signature, a subject, a body, a key, a text in cipher or an attempt is too long, blank or has a control character; a day, a delivery, a count or a revision is out of its range; a letter has no recipient or more than 20, names one twice or goes to its writer; a letter has a key without its cipher, or a cipher without its key; the cipher is unknown, or two ciphers share a name; the game master signs as nobody or writes to no correspondent, or a correspondent signs as another character; a campaign is created not new, or is past its limits. Extends `InvalidArgumentException`. | `No cipher "vigenere".` |
| `Exception\MailConflict` | An identifier is taken; the game master is enrolled, or a member or a character twice; a member is not a correspondent; the day goes back; a letter is no longer on its way, not held, intercepted twice, or arrived or lost already; the interceptor writes or receives the letter; the letter solved is not in cipher; a letter filed without an answer awaits none; a campaign or a letter was saved by another writer first. Extends `DomainException`. | `The campaign "long-winter" is on day 123: its days only go forward.` |
| `Exception\NotAllowed` | The member is not the game master, not a correspondent, or answers a letter they did not receive or that does not exist; the writer was not told that the game master reads every letter. Extends `DomainException`. | `A writer is told, before sending, that the game master reads every letter.` |
| `Exception\CampaignNotFound` | No campaign has the identifier. Extends `DomainException`. | `No campaign "long-winter".` |
| `Exception\LetterNotFound` | No letter has the identifier, or the member does not read it, or a member other than its game master handles it: one refusal for both. Extends `DomainException`. | `No letter "letter-1".` |
