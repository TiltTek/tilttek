# Roll modes

A roll is made in one of four modes, the modes of Foundry VTT. The mode tells who sees the result before the reveal;
every mode commits the roll to the scene's journal the same way, so that each one is verified and revealed alike.

| Mode | Chat command | Seen before the reveal by |
|---|---|---|
| `RollMode::Public` | `/publicroll`, `/pr` | everyone: the roll is revealed at once |
| `RollMode::GameMaster` | `/gmroll`, `/gmr` | the game master and whoever rolled |
| `RollMode::Blind` | `/blindroll`, `/broll`, `/br` | no one, the game master included |
| `RollMode::SelfOnly` | `/selfroll`, `/sr` | whoever rolled, alone |

After the reveal, everyone sees the roll, whatever its mode.

## Rolling in a mode

```php
use Tilttek\SecretRolls\RollMode;

$mode = RollMode::fromCommand('/blindroll') ?? RollMode::GameMaster;   // null for /roll: the table's default mode
$hidden = $rolls->roll('scene:12', '1d20+4', roller: 'seat:2', mode: $mode);
$mode->command();                                                      // '/blindroll'
```

A roll is the game master's unless a mode is given. A public roll appends its commitment, then its opening, at once. A
roll for oneself names its roller, the only one to see it: without one, it is refused before anything is kept.

## What a person is shown

```php
$opening = $rolls->view($hidden->roll(), viewer: 'seat:3', gameMaster: false);   // null: not shown yet
```

`view()` gives the opening once the roll is revealed, or before when the mode shows it to the person; null otherwise.
The person is whoever rolled when the viewer is the roller the application gave the roll. A blind roll gives null to
everyone until it is revealed, the game master who rolled it included.

The `HiddenRoll` that `roll()` returns, and `hidden()`, are the application's record of the roll, whatever its mode:
show a person what `view()` gives, never the record itself.

## In the journal

The committed entry publishes the mode with the commitment, and the entry's hash covers it: the table knows a blind
roll was made, and the mode cannot be changed afterwards without breaking the journal. An entry written before the
modes has none and keeps its hash; a hidden roll stored before them reads as the game master's.

To check a revealed roll, any player uses `RollVerifier`, as for any roll: see [Verifying](verifying.md). The proof page
of `tilttek/dice-bundle`, `dice_proof()`, shows a revealed roll and its verdict the way it shows the rolls of
`tilttek/dice` and the draws of `tilttek/loot-tables`.
