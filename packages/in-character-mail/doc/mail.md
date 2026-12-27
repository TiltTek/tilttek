# In-character mail

## Campaigns and correspondents

A `Campaign` has one game master, who runs it and writes as the characters it voices. It counts its own days in
`today`: the number of a tilttek/fantasy-calendar `Day`, or any count of days the table keeps. `deliveryDays` sets how
many days of the campaign a letter takes to arrive: three by default, from 0, which delivers on the day of writing, to
365.

The game master enrols each `Correspondent` with the character they play: the identifier of the character's sheet, kept
on each of their letters, and its name, which signs them. A campaign has 50 correspondents, each member and each
character once. `withdraw()` takes a correspondent out: they write and receive no more letters, not even those already
on their way to them, which `Letter::$withdrawnRecipients` lists; they keep reading those they wrote and those that had
reached them. Enrolled again, they receive the letters written from then on: a letter that was on its way at an earlier
withdrawal stays out of their reach, even once its day comes. They may be withdrawn again at any time.

## Sending a letter

`send()` writes a letter on the day the campaign has reached. A correspondent signs with their character; the game
master signs with the name of the character it voices, `npc`, and writes to at least one correspondent. A letter goes
to correspondents, `to`, and to characters of the game master, `toNpcs`, by name: 20 recipients at most, at least one,
never its writer. `inReplyTo` answers a letter the writer received; the game master answers any letter of the
campaign.

**The game master reads every letter.** `send()` takes `toldGameMasterReads`, and refuses the letter unless it is
true: the application shows the writer, in the form where they write, that the game master reads what they send.

A campaign holds 10,000 letters.

## The days of delivery

A letter written on day 120 of a campaign with three days of delivery arrives on day 123. `advanceTo()` moves the
story on, never back; the letters due by the new day arrive. The game master changes the day a letter arrives while it
is on its way, with `reschedule()`, from the day the campaign has reached up to a year after it.

## Who reads what

| Member | Reads | Sees |
|---|---|---|
| The game master | Every letter, with `letters()`, `inTransit()`, `awaitingAnswer()` and `view()`. | The plain text, the day it truly arrives, a broken seal. |
| The writer | Their letters, with `outbox()`. | The plain text and the day it was due when they wrote it, never whether it was held or lost. |
| A recipient | The letters that reached them, with `inbox()`, in the order they arrived. | The text in cipher until they solve it, the day it arrived, a broken seal. |
| An interceptor | The letter they intercepted and opened. | As a recipient does. |

`open()` gives the letter as `view()` does, and counts it read for a recipient: `LetterView::$read`. A letter held or
lost never reaches its recipients.

A member who may not read a letter gets `Exception\LetterNotFound` from `view()`, `open()` and `solve()`, as for a
letter that does not exist, and `send()` refuses an answer to either with the same `Exception\NotAllowed`; the
methods of the game master answer anyone else as they answer a letter that does not exist. A refusal never tells a
member that a letter is there. `letter()` gives any letter to whoever asks: it is for the application and the tools of
the game master, never to answer a member's request.

## The letters awaiting an answer

`awaitingAnswer()` gives the game master the letters of the correspondents that reached one of its characters and that
it has not answered, in the order they arrived. A letter is answered once the game master sends its writer a letter that
names it in `inReplyTo`, signed by any character it voices, wherever that answer stands on its way.

`leaveUnanswered()` files a letter as read, without an answer: it leaves the list, `Letter::$leftUnanswered` keeps the
choice, and its writer is not told. The game master may still answer it later.

## Seals

A letter is sealed by default. A sealed letter opened on its way arrives with its seal broken:
`LetterView::$sealBroken` is true for its recipients and the game master, never for its writer. A letter sent unsealed
shows nothing when it is opened.

## Ciphers

A letter may be written in a game cipher: `cipher` names one of the `Contract\GameCipherInterface` given to
`InCharacterMail`, and `cipherKey` its key. The service keeps the plain text and the text in cipher. A recipient, or an
interceptor who opened the letter, reads the text in cipher, `LetterView::$enciphered`, until `solve()` finds the plain
text: letters and digits are compared, their case and everything else ignored. The game master and the writer read
the plain text.

## Interception, delays and losses

| Method | Does |
|---|---|
| `intercept()` | Stops a letter on its way, by the hand of a correspondent who neither writes nor receives it, or of the game master's world; `opened` says whether it was read. A letter is intercepted once. |
| `release()` | Lets an intercepted letter go on, to arrive on a day the game master chooses. |
| `reschedule()` | Delays or hastens a letter on its way. |
| `lose()` | Loses a letter on its way or held: it never arrives. |

The writer of a letter is never told: their outbox shows the day it was due. `Letter::$status`, `Letter::$interception`
and `Letter::$arrivesOn` tell the game master the truth.
