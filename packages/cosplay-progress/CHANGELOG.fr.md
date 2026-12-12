<!-- phil-dev source-sha256=e70fe9fa468bc83de1488385da3f01381e8bec801b4c390bb5fd8bcabf64917b -->
# Journal des modifications

[English](CHANGELOG.md)

Tous les changements notables de `tilttek/cosplay-progress` seront consignés dans ce fichier.

Les mises à jour devraient suivre les principes de [Keep a CHANGELOG](https://keepachangelog.com/).

## 0.1.0-alpha - 2026-12-11

### Ajouté

- `Project` : le journal d'un costume — son auteur, le personnage, l'œuvre, la référence suivie, qui le voit, son
  budget, sa convention, ses étapes, ses dépenses, les matériaux pris, son inscription au concours — ; privé à son
  départ ; fini une fois toutes ses étapes faites, après quoi seuls qui le voit, sa référence et son inscription au
  concours changent. `progress()`, `spent()`, `remaining()`, `isOverBudget()`, `daysLeft()`, `isLate()`,
  `isVisibleTo()`, `timeline()` et `buildPhotos()`.
- `Step` et `StepStatus` : prévue, en cours, faite, reprise ; les instants gardés en UTC ; des notes de 4 000
  caractères et 50 photos au plus. `Photo` : l'envoi, l'instant de la prise, une légende.
- `Visibility` : privé, amis, public ; `Progress` : les étapes faites, en cours et en tout, la part faite arrondie
  vers le bas.
- `Budget` et `Expense` : une devise ISO 4217, le montant prévu dans l'unité mineure ou aucun, les dépenses dans cette
  devise ; la devise reste une fois que le projet a des dépenses.
- `Stash`, `Material` et `MaterialUse` : les matériaux d'un auteur, 1 000 au plus, comptés en unités entières de
  l'unité qu'il choisit ; regarnis et entamés, jamais sous zéro ; `Project::useFrom()` note l'usage et le prend dans
  la réserve de l'auteur du projet.
- `Target` : la convention pour laquelle un costume doit être prêt, son échéance en UTC, les jours entiers qui
  restent.
- `ProgressCodec` : les formes stockées versionnées d'un projet et d'une réserve, chaque refus à sa place ; une cible
  de fuzz et un banc.
- La documentation dans `doc/`, un fichier par sujet, indexée par le README, avec ses miroirs français.
- Le squelette du paquet : `composer.json`, `phil-dev.php` et `composer-dependency-analyser.php`.
- `CONTRIBUTING.md`, `SECURITY.md` et `CODE_OF_CONDUCT.md`.
