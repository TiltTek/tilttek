<!-- phil-dev source-sha256=d4742b6d6ce3e5e9cfe44b17db2a54726c6b632dc684dd41642d09aa53f2b3b3 -->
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
$safety->unacknowledged($table);       // the first page, oldest first
$safety->unacknowledged($table, 50);   // the next page
```

Une page contient `TableSafety::UNACKNOWLEDGED_PAGE`, 50, alertes. Une carte X levée avant cent autres signaux sort de
la liste de `TableSafety::signals()`, mais reste en tête des alertes pas encore vues.

## L'observateur

Un `SignalObserver` donné à `TableSafety` est informé de chaque signal une fois gardé, et de chaque signal marqué comme
vu, pour le diffuser aux écrans de la table. `Signal::toArray()` est ce qu'il diffuse : les identifiants, le genre,
l'auditoire et les moments — la référence de l'auteur seulement pour un signal nominatif.

## Points d'étape

`TableSafety::checkIn()` compte les réponses données depuis le dernier point d'étape, sans dire qui a donné quoi :

```php
$tally = $safety->checkIn($table);

$tally->askedAt;           // when the game master asked, or null
$tally->allGood;           // 3
$tally->needsAttention();  // true when someone is unsure or not okay
```

Une réponse compte une fois par signal ; un point d'étape demandé de nouveau recommence le décompte. Le décompte lit le
dernier point d'étape et chaque réponse qui le suit par `SignalStore::lastCheckIn()`, quel que soit le nombre de signaux
levés depuis ; seule la liste de `TableSafety::signals()` s'arrête aux `TableSafety::SIGNALS_LIMIT` derniers, 100, pour
un écran.
