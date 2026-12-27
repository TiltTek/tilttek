# Extension points

The package is at `0.x`: its extension points are stable only from its 1.0 release. Until then, a minor version may
change them, and its CHANGELOG says how.

| To | Do |
|---|---|
| Store the campaigns | Implement `Contract\MailStoreInterface`; the service checks every rule before it writes, and `saveCampaign()` and `saveLetter()` refuse a campaign or a letter that does not follow the revision kept. A letter is kept whole, `Letter::$withdrawnRecipients` and `Letter::$leftUnanswered` included. |
| Write letters in cipher | Implement `Contract\GameCipherInterface` — its name and how it enciphers a text with a key, always the same way — and pass the ciphers to `InCharacterMail`. |
| Tell the writer | Show, in the form where a letter is written, that the game master reads every letter, then pass `toldGameMasterReads: true` to `send()`. |
| Count the days | Pass `advanceTo()` the number of the day of a tilttek/fantasy-calendar campaign, or any count of days the table keeps. |
| Notify a recipient | After `advanceTo()`, read the `inbox()` of each correspondent, or the letters whose `arrivesOn` the new day reached. |
| Show a sheet | Link `Letter::$character`, the identifier of the character's sheet, to the application's sheets. |
