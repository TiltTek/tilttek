<!-- phil-dev source-sha256=d751ad3e746957b1b68c8214fcc02a8264fe0860a21922ebf536150f1ed5053b -->
# Points d'extension

Le paquet est en `0.x` : ses points d'extension sont stables seulement à partir de sa version 1.0. D'ici là, une
version mineure peut les changer, et son CHANGELOG dit comment.

| Pour | Faites |
|---|---|
| Garder les tables | Implémentez `Contract\TableStore`, et passez-le à `Spotlight`. |
| Agir sur ce qui s'est passé | Implémentez `Contract\SpotlightObserver`, et passez-le à `Spotlight`. |
| Donner l'heure | Passez une `ClockInterface` PSR-20. |
| Dire quand un joueur est en retard | Passez une `FairnessPolicy` à `Spotlight::open()`. |
| Dire qui peut donner la scène, mettre en pause, fermer ou lever la main | Vérifiez-le dans l'application avant d'appeler `Spotlight`. |

## Le magasin

`Contract\TableStore` garde les tables, chacune à une version :

- `table()` en donne une par son identifiant, ou null ;
- `save()` en garde une à la version suivante et la retourne. Une table à la version 0 est neuve, et le magasin n'a
  aucune table de son identifiant ; toute autre n'est gardée que si le magasin la détient à cette version, sinon
  `SpotlightConflict` est levée, rien n'étant gardé.

Deux meneurs de jeu donnent la scène en même temps et lisent tous deux la version 7 : la première sauvegarde garde la
version 8, et la seconde est refusée avec `SpotlightConflict` ; lue de nouveau, la scène est déjà donnée.

`Store\InMemoryTableStore` les garde en mémoire, aussi longtemps que l'objet dure : il sert aux tests. Une application
les garde dans sa base de données. Une table contient des chaînes, des entiers, des booléens, des instants, sa
visibilité — une énumération dont la valeur est sa chaîne de cas —, sa politique d'équité — deux entiers —, sa file
d'identifiants, et ses joueurs, chacun avec des chaînes, des entiers et jusqu'à deux instants.

## L'observateur et ses événements

`Contract\SpotlightObserver::notify()` apprend chaque fait une fois la table gardée, par identifiants seulement :

| Événement | Quand | Contient |
|---|---|---|
| `Event\TableOpened` | Une table a été ouverte. | |
| `Event\SceneGiven` | Un joueur a reçu la scène. | le joueur |
| `Event\SceneEnded` | La scène d'un joueur s'est terminée. | le joueur, les millisecondes comptées |
| `Event\HandRaised` | Un joueur a levé la main. | le joueur |
| `Event\HandLowered` | Un joueur a baissé la main. | le joueur |
| `Event\SpotlightPaused` | Une table a été mise en pause. | |
| `Event\SpotlightResumed` | Une table compte de nouveau. | |
| `Event\PlayerJoined` | Un joueur s'est joint à la table. | le joueur |
| `Event\PlayerLeft` | Un joueur a quitté la table. | le joueur |
| `Event\TableClosed` | Une table a été fermée. | |

Chaque événement implémente `Event\SpotlightEvent`, dont `table` est un identifiant ; les événements d'un joueur
implémentent `Event\PlayerEvent`, qui ajoute `player`. Quand la scène passe, `SceneEnded` vient d'abord, puis
`SceneGiven` ; quand le détenteur part, `SceneEnded` puis `PlayerLeft` ; quand une table se ferme, `SceneEnded` puis
`TableClosed`. Un appel qui ne change rien n'annonce rien. Une application envoie un message à partir d'eux — par
Messenger, avec les identifiants seulement — et lit le reste dans le magasin : une poussée de la vue vers le meneur de
jeu et de la vue de la table vers les joueurs.

## L'horloge

`Spotlight` lit l'heure de la `ClockInterface` PSR-20 qu'on lui donne, et de rien d'autre. Entre deux appels, rien ne
se passe de soi-même : le temps de la scène en cours se compte quand on le lit. Une horloge qui recule ne compte plus
rien, jamais un temps négatif.
