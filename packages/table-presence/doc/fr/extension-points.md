<!-- phil-dev source-sha256=9bd66e9527553ac18695d056cc9b0cce5fa11f3c2f8f8846c01116503f093cf7 -->
# Points d'extension

Le paquet est en `0.x` : ses points d'extension sont stables seulement à partir de sa version 1.0. D'ici là, une
version mineure peut les changer, et son CHANGELOG dit comment.

| Pour | Faites |
|---|---|
| Garder les tables | Implémentez `Contract\PresenceStore` et passez-le à `Presence`. |
| Agir sur ce qui s'est passé | Implémentez `Contract\PresenceObserver` et passez-le à `Presence`. |
| Cacher un membre à ceux qu'il a bloqués | Implémentez `Contract\BlockList` et passez-le à `Presence`. |
| Donner l'heure | Passez une `ClockInterface` PSR-20. |
| Régler le délai d'expiration, le délai de grâce, le maximum de connexions et la visibilité par défaut | Passez une `PresencePolicy` à `Presence::open()`. |
| Dire qui peut admettre, retirer, fixer le statut, fermer, ou parler pour un membre | Vérifiez-le dans l'application avant d'appeler `Presence`. |

## Le magasin

`Contract\PresenceStore` garde les tables, chacune à une version :

- `table()` en donne une par son identifiant, ou null ;
- `save()` en garde une à la version suivante et la retourne. Une table à la version 0 est neuve et le magasin n'a pas
  son identifiant ; toute autre n'est gardée que si le magasin la tient à cette version, sinon `PresenceConflict` est
  levée et rien n'est gardé.

Deux onglets envoient un battement en même temps et lisent tous deux la version 7 : le premier `save()` garde la
version 8, et le second est refusé avec `PresenceConflict`. Un battement ainsi refusé n'a pas besoin de reprise : le
battement suivant le porte. Tout autre changement se refait sur ce qu'on relit.

`Store\InMemoryPresenceStore` les garde en mémoire, tant que l'objet dure : il sert aux tests. Une application les garde
dans sa base de données. Une table contient des chaînes, une version entière, un booléen, son statut — une énumération
dont la valeur est sa chaîne de cas —, sa politique — trois entiers et une énumération —, et ses membres, chacun avec
des chaînes, des énumérations, un booléen, jusqu'à deux moments et leurs connexions, chacune un identifiant et un
moment.

## L'observateur et ses événements

`Contract\PresenceObserver::notify()` apprend chaque fait une fois la table gardée, par identifiants seulement :

| Événement | Quand | Contient |
|---|---|---|
| `Event\TableOpened` | Une table a été ouverte. | |
| `Event\MemberAdmitted` | Un membre a été admis. | le membre |
| `Event\MemberArrived` | Un membre est arrivé : sa première connexion d'un séjour. | le membre |
| `Event\MemberLeft` | Un membre est parti : aucune connexion vivante et son délai de grâce est écoulé ; ou il a été retiré, effacé, ou la table a été fermée. | le membre |
| `Event\AvailabilityChanged` | Un membre a dit autre chose de lui-même. | le membre, la disponibilité |
| `Event\VisibilityChanged` | Un membre a changé qui le voit. | le membre, la visibilité |
| `Event\PresenceForgotten` | La présence d'un membre a été effacée. | le membre |
| `Event\MemberRemoved` | Un membre a été retiré. | le membre |
| `Event\TableStatusChanged` | Le statut ou l'étiquette de la table a changé. | le statut |
| `Event\TableClosed` | Une table a été fermée. | |

Tout événement implémente `Event\PresenceEvent`, dont `table` est un identifiant ; les événements d'un membre
implémentent `Event\MemberEvent`, qui ajoute `member`. Quand un membre qui était là est retiré, `MemberLeft` vient
d'abord, puis `MemberRemoved` ; quand sa présence est effacée, `MemberLeft` puis `PresenceForgotten` ; quand une table
se ferme, un `MemberLeft` par membre qui était là, en ordre, puis `TableClosed`. Un appel qui ne change rien n'annonce
rien.

Les événements ne disent pas qui peut voir le membre : une application envoie un message à partir d'eux — par
Messenger, avec les identifiants seuls —, puis pousse à chaque membre la vue que `Presence::view()` construit pour lui,
jamais l'événement lui-même. Un membre caché des autres n'apparaît ainsi jamais dans une poussée.

## La liste de blocage

`Contract\BlockList::blocks()` dit si un membre a bloqué un observateur. Elle est interrogée pendant la construction
d'une vue, une fois par autre membre ; une application répond à partir de ce qu'elle tient en mémoire pour la requête,
ou d'un cache, non d'une requête par appel.

## L'horloge

`Presence` lit l'heure de la `ClockInterface` PSR-20 qu'on lui donne, et de rien d'autre. Une horloge qui recule compte
une connexion comme vivante, jamais comme partie avant son heure.
