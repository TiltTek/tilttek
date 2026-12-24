<!-- phil-dev source-sha256=199d9a06af41e21ba318d50bab27140fd225b8e5c32c03673338e8fe01b4e451 -->
# Journal des modifications

[English](CHANGELOG.md)

Tous les changements notables de `tilttek/homebrew-hub` seront consignés dans ce fichier.

Les mises à jour devraient suivre les principes de [Keep a CHANGELOG](https://keepachangelog.com/).

## Non publié

La prochaine version est la 0.2.1-alpha.

### Sécurité

- Exige `tilttek/table-rules` 0.1.2-alpha, sa dernière version de sécurité ; les versions antérieures ne sont plus
  acceptées.

## 0.2.0-alpha - 2026-12-18

`Subscription::adopting()` prend les règles que la version a apportées, et un
dépôt d'abonnements les garde.

### Sécurité

- `Adoption` remplaçait ou retirait, à une adoption ou à un abandon, toute règle dont l'identifiant commençait par celui
  de la création et un point : les règles que la table avait nommées ainsi elle-même, et celles d'une création dont
  l'identifiant prolonge le sien — `grit` et `grit.ty` —, étaient perdues. `Subscription::$rules` garde maintenant les
  identifiants des règles que la version adoptée a apportées, et seules celles-là sont remplacées ou retirées ; une
  version qui apporte une règle de l'identifiant d'une règle que la table détient sans que l'abonnement l'ait apportée
  est refusée par `HomebrewRefused` (audit T-35).

### Modifié

- `Subscription` prend et donne `rules`, jusqu'à 200 identifiants, et `toArray()` les contient ;
  `Subscription::adopting()` les prend en quatrième argument. Un `Contract\SubscriptionStore` les garde avec
  l'abonnement.

## 0.1.1-alpha - 2026-12-08

### Sécurité

- Exige `tilttek/table-rules` 0.1.1-alpha, qui n'accepte plus les versions de `tilttek/rpg-systems` antérieures à son
  correctif de sécurité ; les versions antérieures ne sont plus acceptées.

## 0.1.0-alpha - 2026-11-29

### Ajouté

- `Draft` : ce qu'un auteur publie — un titre, un résumé, jusqu'à 10 étiquettes, une licence et le contenu d'une version
  de `tilttek/table-rules` —, borné et vérifié, l'identifiant d'une règle comptant 79 caractères au plus ;
  `Draft::fromRelease()` en démarre un à partir d'une version.
- `Release`, `Homebrew` et `Origin` : une création maison de 50 versions au plus, jamais modifiées une fois publiées, la
  mention d'origine de 10 créations au plus qu'elle remixe, l'original en premier, jusqu'à 10 000 membres qui l'appuient,
  son retrait et sa version.
- `Licence` : les licences Creative Commons 4.0, le domaine public et tous droits réservés, leurs identifiants SPDX, et
  les licences sous lesquelles quelqu'un d'autre peut remixer — aucune après une licence sans œuvres dérivées, la même
  après une licence avec partage dans les mêmes conditions, une licence non commerciale après une licence non
  commerciale.
- `HomebrewHub` : une création publiée avec sa version 1, puis les versions suivantes par son auteur seul, la dernière
  version de nouveau refusée, une version de remix tenue à la licence de sa source ; un remix d'une version qui mentionne
  sa source et sa filiation ; des appuis donnés une fois et retirés, jamais par l'auteur ; une création retirée pour de
  bon ; les différences entre deux versions ; il ne garde aucun état entre les appels et lit une horloge PSR-20.
- `HomebrewSearch`, `SearchOrder` et `View\HomebrewCard` : des créations trouvées par système de jeu, étiquette et
  auteur, retirées ou non, les plus appuyées ou les plus récemment publiées d'abord, de 1 à 100 par page, en données
  simples.
- `Adoption` et `Subscription` : une version adoptée dans les règles d'une table, ses règles sous l'identifiant de la
  création à côté de celles de la table, une autre version à sa place, les variantes jointes, le système de jeu pris ou
  vérifié, chaque joueur sollicité de nouveau ; une création abandonnée et ses règles retirées ; jusqu'à 20 créations par
  table ; les règles de la table et l'abonnement gardés dans un seul `Contract\Transactions`.
- `View\SubscriptionView` et `View\SubscriptionState` : les créations qu'une table suit, à jour, avec une mise à jour et
  ce qu'elle change, ou retirées.
- `Codec\DraftJson` : un brouillon en document JSON d'un format nommé et versionné, relu dans la limite de 512 Kio, chaque
  clé et chaque type vérifiés, et sa cible de fuzzing.
- Les événements `ReleasePublished`, `HomebrewRemixed`, `HomebrewEndorsed`, `EndorsementWithdrawn`, `HomebrewRetired`,
  `HomebrewAdopted` et `HomebrewDropped`, par identifiants seulement, annoncés une fois à un `Contract\HomebrewObserver`.
- `Contract\HomebrewStore` et `Contract\SubscriptionStore`, gardés à une version, `Store\InMemoryHomebrewStore`,
  `Store\InMemorySubscriptionStore` et `Store\NoTransactions` pour les tests.
- Les exceptions `InvalidHomebrew`, `HomebrewRefused`, `HomebrewNotFound` et `HomebrewConflict`, sous
  `HomebrewException`.
- Un banc d'essai d'une recherche parmi 1 000 créations, de la mise à jour qu'une table voit et de la lecture d'un
  document de brouillon.
- La documentation dans `doc/`, un fichier par sujet, indexée par le README.
- `CONTRIBUTING.md`, `SECURITY.md` et `CODE_OF_CONDUCT.md`.
