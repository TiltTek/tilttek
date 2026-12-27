<!-- phil-dev source-sha256=5811e5f6675b9118cb58f7797047a0d6d49a2c35736b739731e33754d515cc16 -->
# Journal des modifications

[English](CHANGELOG.md)

Tous les changements notables de `tilttek/handouts` sont consignés dans ce fichier.

Les mises à jour suivent les principes de [Keep a CHANGELOG](https://keepachangelog.com/).

## Non publié

La prochaine version est la 0.3.0-alpha.

`Contract\HandoutStore` a une nouvelle méthode, qu'un dépôt de l'application doit implémenter, et `Change` un nouveau
cas, `Expired`, qu'un `match` sur ses cas doit traiter.

### Ajouté

- Révélations d'une durée limitée : `Handouts::reveal()` et `stage()` prennent `forSeconds`, de 1 à
  `Handouts::MAX_SECONDS`, 30 jours. Dès que la durée est écoulée, `canSee()`, `visibleTo()`, `unseen()`, `audience()`
  et `markSeen()` ne connaissent plus la révélation, sans aucun autre appel. Une révélation planifiée compte sa durée à
  partir de son déclenchement.
- `Disclosure::$until` et `isOver()`, `StagedReveal::$forSeconds`, et `Visible::$until`, le moment où un écran cache le
  document.
- `Handouts::clearExpired()` : retire les révélations dont la durée est écoulée, par lots, chacune annoncée comme
  `Change::Expired`.
- `Contract\HandoutStore::removeExpired()`, que `Store\InMemoryHandoutStore` implémente.

## 0.2.0-alpha - 2026-12-18

`Change` a un nouveau cas, `Withdrawn`, qu'un `match` sur ses cas doit
traiter.

### Ajouté

- `Change::Withdrawn` : une révélation planifiée retirée à son déclenchement, le document étant révélé à autant
  d'audiences que la limite le permet, distincte de `Change::Unstaged`, qu'annonce `unstage()`.

### Sécurité

- `cue()` et `releaseDue()` vérifient de nouveau la limite d'audiences avant de révéler : les révélations planifiées
  et les divulgations étaient bornées à part, aussi un document pouvait finir révélé à deux fois
  `Limits::$audiencePerHandout` audiences. Une révélation planifiée qui dépasserait la limite est retirée, annoncée
  comme `Change::Withdrawn`, et laisse sa place dans le lot à la suivante ; révéler de nouveau à une audience à qui le
  document est déjà révélé reste permis (audit T-53).

## 0.1.0-alpha - 2026-11-26

### Ajouté

- `Handout` : une aide de jeu d'une table sous la référence de l'application, avec un titre de 1 à 150 caractères et un
  texte de 1 à 20 000 caractères, des pièces jointes, ou les deux, et une révision que chaque modification augmente.
- `Attachment` : un fichier du stockage de l'application nommé par sa référence, avec son type de média et une
  description de 1 à 500 caractères ; au plus 50 fichiers distincts par aide de jeu.
- `MediaTypes` : les types de média qu'une pièce jointe peut avoir — par défaut les images PNG, JPEG, WebP, AVIF et GIF,
  le PDF, les sons MP3 et Ogg, les vidéos MP4 et WebM et le texte brut, SVG laissé de côté —, de 1 à 100 choisis par
  l'application.
- `Handouts` : créer, modifier et retirer une aide de jeu et lire les aides de jeu d'une table ; révéler à une
  `Audience` — tout le monde à la table ou de 1 à 500 joueurs — et cacher de nouveau ; `canSee()` et le public sous
  forme d'entrées `Disclosure` ; préparer une révélation sur un `Trigger`, à un moment ou sur un signal, sous forme
  d'entrées `StagedReveal`, les retirer, `releaseDue()` pour le planificateur de l'application et `cue()` pendant la
  partie ; effacer un joueur de chaque table. L'application décide qui peut agir et passe la référence de la personne
  qui agit, que portent les événements.
- `Sighting`, `Visible` et `Freshness` : ce que chaque joueur a ouvert, à quelle révision et quand ; les aides de jeu
  qu'un joueur voit, la plus anciennement révélée en premier, non vues, périmées ou vues ; les aides de jeu qu'il n'a
  pas ouvertes à leur révision actuelle.
- `Limits` : les aides de jeu par table, les pièces jointes par aide de jeu, les publics par aide de jeu et les
  révélations par libération ou par signal, par défaut 200, 10, 50 et 100.
- `Contract\HandoutStore`, avec `Store\InMemoryHandoutStore`.
- `Contract\HandoutObserver`, averti par `HandoutChanged` avec son `Change`, avec des identifiants seulement.
- Des exceptions sous une seule interface `HandoutException` : `HandoutRefused` avec son `Refusal`, `UnknownHandout` et
  `InvalidHandout`.
- La documentation dans `doc/`, un fichier par sujet, indexée par le README.
- `CONTRIBUTING.md`, `SECURITY.md` et `CODE_OF_CONDUCT.md`.
