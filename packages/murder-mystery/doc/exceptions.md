# Exceptions

Every exception of the library implements `Exception\MysteryExceptionInterface`: catch it to catch them all.

| Exception | Thrown when | Example message |
|---|---|---|
| `Exception\InvalidMystery` | An identifier is out of the shape of tilttek/puzzle-builder; a name, an introduction, a booklet part, a text of the host guide, a clue, a title or a label is too long, blank or has a control character; the rounds, the characters, the clues, the weapons, the motives, the parts of a booklet, the rounds of the host guide or a revision are out of their range; an identifier is given twice; a clue or the solution names what the script does not hold; an accusation names a weapon or a motive the script does not hold, or leaves out one the solution asks; the host plays a role; a party is planned not new; a clue is not one the host hands out. Extends `InvalidArgumentException`. | `No weapon "knife" in the mystery.` |
| `Exception\MysteryConflict` | An identifier is taken; another guest plays the character; a move comes out of its stage — a role after the first round, a latecomer or a replacement before it or after the reveal, a round outside the rounds, a clue before the first round or after the reveal, an accusation outside the accusations, a result before the reveal; a character the party needs is played by nobody; a clue is already handed out; a latecomer asks for a character that is not optional, or a guest to replace plays no role; a latecomer or a newcomer already plays one; a party was saved by another writer first. Extends `DomainException`. | `Nobody plays the character "butler" yet.` |
| `Exception\NotAllowed` | A guest runs the party, reads the booklet of another or the host guide, or the host accuses. Extends `DomainException`. | `Only the host runs the party.` |
| `Exception\MysteryNotFound` | No mystery has the identifier. Extends `DomainException`. | `No mystery "manor".` |
| `Exception\PartyNotFound` | No party has the identifier, the member takes no part in it, or a booklet is asked for a guest without a role. Extends `DomainException`. | `No party "evening".` |

A guess that `Accusation::fromGuess()` or `Accusation::check()` cannot read throws tilttek/puzzle-builder's
`InvalidAnswer`, as its `AnswerCheck` contract asks: puzzle-builder then does not count it as an attempt.
