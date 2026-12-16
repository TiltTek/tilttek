<!-- phil-dev source-sha256=25eb537d8ec5a27ba49906613d5c5bbbe6b602521e6444bfd83b5396baa78fc0 -->
# Points d'extension

Le paquet est en `0.x` : ses points d'extension sont stables seulement à partir de sa version 1.0. D'ici là, une
version mineure peut les changer, et son CHANGELOG dit comment.

| Pour | Faites |
|---|---|
| Garder et chercher les créations maison | Implémentez `Contract\HomebrewStore`, et passez-le à `HomebrewHub` et à `Adoption`. |
| Garder les créations maison qu'une table suit | Implémentez `Contract\SubscriptionStore`, et passez-le à `Adoption`. |
| Garder une adoption entière | Implémentez `Contract\Transactions`, et passez-le à `Adoption`. |
| Agir sur ce qui s'est passé | Implémentez `Contract\HomebrewObserver`, et passez-le aux services. |
| Donner l'heure | Passez une `ClockInterface` PSR-20. |
| Dire qui peut publier, remixer, appuyer, retirer, adopter ou abandonner | Vérifiez-le dans l'application avant d'appeler les services. |

## Le dépôt des créations maison

`Contract\HomebrewStore` garde les créations maison, chacune à une version :

- `homebrew()` en donne une par son identifiant, ou null ;
- `save()` en garde une à la version suivante et la retourne. Une création à la version 0 est neuve, et le dépôt n'en a
  aucune de son identifiant ; toute autre n'est gardée que si le dépôt la détient à cette version, et `HomebrewConflict`
  est levée sinon, rien n'étant gardé ;
- `search()` donne les créations qui répondent à une `HomebrewSearch`, dans son ordre, la page qu'elle demande :
  `HomebrewSearch::matches()` et `HomebrewSearch::compare()` disent lesquelles et dans quel ordre, et un dépôt en base de
  données écrit la même chose comme une requête — le système de jeu de la dernière version, une étiquette, l'auteur,
  retirée ou non ; le nombre d'appuis, puis le moment de la dernière version, puis l'identifiant.

Deux membres appuient une création en même temps et lisent tous deux la version 7 : la première sauvegarde garde la
version 8, et la seconde est refusée avec `HomebrewConflict` ; relu, l'appui se refait.

Une création maison contient des chaînes, des entiers, des moments, ses étiquettes et ses appuis — des listes
d'identifiants —, sa filiation — chaque origine étant deux chaînes, un entier, un titre et une licence, dont la valeur est
sa chaîne — et ses versions. Une version est une version de `tilttek/table-rules` — un numéro, des règles, des variantes,
un système, une note, un moment et qui l'a publiée — et une licence. Une application garde les versions dans leur propre
table, une ligne par version, et les appuis dans une autre : le dépôt les lit avec la création.

`Store\InMemoryHomebrewStore` les garde en mémoire, tant que l'objet dure : il sert aux tests.

## Le dépôt des abonnements

`Contract\SubscriptionStore` garde les créations maison que suit chaque table, chaque abonnement à une version et avec
les identifiants des règles qu'il a apportées, `Subscription::$rules`, qu'il redonne tels qu'ils ont été gardés :

- `subscription()` donne l'abonnement d'une table à une création, ou null ;
- `subscriptions()` donne ceux d'une table, par identifiant de la création ;
- `save()` en garde un à la version suivante, comme le fait `HomebrewStore::save()` ;
- `remove()` en oublie un détenu à sa version, et lève `HomebrewConflict` sinon.

`Store\InMemorySubscriptionStore` les garde en mémoire, pour les tests.

## Les transactions

`Adoption` écrit deux fois pour une adoption ou un abandon : une version des règles de la table par `TableRules`, puis
l'abonnement. `Contract\Transactions::run()` exécute les deux comme un seul : une application qui garde les livres de
règles et les abonnements dans une même base de données exécute le travail dans une transaction, valide quand il
retourne, annule et relance quand il lève une exception. `Store\NoTransactions` exécute le travail tel quel ; avec lui,
un abonnement refusé après la publication des règles de la table laisse ces règles publiées.

## L'observateur et ses événements

`Contract\HomebrewObserver::notify()` est informé de chaque fait une fois gardé, par identifiants seulement :

| Événement | Quand | Contient |
|---|---|---|
| `Event\ReleasePublished` | Une version a été publiée ; la version 1 quand la création est neuve. | la version |
| `Event\HomebrewRemixed` | Une création maison a été faite à partir d'une version d'une autre. | la source, sa version |
| `Event\HomebrewEndorsed` | Un membre a appuyé une création maison. | le membre |
| `Event\EndorsementWithdrawn` | Un membre a retiré son appui. | le membre |
| `Event\HomebrewRetired` | Une création maison a été retirée. | |
| `Event\HomebrewAdopted` | Une table a adopté une version d'une création maison. | la table, la version |
| `Event\HomebrewDropped` | Une table a cessé de suivre une création maison. | la table |

Tout événement implémente `Event\HomebrewEvent`, dont `homebrew` est un identifiant. Un remix informe `HomebrewRemixed`,
puis `ReleasePublished` de sa version 1. Un appel qui ne change rien n'informe de rien. Une application envoie un message
à partir d'eux — par Messenger, avec les identifiants seuls — et lit le reste dans le dépôt : un avis aux tables qui
suivent une création quand une version sort, un avis à l'auteur quand sa création est remixée. `TableRules` informe son
propre observateur de ses propres événements, ceux de la version qu'une adoption publie.

## L'horloge

Les services lisent l'heure de la `ClockInterface` PSR-20 qu'on leur donne, et de rien d'autre : le moment d'une version,
d'un retrait et d'une adoption.

## Qui peut faire quoi

Les services vérifient ce qui appartient à une création maison : seul son auteur la publie et la retire, un auteur
n'appuie pas sa propre création, et un remix respecte la licence de sa source. Ils font confiance à leur appelant pour
dire qui appelle, et qui peut changer les règles d'une table — son maître de jeu, en règle générale.
