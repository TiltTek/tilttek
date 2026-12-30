<!-- phil-dev source-sha256=37830ed34a8c4c491d37921cec234a3c39027d57fc233988102c72e0c08ccdda -->
# Journal des modifications

[English](CHANGELOG.md)

Tous les changements notables de `tilttek/player-handbook` seront consignés dans ce fichier.

Les mises à jour devraient suivre les principes de [Keep a CHANGELOG](https://keepachangelog.com/).

## 0.2.0-alpha - 2026-12-29

### Ajouté

- `PlayerHandbook::sectionFor()` : une section telle que le joueur la lit, pour un lien qui y mène directement. Qui peut
  la lire est revérifié chaque fois, et le refus, `HandbookNotFound::forSection()`, est le même pour une section cachée
  et pour une section qui n'existe pas.

## 0.1.0-alpha - 2026-12-15

### Ajouté

- `SectionKind` : règles maison, univers, options de personnage et outils de sécurité.
- `Audience` : qui lit une section, le meneur seul sauf mention contraire, tous les joueurs ou ceux qu'elle nomme.
- `Attribution` : la source et la licence du texte d'une section.
- `Section` : une section, sa clé gardée d'une édition à l'autre, son titre, son texte, son public et son attribution ;
  aucun caractère de contrôle ni bidirectionnel.
- `Edition` : une édition publiée, ses sections dans l'ordre de lecture, qui l'a publiée et quand, et une note pour le
  meneur seul.
- `PlayerView` : une édition telle qu'un joueur la lit, et les attributions de ce qu'il lit.
- `Change`, `ChangeKind` et `Changes` : les sections ajoutées, révisées et retirées pour un joueur entre deux éditions,
  parmi celles qu'il peut lire.
- `PlayerHandbook` : publier une édition, refusée si elle ne change rien ou vient avant celle en vigueur ; la lire comme
  le meneur ou comme un joueur ; les changements depuis la dernière édition lue par un joueur ; marquer une édition
  lue ; oublier un joueur.
- `Contract\HandbookStoreInterface`, qui ne publie une édition que juste après la dernière qu'il garde, et
  `Store\InMemoryHandbookStore`.
- `Exception\PlayerHandbookExceptionInterface`, `Exception\InvalidHandbook`, `Exception\HandbookConflict` et
  `Exception\HandbookNotFound`.
- Une cible de fuzz, `handbook`.
- Le squelette du paquet : `composer.json`, `phil-dev.php` et `composer-dependency-analyser.php`.
- La documentation dans `doc/`, un fichier par sujet, indexée par le README.
- `CONTRIBUTING.md`, `SECURITY.md` et `CODE_OF_CONDUCT.md`.
