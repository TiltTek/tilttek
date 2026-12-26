<!-- phil-dev source-sha256=d51a3e29c66aabe33b40b76f5382da993171d13a6519486296a0d773ea0b07a9 -->
# Scènes et parts

Une table a de 1 à 20 joueurs dans l'ordre des sièges, chacun nommé par un identifiant opaque : de 1 à 128 lettres,
chiffres, `_`, `.`, `:` ou `-`, commençant par une lettre, jamais une adresse. `Spotlight::open()` l'ouvre sans que
personne tienne la scène ni attende.

```php
$spotlight->open('table-4', ['player-1', 'player-2', 'player-3'], Visibility::GameMaster, new FairnessPolicy(50, 600_000));
```

## La scène

Un joueur tient la scène à la fois, ou personne.

- `give()` la donne à un joueur : la scène en cours se termine et s'ajoute au temps de son détenteur, et le temps du
  joueur compte à partir de maintenant. La donner à son détenteur ne change rien.
- `release()` la reprend : la scène en cours se termine et personne ne la tient — une scène de tout le groupe, ou du
  meneur de jeu. Ce temps n'est celui d'aucun joueur.
- `giveNext()` la donne au joueur qui devrait l'avoir ensuite, celui que nomme `SpotlightView::$suggested`.

Chaque scène donnée ajoute un aux `scenes` du joueur ; chaque scène terminée note quand, pour `sinceLastScene`.

## La file d'attente

Un joueur qui veut la scène lève la main avec `raiseHand()` : il attend au bout de la file, premier arrivé, premier
servi. Un joueur qui attend déjà, ou qui tient la scène, ne bouge pas. `lowerHand()` le sort de la file ; lui donner la
scène aussi, sans événement `HandLowered`.

## Le prochain joueur

`giveNext()` et `SpotlightView::$suggested` choisissent le même joueur :

1. la première main levée ;
2. sinon, parmi les joueurs qui ne tiennent pas la scène, celui qui l'a tenue le moins ;
3. à temps égal, un joueur qui n'a jamais eu la scène, puis celui dont la dernière scène s'est terminée le plus tôt ;
4. à attentes égales, le premier dans l'ordre des sièges.

Une table où personne d'autre ne peut prendre la scène — un seul joueur qui la tient — ne change pas, et ne suggère
personne.

## Les pauses

`pause()` arrête le compte : la scène en cours garde le temps qu'elle avait, et ne compte plus jusqu'à `resume()`. Une
scène donnée pendant que la table est en pause commence en pause. Mettre en pause ou reprendre deux fois ne change rien.

## Les sièges

`join()` assoit un joueur au dernier siège, avec un compte vide, jusqu'à 20 joueurs. `leave()` retire un joueur avec son
compte : sa scène se termine d'abord s'il la tient, et il quitte la file. Le dernier joueur ne part pas : la table se
ferme.

## La fermeture

`close()` termine la scène en cours, vide la file et ferme la table : tout changement après elle est refusé avec
`SpotlightRefused`, et sa vue se lit toujours.

## Les parts

`view()` donne le projecteur à l'instant de l'horloge, sous forme de `View\SpotlightView` :

| Champ | Ce qu'il contient |
|---|---|
| `holder` | Le joueur qui tient la scène, ou null. |
| `paused`, `closed` | L'état de la table. |
| `total` | Les millisecondes pendant lesquelles chaque joueur a tenu la scène ; le temps repris n'est pas compté. |
| `suggested` | Le prochain joueur, ou null ; null sur une table fermée. |
| `queue` | Les joueurs en attente, premier arrivé en premier. |
| `players` | Le `View\PlayerSpotlight` de chaque joueur, dans l'ordre des sièges. |
| `version` | La version lue, pour que l'écran sache qu'il est en retard. |

Chaque `PlayerSpotlight` contient les millisecondes `held` du joueur, la scène en cours comptée, ses `scenes`, sa
`share` de `total` en points de base — 10 000 est le tout, arrondi vers le bas —, s'il est `holding`, sa
`waitingPosition` à partir de 1 et `waitingFor` en millisecondes, `sinceLastScene` — null avant sa première scène, 0
pendant qu'il en tient une — et s'il est `behind`.

## Qui est en retard

Une `FairnessPolicy` dit quand un joueur est en retard : son temps est sous `behindBelow` pour cent de la part
équitable — `total` divisé par les joueurs — une fois que `total` atteint `warmUp` millisecondes. La valeur par défaut
est la moitié de la part équitable après dix minutes ; `behindBelow` va de 1 à 100 et `warmUp` de 0 à un jour. Un joueur
seul n'est jamais en retard, ni personne tant que rien n'est compté.

## Sur une campagne

Un joueur un peu en retrait à chaque séance ne se voit que sur la durée. `campaign()` additionne les tables d'une
campagne, que l'application lit dans son propre magasin, car une table ne connaît pas sa campagne :

```php
$view = $spotlight->campaign($tablesOfTheCampaign);   // at most 1000, each once
$view->sessions;                                      // those that counted some time
$view->player('player-2')->share;                     // 2000: 20 % of the time
$view->player('player-2')->evenShare;                 // 3333: what an even split would give
```

Chaque `View\PlayerCampaign` se lit sur les séances où le joueur était, jamais sur les autres : une absence ne baisse
aucune part. Il contient le nombre de ses `sessions`, les millisecondes `held`, les `scenes`, le `total` tenu par tous
les joueurs à ces séances, la `share` du joueur en points de base, et l'`evenShare` qu'il aurait si chaque séance était
partagée également entre ses joueurs. Un joueur qui a quitté une table est parti avec son compte, et se lit comme absent
de celle-ci.

Ce sont des faits, pas des notes : personne n'est signalé en retard, et les joueurs viennent dans l'ordre où ils se sont
assis la première fois. Certains joueurs aiment écouter ; le meneur de jeu demande avant de conclure. La vue est pour le
meneur de jeu seul, quelle que soit la `Visibility` des tables.

## Qui voit quoi

`Visibility` dit qui voit les comptes :

- `Visibility::GameMaster`, la valeur par défaut : `toTableArray()` donne à la table le détenteur, l'état, la file et
  le `holding` et la `waitingPosition` de chaque joueur, sans `total`, sans `suggested` et sans aucun compte ;
- `Visibility::Table` : `toTableArray()` donne la vue entière, comme le fait `toArray()`.

`toArray()` donne toujours la vue entière : l'application l'envoie au meneur de jeu seul.
