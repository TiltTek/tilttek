<!-- phil-dev source-sha256=bd714ec2579f5e7905133d631abc6de6d3aae345230ce6660db2a41391e954ec -->
# Journal des modifications

[English](CHANGELOG.md)

Tous les changements notables de `tilttek/flashcards` seront consignés dans ce fichier.

Les mises à jour devraient suivre les principes de [Keep a CHANGELOG](https://keepachangelog.com/).

## Non publié

La prochaine version est la 0.1.3-alpha.

### Modifié

- Accepte `tilttek/rules-lookup` 0.2, la version mineure qu'ouvre sa branche principale, en plus de la 0.1.

## Non publié

La prochaine version est la 0.1.2-alpha.

### Sécurité

- Exige `tilttek/rpg-systems` 0.2.0-alpha, sa dernière version de sécurité ; les versions antérieures ne sont plus
  acceptées.
- Exige `tilttek/reference-tables` 0.2.1-alpha, sa dernière version de sécurité ; les versions antérieures ne sont plus
  acceptées.
- Exige `tilttek/rules-lookup` 0.1.2-alpha, sa dernière version de sécurité ; les versions antérieures ne sont plus
  acceptées.

## 0.1.1-alpha - 2026-12-22

### Modifié

- Exige `tilttek/reference-tables` 0.2, la version mineure publiée le 2026-12-18, et aucune plus ancienne.

## 0.1.0-alpha - 2026-12-08

### Ajouté

- `Flashcard` et `CardKind` : une carte identifiée par son origine, de 1 à 255 octets, une lettre en premier ; son
  recto et son verso par locale grâce aux `Translations` de `tilttek/rpg-systems`, jamais vides ; la source et la
  licence de sa matière, une catégorie, un système et une page ; `custom()` pour une carte de l'application.
- `Flashcard::reversed()` et `Direction` : une carte demandée dans l'autre sens, identifiée par `~reverse`, chacune
  avec son propre horaire ; directe, inverse ou les deux à partir d'une source de cartes.
- `Flashcard::fingerprint()` : une empreinte des deux faces dans chaque locale, quel que soit leur ordre.
- `CardsFromRules` : une carte pour chaque règle de `tilttek/rules-lookup` qui a un texte, et pour les termes, les
  attributs et les jets nommés d'un système de `tilttek/rpg-systems`, facultativement d'une seule catégorie.
- `CardsFromTables` : une carte pour chaque ligne d'une table de référence de `tilttek/reference-tables`, la table et
  la ligne au recto — nommée par une colonne d'étiquette, par sa clé ou par sa plage —, la cellule d'une colonne au
  verso.
- `Deck` : jusqu'à 10 000 cartes apprises ensemble, chaque identifiant une seule fois, dans l'ordre, avec leurs
  catégories, leurs sources chacune une seule fois et leurs empreintes ; `with()` et `without()` donnent un autre
  paquet.
- `DeckChanges` : les cartes ajoutées, modifiées et retirées depuis que les empreintes ont été gardées.
- `Study`, `StudySession` et `StudyItem` : la session d'un paquet sur les horaires de `phil/spaced-repetition` — cartes
  en apprentissage, révisions échues les plus susceptibles d'être oubliées d'abord, cartes neuves dans l'ordre du
  paquet, chacune dans une limite —, avec le compte des cartes échues et des cartes jamais vues ; la réponse à une
  carte, l'attente de chaque réponse, une carte répondue hors session, les horaires des cartes modifiées remis à neuf ;
  aucun état gardé entre deux appels.
- `AnswerCheck` et `Verdict` : une réponse saisie comparée au verso sans égard à la casse, aux accents, à la
  ponctuation ni aux espaces ; une faute de quelques lettres proche, un mauvais nombre faux ; Good, Hard ou Again
  proposé ; 200 caractères comparés lettre par lettre au plus.
- Les exceptions `InvalidFlashcard`, `UnknownFlashcard` et `StudyRefused`, sous `FlashcardsExceptionInterface`.
- Une cible de fuzzing de la vérification des réponses, et un banc d'essai d'une session, des changements et d'une
  réponse saisie.
- La documentation dans `doc/`, un fichier par sujet, indexée par le README.
- `CONTRIBUTING.md`, `SECURITY.md` et `CODE_OF_CONDUCT.md`.
