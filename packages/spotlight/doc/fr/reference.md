<!-- phil-dev source-sha256=039c83d6a35572854e715dd04de0160561ebdcd2df7a1e26f728020e9a26fb7b -->
# Référence

Chaque type public du paquet, avec son rôle. Les types marqués internes peuvent changer dans n'importe quelle version.

## Tables

| Type | Rôle |
|---|---|
| `Spotlight` | Le service : ouvrir, donner, donner au suivant, reprendre, lever et baisser la main, mettre en pause, reprendre, joindre, quitter, fermer, voir, et voir une campagne. |
| `Table` | Une table : ses joueurs dans l'ordre des sièges, la scène en cours, la file d'attente, son état et sa version. |
| `PlayerShare` | Le compte d'un joueur : temps tenu, scènes, la fin de sa dernière scène, et depuis quand il attend. |
| `Visibility` | Qui voit les comptes : le meneur de jeu ou toute la table. |
| `FairnessPolicy` | Quand un joueur est en retard : une fraction de la part équitable, après une période de chauffe. |
| `View\SpotlightView` | La table à un instant, pour le meneur de jeu ou pour la table. |
| `View\PlayerSpotlight` | Le projecteur d'un joueur à un instant. |
| `View\CampaignView` | Le temps partagé sur les séances d'une campagne, pour le meneur de jeu. |
| `View\PlayerCampaign` | La part d'un joueur, sur les séances où il était. |

## Ports et magasins

| Type | Rôle |
|---|---|
| `Contract\TableStore` | Garde les tables à une version. |
| `Contract\SpotlightObserver` | Informé des événements d'une table. |
| `Store\InMemoryTableStore` | Les tables en mémoire, pour les tests. |

## Événements

| Type | Rôle |
|---|---|
| `Event\SpotlightEvent` | Chaque événement : l'identifiant de la table. |
| `Event\PlayerEvent` | Un événement d'un joueur : ajoute l'identifiant du joueur. |
| `Event\TableOpened` | Une table a été ouverte. |
| `Event\SceneGiven` | Un joueur a reçu la scène. |
| `Event\SceneEnded` | La scène d'un joueur s'est terminée, avec ses millisecondes. |
| `Event\HandRaised` | Un joueur a levé la main. |
| `Event\HandLowered` | Un joueur a baissé la main. |
| `Event\SpotlightPaused` | Une table a été mise en pause. |
| `Event\SpotlightResumed` | Une table compte de nouveau. |
| `Event\PlayerJoined` | Un joueur s'est joint à la table. |
| `Event\PlayerLeft` | Un joueur a quitté la table. |
| `Event\TableClosed` | Une table a été fermée. |

## Exceptions

| Type | Rôle |
|---|---|
| `Exception\SpotlightException` | Chaque exception de la bibliothèque. |
| `Exception\InvalidSpotlight` | Une valeur hors de sa forme ou de ses bornes. |
| `Exception\SpotlightRefused` | Un changement non permis sur la table dans son état. |
| `Exception\SpotlightNotFound` | Aucune table ou aucun joueur de ce nom. |
| `Exception\SpotlightConflict` | La table a changé depuis sa lecture. |

## Interne

| Type | Rôle |
|---|---|
| `Internal\Identifier` | La forme des identifiants. |
| `Internal\Millis` | Les instants en millisecondes. |
