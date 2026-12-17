<!-- phil-dev source-sha256=a60af6abf9494befed744adf6a787f6fb2393e81d5c99747c7e630280cb300bb -->
# Référence

Chaque type public du paquet, avec son rôle. Les types marqués internes peuvent changer dans n'importe quelle version.

## Créations maison

| Type | Rôle |
|---|---|
| `HomebrewHub` | Le service du hub : publier, remixer, appuyer, retirer un appui, retirer une création, chercher, lire et comparer des versions. |
| `Draft` | Ce qu'un auteur publie : titre, résumé, étiquettes, licence et contenu d'une version des règles d'une table. |
| `Release` | Une version publiée : une version de `tilttek/table-rules` et sa licence. |
| `Homebrew` | Une création maison : son auteur, sa fiche, ses versions, sa filiation, ses appuis, son retrait et sa version. |
| `Origin` | La mention d'origine qu'un remix garde d'une version dont il vient. |
| `Licence` | La licence d'une version, et les remix qu'elle permet. |
| `HomebrewSearch` | Ce que demande une recherche : système, étiquette, auteur, retirées ou non, ordre et page. |
| `SearchOrder` | L'ordre d'une recherche : les plus appuyées, ou les plus récemment publiées. |
| `View\HomebrewCard` | Une création maison telle qu'une liste la montre. |

## Adoption

| Type | Rôle |
|---|---|
| `Adoption` | Le service des créations maison d'une table : adopter une version, abandonner une création, lire les abonnements. |
| `Subscription` | Une table qui suit une création maison, à la version qu'elle a adoptée, avec les règles que celle-ci a apportées. |
| `View\SubscriptionView` | Une création maison qu'une table suit, où en est la table, et ce qu'une version plus récente change. |
| `View\SubscriptionState` | À jour, mise à jour disponible, ou retirée. |

## Paquets de contenu

| Type | Rôle |
|---|---|
| `Codec\DraftJson` | Un brouillon en document JSON, écrit et relu. |

## Ports et dépôts

| Type | Rôle |
|---|---|
| `Contract\HomebrewStore` | Garde les créations maison à une version, et les cherche. |
| `Contract\SubscriptionStore` | Garde les abonnements des tables à une version. |
| `Contract\Transactions` | Exécute les écritures d'une adoption comme une seule. |
| `Contract\HomebrewObserver` | Informé des événements du hub. |
| `Store\InMemoryHomebrewStore` | Les créations maison en mémoire, pour les tests. |
| `Store\InMemorySubscriptionStore` | Les abonnements en mémoire, pour les tests. |
| `Store\NoTransactions` | Exécute le travail sans transaction, pour les tests. |

## Événements

| Type | Rôle |
|---|---|
| `Event\HomebrewEvent` | Tout événement : l'identifiant de la création maison. |
| `Event\ReleasePublished` | Une version a été publiée. |
| `Event\HomebrewRemixed` | Une création maison a été faite à partir d'une version d'une autre. |
| `Event\HomebrewEndorsed` | Un membre a appuyé une création maison. |
| `Event\EndorsementWithdrawn` | Un membre a retiré son appui. |
| `Event\HomebrewRetired` | Une création maison a été retirée. |
| `Event\HomebrewAdopted` | Une table a adopté une version. |
| `Event\HomebrewDropped` | Une table a cessé de suivre une création maison. |

## Exceptions

| Type | Rôle |
|---|---|
| `Exception\HomebrewException` | Toute exception de la bibliothèque. |
| `Exception\InvalidHomebrew` | Une valeur hors de sa forme ou de ses bornes. |
| `Exception\HomebrewRefused` | Un changement non permis dans l'état de la création maison ou de la table. |
| `Exception\HomebrewNotFound` | Aucune création maison, version ou abonnement de ce genre. |
| `Exception\HomebrewConflict` | La création maison ou l'abonnement a changé depuis sa lecture. |

## Interne

| Type | Rôle |
|---|---|
| `Internal\Identifier` | La forme des identifiants. |
| `Internal\Text` | La forme des textes gardés. |
