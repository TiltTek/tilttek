<!-- phil-dev source-sha256=73e509c989e275dce4446c1249c2917944ebb86a0835385e3529629af23b2e02 -->
# Utilisation

## Les sortes de jetons

Les `TableRules` d'une table énumèrent les sortes de jetons qu'elle distribue, 16 au plus, et ses meneurs de jeu, 16 au
plus. Un `TokenKind` a :

| Champ | Sens | Valeur par défaut |
|---|---|---|
| `key`, `name` | La clé, de 1 à 64 caractères parmi `a-z`, `0-9` et `-` à l'intérieur, et le nom affiché | — |
| `cap` | Combien un détenteur en garde au plus, de 1 à 1 000 | — |
| `scope` | `character` ou `player` : à qui sont les jetons, et donc ce que compte le plafond | `character` |
| `refresh`, `refresh_to` | `never`, ou `each-session` jusqu'à `refresh_to`, de 1 au plafond | `never`, 0 |
| `carry_over` | Combien un détenteur en garde d'une session à la suivante, de 0 au plafond, ou null pour tous | null |
| `grants` | `game-masters` ou `anyone` | `game-masters` |
| `transferable` | S'ils passent d'un détenteur à un autre | false |
| `evolving_luck` | La règle selon laquelle un jet donne ou prend de ces jetons, voir [La chance évolutive](#la-chance-évolutive) | null |

Quelques tables, écrites comme `TableRules::fromJson()` les lit :

```json
{
    "kinds": [
        {"key": "inspiration", "name": "Inspiration", "cap": 1, "transferable": true},
        {"key": "bennies", "name": "Bennies", "cap": 5, "scope": "player", "refresh": "each-session",
         "refresh_to": 3, "carry_over": 0, "grants": "anyone", "transferable": true},
        {"key": "fate", "name": "Fate points", "cap": 10, "refresh": "each-session", "refresh_to": 3}
    ],
    "game_masters": ["member:7"]
}
```

L'inspiration se garde et ne revient jamais d'elle-même ; trois bonus reviennent à chaque session et aucun n'est
gardé ; les points de destin remontent jusqu'à trois, et ceux au-dessus sont gardés. `fromJson()` refuse, avec
`InvalidTokenRule`, un champ qu'il ne connaît pas, une valeur du mauvais type, deux sortes de même clé, un montant de
rafraîchissement sur une sorte jamais rafraîchie, et un texte de plus de 64 Kio ou de plus de 6 niveaux de profondeur.

## Octroyer, dépenser, passer

```php
$tokens->grant($table, 'fate', $ana, 2, $gm, 'op-1', 'A clever plan');
$tokens->spend($table, 'fate', $ana, 1, $ana, 'op-2', 'Reroll');
$tokens->transfer($table, 'bennies', $ana, $bo, 1, $ana, 'op-3');
```

| Opération | Qui le peut | Refusée quand |
|---|---|---|
| `grant()` | Un meneur de jeu ; n'importe qui pour une sorte octroyée par `anyone` | Le détenteur dépasserait le plafond |
| `spend()` | Un meneur de jeu, ou un acteur qui contrôle le détenteur | Le détenteur a moins de jetons |
| `transfer()` | Un meneur de jeu, ou un acteur qui contrôle le donneur | La sorte n'est pas transférable, le donneur en a moins, le receveur dépasserait le plafond, ou les deux sont le même |

Un montant va de 1 au plafond de sa sorte. Une raison, si elle est donnée, compte de 1 à 280 caractères, sans caractère
de contrôle. Chaque opération retourne un `Receipt` : les entrées qu'elle a écrites, le solde qu'elle a laissé à son
premier détenteur, et `replayed` quand elle avait déjà été faite.

## Remplacer un personnage

Quand un joueur change de personnage, un meneur de jeu déplace tout ce que l'ancien détient vers le nouveau, en une seule
opération :

```php
$preview = $tokens->previewReplacement($table, $old, $new);

foreach ($preview->kinds as $kind) {
    // $kind->kind, how many move ($kind->amount), and what the new one has before and after ($kind->before, $kind->after)
}

if ($preview->isPossible()) {
    $tokens->replaceHolder($table, $old, $new, $gm, 'op-5', 'Old fell in the pit');
}
```

Chaque sorte des règles est déplacée, transférable ou non, toutes ou aucune : quand une sorte ferait dépasser le plafond
au nouveau personnage, `fits()` est faux pour elle et le remplacement est refusé ; dépensez-en ou relevez d'abord le
plafond. Les jetons détenus au-dessus d'un plafond abaissé depuis sont déplacés tels quels. Les soldes sont relus quand
le remplacement s'écrit : l'aperçu dit ce qui se passerait à ce moment.

Seul un meneur de jeu remplace un détenteur. L'ancien personnage reste à zéro et ne fait plus partie des détenteurs
qu'une séance rafraîchit, sauf si un meneur lui redonne des jetons ou le nomme au début de la séance. Le remplacement d'un
détenteur que le registre ne nomme pas, ou déjà remplacé, est refusé. Les jetons d'une sorte retirée des règles restent
où ils sont.

## La chance évolutive

Une sorte avec `evolving_luck` bouge avec les jets de ses détenteurs : un jet haut laisse plus de chance pour les
suivants, un jet bas en laisse moins — ou l'inverse, pour une table qui console les mauvais jets.

```json
{"key": "luck", "name": "Luck", "cap": 10,
 "evolving_luck": {"rule": "thirds", "low_to": 33, "high_from": 67, "low": -1, "middle": 0, "high": 1}}
```

| Champ | Sens | Valeur par défaut |
|---|---|---|
| `rule` | Le nom de la règle, gardé dans le registre, avec les caractères d'une clé | — |
| `low_to` | Le pourcentage de l'étendue jusqu'où un résultat est bas, de 0 à 99 | 33 |
| `high_from` | Le pourcentage à partir duquel un résultat est haut, au-dessus de `low_to` et jusqu'à 100 | 67 |
| `low`, `middle`, `high` | Les jetons que chaque zone donne, ou prend sous zéro, 100 au plus | -1, 0, 1 |

```php
use Tilttek\LuckTokens\Luck\Roll;

$receipt = $tokens->adjust($table, 'luck', $ana, new Roll(result: 18, lowest: 1, highest: 20), $gm, 'op-4');

$entry = $receipt->entries[0];
$entry->change;          // 1, or 0 when Ana had 10 already
$entry->luck->zone;      // LuckZone::High
$entry->luck->rule;      // 'thirds'
$entry->luck->asked;     // 1
```

Les pourcentages mesurent le chemin du résultat le plus bas au plus haut, pas les probabilités : sur 2d6, la zone
médiane sort plus souvent que les deux autres. Le changement s'arrête à zéro et au plafond, et l'entrée est écrite même
quand rien ne change : `asked` à côté de `change` dit à un détenteur pourquoi un bon jet n'a rien donné. Puisque
l'entrée garde la règle, la zone et le jet, une règle changée plus tard ne réécrit rien.

Un jet peut donner des jetons, il est donc compté par qui peut les octroyer : un meneur de jeu, ou, pour une sorte
octroyée par `anyone`, un acteur qui contrôle le détenteur. La bibliothèque ne lance pas les dés : l'application lui
donne un jet qu'elle a fait elle-même, avec `tilttek/dice` par exemple, jamais un nombre envoyé par un navigateur.

## L'identifiant d'une opération

L'appelant nomme chaque opération, de 1 à 64 caractères parmi les lettres, les chiffres, `.`, `_`, `:` et `-` — un ULID
créé quand le formulaire est dessiné, par exemple. Le même identifiant avec les mêmes valeurs redonne ce que l'opération
a écrit, n'écrit rien de plus et ne répartit rien ; avec d'autres valeurs, il est refusé avec `TokenRefused`. Une
dépense renvoyée après l'épuisement des jetons reste une reprise, pas un refus.

## Les sessions

```php
$tokens->startSession($table, 'session-14', [$newPlayer], $gm, 'op-9');
```

Un meneur de jeu commence une session une seule fois. Pour chaque sorte et chaque détenteur — ceux que le registre
nomme, et ceux qu'on donne, qui se joignent à la table —, le détenteur garde ce qu'il a, ou au plus la conservation,
puis une sorte rafraîchie à chaque session le ramène à son montant de rafraîchissement. Un détenteur dont les jetons ne
changent pas n'a aucune entrée ; le début lui-même est toujours écrit. La même session commencée par une autre
opération est refusée.

## Lire le registre

```php
$tokens->balance($table, 'fate', $ana);    // 1
$tokens->balances($table);                 // every holder and kind the ledger names, zero included
$tokens->log($table);                      // every entry, by position
$tokens->log($table, $ana);                // the entries of one holder
```

Une `LedgerEntry` donne sa position, l'opération qui l'a écrite, son `EntryType`, la sorte et le détenteur, le
changement et le solde qu'elle a laissé, l'acteur, l'heure en UTC, la raison et la session. `toArray()` l'écrit pour la
page de vérification ou le stockage, et `fromArray()` la relit.

## Effacer un membre

```php
$erased = $tokens->eraseHolder(ResourceReference::of('member', '8'));   // HolderErased, or null
```

Quand un membre part, sa référence cède la place à un pseudonyme dans chaque entrée de chaque registre, comme détenteur
et comme acteur : `erased:` et 32 chiffres hexadécimaux aléatoires, tirés pour cet effacement seul, de sorte que deux
membres effacés ne se distinguent jamais l'un de l'autre et ne se rattachent jamais à leur compte. Les positions, les
changements, les soldes et l'ordre restent : la vérification des autres détenteurs s'additionne encore, et les jetons
que le membre détenait restent au pseudonyme. C'est la seule réécriture d'un registre qui, autrement, ne fait que
grandir.

Un effacement envoyé de nouveau ne trouve aucune entrée qui nomme le membre, n'écrit rien, ne répartit rien et renvoie
null. Sinon `HolderErased` est réparti, avec le pseudonyme et le nombre d'entrées réécrites, puis renvoyé ; il ne nomme
ni le membre ni une table. Une opération du membre envoyée de nouveau après l'effacement ne correspond plus à ce qui a
été écrit, et est refusée comme un identifiant réutilisé.

La raison d'une entrée que le membre détient est effacée : elle a été écrite à son sujet, et la vérification des soldes
n'a besoin que des changements. La raison d'une entrée que le membre a écrite pour un autre détenteur reste, puisqu'elle
concerne ce détenteur : une application qui laisse les joueurs saisir des raisons en exclut les noms, ou offre des
raisons à choisir dans une liste. Les meneurs de jeu nommés dans les règles d'une table sont à l'application de les
changer.

## Les opérations simultanées

La bibliothèque lit la dernière position du registre, vérifie l'opération selon les soldes, et ajoute ses entrées
juste après cette position. Un stockage qui y trouve une autre entrée refuse l'ajout avec `LedgerConflict` ; la
bibliothèque relit alors — l'opération faite entre-temps sous le même identifiant est une reprise — et vérifie de
nouveau, trois fois en tout, avant que le conflit n'atteigne l'appelant, qui peut réessayer plus tard. Un registre
prend 100 000 entrées au plus : une opération qui les dépasserait est refusée à la première entrée au-delà, avant de
construire les autres — une session ouverte pour de nombreux détenteurs comprise.
