<!-- phil-dev source-sha256=eb216b091c6ec3f52fdfea78abb523d7f59026a2bb16dedc56ef47907205bd34 -->
# Référence

Chaque type public du paquet, avec son rôle. Les types marqués internes peuvent changer dans n'importe quelle version.

## Tables

| Type | Rôle |
|---|---|
| `Presence` | Le service : ouvrir, admettre, retirer, connecter, déconnecter, balayer, fixer la disponibilité, la visibilité et le statut, effacer, fermer, lister qui est en ligne, et voir. |
| `Table` | Une table : ses membres en ordre, sa politique, son statut et son étiquette, si elle est fermée, et sa version. |
| `Member` | Un membre : rôle, visibilité, disponibilité et retour prévu, connexions, dernier contact, et si la table a appris son arrivée. |
| `Connection` | Une connexion d'un membre et son dernier battement. |
| `PresencePolicy` | Le délai d'expiration des battements, le délai de grâce, le maximum de connexions et la visibilité par défaut. |
| `Role` | Le rôle d'un membre : maître de jeu, assistant, joueur ou observateur ; les deux premiers dirigent. |
| `Availability` | Ce que dit un membre : ici, absent ou en pause. |
| `Visibility` | Qui voit un membre : la table, les meneurs ou personne. |
| `TableStatus` | Le statut propre de la table : en rassemblement, en jeu, en suspens ou en pause. |
| `PresenceState` | Un membre tel qu'un observateur le voit : en ligne, absent, en pause ou hors ligne. |
| `View\PresenceView` | La présence de la table telle qu'un observateur la voit. |
| `View\MemberPresence` | La présence d'un membre telle qu'un observateur la voit. |

## Ports et magasins

| Type | Rôle |
|---|---|
| `Contract\PresenceStore` | Garde les tables à une version. |
| `Contract\PresenceObserver` | Informé des événements d'une table. |
| `Contract\BlockList` | Dit si un membre a bloqué un observateur. |
| `Store\InMemoryPresenceStore` | Les tables en mémoire, pour les tests. |

## Événements

| Type | Rôle |
|---|---|
| `Event\PresenceEvent` | Tout événement : l'identifiant de la table. |
| `Event\MemberEvent` | Un événement d'un membre : ajoute l'identifiant du membre. |
| `Event\TableOpened` | Une table a été ouverte. |
| `Event\MemberAdmitted` | Un membre a été admis. |
| `Event\MemberArrived` | Un membre est arrivé, une fois par séjour. |
| `Event\MemberLeft` | Un membre est parti. |
| `Event\AvailabilityChanged` | Un membre a dit autre chose de lui-même, avec la disponibilité. |
| `Event\VisibilityChanged` | Un membre a changé qui le voit, avec la visibilité. |
| `Event\PresenceForgotten` | La présence d'un membre a été effacée. |
| `Event\MemberRemoved` | Un membre a été retiré. |
| `Event\TableStatusChanged` | Le statut ou l'étiquette de la table a changé, avec le statut. |
| `Event\TableClosed` | Une table a été fermée. |

## Exceptions

| Type | Rôle |
|---|---|
| `Exception\PresenceException` | Toute exception de la bibliothèque. |
| `Exception\InvalidPresence` | Une valeur hors de sa forme ou de ses bornes. |
| `Exception\PresenceRefused` | Un changement non permis sur la table dans son état. |
| `Exception\PresenceNotFound` | Aucune table ou aucun membre de ce nom. |
| `Exception\PresenceConflict` | La table a changé depuis sa lecture. |

## Interne

| Type | Rôle |
|---|---|
| `Internal\Identifier` | La forme de tout identifiant. |
| `Internal\Millis` | Des instants en millisecondes depuis l'époque. |
