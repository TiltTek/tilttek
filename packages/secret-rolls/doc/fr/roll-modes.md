<!-- phil-dev source-sha256=10d31dbc2074e89ab034db54689b82906bb02540fb72fdb7589abb3b4630ee6d -->
# Modes de jet

Un jet se fait dans l'un de quatre modes, ceux de Foundry VTT. Le mode dit qui voit le résultat avant la révélation ;
chaque mode engage le jet dans le journal de la scène de la même façon, si bien que tous se vérifient et se révèlent
pareil.

| Mode | Commande de clavardage | Vu avant la révélation par |
|---|---|---|
| `RollMode::Public` | `/publicroll`, `/pr` | tout le monde : le jet est révélé aussitôt |
| `RollMode::GameMaster` | `/gmroll`, `/gmr` | le meneur et la personne qui a lancé |
| `RollMode::Blind` | `/blindroll`, `/broll`, `/br` | personne, meneur compris |
| `RollMode::SelfOnly` | `/selfroll`, `/sr` | la personne qui a lancé, seule |

Après la révélation, tout le monde voit le jet, quel que soit son mode.

## Lancer dans un mode

```php
use Tilttek\SecretRolls\RollMode;

$mode = RollMode::fromCommand('/blindroll') ?? RollMode::GameMaster;   // null for /roll: the table's default mode
$hidden = $rolls->roll('scene:12', '1d20+4', roller: 'seat:2', mode: $mode);
$mode->command();                                                      // '/blindroll'
```

Un jet est celui du meneur quand aucun mode n'est donné. Un jet public ajoute son engagement, puis son ouverture,
aussitôt. Un jet pour soi nomme son lanceur, seul à le voir : sans lanceur, il est refusé avant que rien ne soit gardé.

## Ce qu'une personne voit

```php
$opening = $rolls->view($hidden->roll(), viewer: 'seat:3', gameMaster: false);   // null: not shown yet
```

`view()` donne l'ouverture une fois le jet révélé, ou avant quand le mode la montre à la personne ; null sinon. La
personne est celle qui a lancé quand le `viewer` est le lanceur que l'application a donné au jet. Un jet aveugle donne
null à tout le monde jusqu'à sa révélation, y compris au meneur qui l'a lancé.

Le `HiddenRoll` que `roll()` rend, et `hidden()`, sont la fiche du jet pour l'application, quel que soit son mode :
montrer à une personne ce que `view()` donne, jamais la fiche elle-même.

## Dans le journal

L'entrée d'engagement publie le mode avec l'engagement, et le hachage de l'entrée le couvre : la table sait qu'un jet
aveugle a été fait, et le mode ne peut plus changer sans briser le journal. Une entrée écrite avant les modes n'en a
pas et garde son hachage ; un jet caché gardé avant eux se lit comme celui du meneur.

Pour vérifier un jet révélé, chaque joueur se sert de `RollVerifier`, comme pour tout jet : voir
[Vérifier](verifying.md). La page de preuve de `tilttek/dice-bundle`, `dice_proof()`, montre un jet révélé et son
verdict comme elle montre les jets de `tilttek/dice` et les tirages de `tilttek/loot-tables`.
