<!-- phil-dev source-sha256=3d8e8d1fe16787a3f8535893dc815bcca4e1f1046580a5cccba53177e4c4210e -->
# Pendant la partie

## Les signaux

Chacun, à la table, lève un signal à tout moment, sans expliquer pourquoi :

| Signal | Outil | Sens |
|---|---|---|
| `SignalKind::XCard` | carte X | retirer ce qui vient d'arriver |
| `SignalKind::Pause` | Script Change | arrêter la scène un moment |
| `SignalKind::Rewind` | Script Change | revenir en arrière et rejouer le moment autrement |
| `SignalKind::FastForward` | Script Change | passer la scène |
| `SignalKind::OpenDoor` | porte ouverte | quitter la partie |
| `SignalKind::CheckIn` | point d'étape | le meneur de jeu demande comment va chacun |
| `SignalKind::AllGood`, `Unsure`, `NotOkay` | point d'étape | les réponses : on continue, on ralentit, on arrête |

```php
$signal = $safety->raise($table, $participant, SignalKind::XCard, $isGameMaster, $now);
```

Un signal d'un outil que la table n'utilise pas lève `ToolNotEnabled` ; un point d'étape demandé par quelqu'un d'autre
que le meneur de jeu lève `NotGameMaster`.

## Anonymes par défaut

Un signal dit qui l'a levé seulement à une table qui a choisi des signaux nominatifs, et jamais une réponse à un point
d'étape ni le point d'étape lui-même. Un signal anonyme n'a pas d'auteur : le stockage n'en garde aucun, l'observateur
n'en diffuse aucun. Son identifiant est tiré au hasard, de sorte qu'il ne dit rien de qui l'a levé ni de quand.

Une table peut choisir des signaux nominatifs alors que la page d'un participant dit encore que le sien est anonyme.
`raise()` prend donc, en dernier, à qui on a dit au participant que son nom serait montré, `namedTo` : null pour
personne. Un nom qui irait plus loin qu'annoncé est omis, et le signal est levé quand même.

## Qui voit un signal

| Signal | Vu par |
|---|---|
| la porte ouverte, les réponses à un point d'étape | le meneur de jeu seul |
| le point d'étape | toute la table |
| la carte X et Script Change | toute la table, ou le meneur de jeu seul quand la table a choisi le signal discret |

`TableSafety::signals()` donne au meneur de jeu tous les signaux de la table, et aux autres ceux que voit toute la
table, les 100 derniers ou ceux qui suivent un moment donné, dans l'ordre où ils ont été levés. La liste des
participants est tirée des seuls signaux que voit toute la table : un signal discret n'en chasse jamais un des leurs,
ni ne leur apprend par son absence qu'il a été levé.

## Vu par le meneur de jeu

Le meneur de jeu marque un signal comme vu avec `TableSafety::acknowledge()` ; la méthode répond faux pour un signal que
la table n'a pas, ou déjà vu.

Chaque signal sauf le point d'étape et la réponse que tout va bien est une alerte — `SignalKind::isAlert()`,
`SignalKind::alerts()` — et attend que le meneur de jeu la voie, quel que soit le nombre de signaux qui la suivent :

```php
$safety->countUnacknowledged($table);  // 2
$page = $safety->unacknowledged($table);        // the first page, oldest first
$page->signals;                                 // its alerts
$safety->unacknowledged($table, $page->next);   // the next page; $page->next is null on the last one
```

Une page contient `TableSafety::UNACKNOWLEDGED_PAGE`, 50, alertes. La suivante commence après sa dernière alerte :
celles vues entre-temps dans une autre fenêtre ne lui en font jamais sauter. Une carte X levée avant cent autres signaux
sort de la liste de `TableSafety::signals()`, mais reste en tête des alertes pas encore vues.

## L'observateur

Un `SignalObserver` donné à `TableSafety` est informé de chaque signal une fois gardé, et de chaque signal marqué comme
vu, pour le diffuser aux écrans de la table. `Signal::toArray()` est ce qu'il diffuse : les identifiants, le genre,
l'auditoire et les moments — la référence de l'auteur seulement pour un signal nominatif.

## Points d'étape

Une réponse nomme le point d'étape auquel elle répond : son formulaire envoie l'identifiant du point d'étape qu'il
montrait, que `TableSafety::raise()` prend en dernier, et la réponse est refusée par `StaleCheckIn` si ce point d'étape
n'est plus le dernier de la table. La réponse d'un écran resté ouvert pendant que le meneur redemandait ne compte jamais
pour le nouveau point d'étape.

```php
$asked = $safety->lastCheckIn($table); // the last check-in, without its answers; null if none
$safety->raise($table, $participant, SignalKind::Unsure, false, $now, $asked->id);
```

`TableSafety::checkIn()` compte les réponses au dernier point d'étape, sans dire qui a donné quoi :

```php
$tally = $safety->checkIn($table);

$tally->askedAt;           // when the game master asked, or null
$tally->allGood;           // 3
$tally->needsAttention();  // true when someone is unsure or not okay
```

Une réponse compte une fois par signal, pour le seul point d'étape qu'elle nomme ; un point d'étape demandé de nouveau
recommence le décompte. Le stockage compte les réponses au dernier point d'étape, `SignalStore::countAnswers()`, sans
les lire : quel que soit le nombre de réponses reçues, afficher un écran coûte autant. Seule la liste de
`TableSafety::signals()` s'arrête aux `TableSafety::SIGNALS_LIMIT` derniers, 100, pour un écran. Le nombre de réponses
d'un participant à un point d'étape revient à l'application, puisqu'une réponse anonyme ne dit pas qui l'a donnée :
`tilttek/table-safety-bundle` en permet deux par défaut.
