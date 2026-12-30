<!-- phil-dev source-sha256=7304bed3443be248b56553536967961bff516b537fb71c6a836af315099feeb1 -->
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

Le bundle l'appelle pour vous quand l'application émet un événement une fois l'accès retiré : implémentez
[`TableDepartures`](extension-points.md#quand-un-spectateur-perd-laccès). Un accès qui expire seul n'émet rien : appelez
`renew()` à son terme.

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
    "dropped_at": "2026-11-12T20:00:00+00:00",
    "results": [
        {
            "expression": "2d{coin}",
            "total": 1,
            "output": 1,
            "sets": [
                {"notation": "2d{coin}", "die": "coin", "dice": [
                    {"value": 1, "face": "heads", "kept": true},
                    {"value": 0, "face": "tails", "kept": true}
                ], "group": null, "place": null, "totals": false}
            ],
            "partial": false
        }
    ]
}
```

Elle ne porte que des identifiants et le résultat. Le lanceur est la référence opaque que l'application a donnée : la
page la transforme en nom pour les spectateurs autorisés à le voir, jamais le hub. `rolled_at` dit quand les dés ont été
lancés, `dropped_at` quand le jet est tombé dans cette tour : une page qui montre les nouveautés compare `dropped_at`.

Au plus 500 dés sont listés ; `partial` est vrai quand il en manque. Le total est toujours celui du jet entier. Le
résumé ignore ce qui n'a pas la forme du journal.

Dans un groupe, `{4d6, 3d8}kh1`, les sommes des expressions forment un ensemble à part, dont `totals` est vrai, dans
l'ordre des expressions. Chaque ensemble lancé pour l'une d'elles donne le rang de cet ensemble dans `sets`, `group`, et
la somme qu'il a faite, `place`, à partir de 0. Les dés d'une somme qui n'est pas gardée n'ont pas compté, bien qu'ils
soient `kept` dans leur propre ensemble.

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
