# Exceptions

Every exception of the library implements `Exception\CampaignStatsExceptionInterface`: catch it to catch them all.

| Exception | Thrown when | Example message |
|---|---|---|
| `Exception\InvalidCampaignStats` | An identifier is not 1 to 128 printable ASCII characters without spaces; a label is empty, only spaces, longer than 200 characters, on more than one line or not UTF-8; a session lasts 0 or more than 1 440 minutes, seats more than 100 players or one player twice; a die has fewer than 2 or more than 1 000 faces, or a result off its faces; a period ends before it starts; the bound of the items read is out of 1 to 10 000. Extends `InvalidArgumentException`. | `The minutes of a session is 1 to 1440, not 0.` |
| `Exception\PrivateLuck` | `luckOf()` is asked a player's luck by someone else. Extends `DomainException`. | `The luck of the player "ana" is visible to that player alone.` |
