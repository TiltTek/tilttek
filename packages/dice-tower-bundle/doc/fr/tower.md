<!-- phil-dev source-sha256=2be1fcc3990cf440d2261eb4be390bda227ce57b2c2cf3eb24f8e2fa31b5b55d -->
# La tour en PHP

`DiceTower` est un service public. Une table, un lanceur et un membre sont des `Phil\Resource\ResourceReference` que
l'application fournit : `table:7`, `member:42`.

## Lancer et déposer

```php
use Phil\Resource\ResourceReference;
use Tilttek\DiceTowerBundle\Application\DiceTower;

$entry = $tower->roll(ResourceReference::of('table', '7'), '4d6kh3', ResourceReference::of('member', '42'), locale: 'fr');
```

`roll()` lit l'expression dans la notation de la locale, la lance dans le journal de `TilttekDiceBundle` — au nom du
lanceur, avec l'arrondi demandé — et la dépose dans la tour de la table. `drop()` dépose un jet que le journal garde
déjà, par son identifiant, et lève `UnknownRoll` pour un jet qu'il ne garde pas :

```php
$recorded = $diceRolls->rollReplayable('1d20+5', $member);
$entry = $tower->drop($table, $recorded->id(), $member);
```

Un jet déposé est gardé dans le journal avec une position après tout dépôt antérieur, poussé sur le sujet de la table,
et remis aux relais. Un hub ou un relais qui échoue est journalisé ; le jet reste dans le journal.

## Lire les entrées

```php
$tower->entries($table);       // the last entries, the earliest first
$tower->entries($table, 41);   // the entries after the position 41
$tower->entry($table, 42);     // one entry, or null

$page = $tower->after($table, 41);
$page->entries;                // the entries after the position 41
$page->more;                   // whether others follow them
```

Chaque liste contient au plus autant d'entrées que `history`. Un jet effacé du journal depuis son dépôt est laissé de
côté et ne prend aucune place dans la liste. Un spectateur qui a manqué plus d'une page demande la suivante après la
dernière entrée lue, tant que `more` est vrai. Chaque table compte ses propres positions, à partir de 1, pour qu'elles
ne disent rien des autres tables : un spectateur retient la dernière position qu'il a vue et demande celles qui la
suivent. Une position n'est jamais donnée deux fois, même après l'effacement de son dépôt.

## Quand un spectateur perd l'accès

L'abonnement donné à un spectateur reste valide sur le hub après que l'application cesse de l'autoriser : renouvelez
le sujet de la table dès qu'elle cesse — un joueur qui quitte la table, un membre retiré — :

```php
$tower->renew($table);
```

La tour publie alors sur la génération suivante du sujet, à laquelle seul un spectateur que `TableAccess` autorise
encore est abonné : les connexions et les autorisations données avant ne reçoivent plus rien. L'ancien sujet en est
averti une fois, `{"renewed": true}`, sans aucune entrée ; le contrôleur de la surcouche lit alors l'adresse du
nouveau sujet depuis la route des entrées manquées, qui refuse un spectateur qui a perdu l'accès. Une page qui n'a pas
reçu cet avis, parce que sa connexion était coupée, trouve la nouvelle adresse à son retour.

## La charge utile

`TowerEntry::toArray()` est ce qu'un abonné reçoit, en JSON :

```json
{
    "position": 42,
    "table": "table:7",
    "roll": "0d0000000e0000000f00000010000000",
    "roller": "member:42",
    "rolled_at": "2026-11-12T20:00:00+00:00",
    "results": [
        {
            "expression": "2d{coin}",
            "total": 1,
            "output": 1,
            "sets": [
                {"notation": "2d{coin}", "die": "coin", "dice": [
                    {"value": 1, "face": "heads", "kept": true},
                    {"value": 0, "face": "tails", "kept": true}
                ]}
            ]
        }
    ]
}
```

Elle ne porte que des identifiants et le résultat. Le lanceur est la référence opaque que l'application a donnée : la
page la transforme en nom pour les spectateurs autorisés à le voir, jamais le hub. Le résumé du résultat est lu avec
des bornes — pas plus de 16 niveaux de détail du journal, pas plus de 500 dés — et ignore ce qui n'a pas la forme du
journal.

## Vie privée

Quand une personne est effacée, effacez ses jets du journal et ses dépôts des tours :

```php
$diceRolls->eraseOwner($member);
$tower->eraseRoller($member);
```

Une entrée dont le jet a été effacé du journal n'est plus donnée, même avant que son dépôt soit effacé. Une page déjà
ouverte garde les entrées qu'elle montre jusqu'à ce qu'elle soit rechargée : rien ne l'avertit de l'effacement. Une
application qui doit les retirer tout de suite fait recharger ses pages ouvertes.

## Processus de longue durée

Rien n'est gardé entre deux requêtes : l'ordre d'une tour et les entrées qu'un spectateur a manquées viennent du
journal, lu depuis son stockage chaque fois. Le stockage en mémoire, pour les tests, est vidé entre deux requêtes d'un
*worker* par l'étiquette `kernel.reset`.
