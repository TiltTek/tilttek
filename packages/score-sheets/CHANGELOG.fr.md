<!-- phil-dev source-sha256=934e0792249f188cdfeba8084bb013e1c912ae876c35f40ecfe7b6a946fefdf7 -->
# Journal des modifications

[English](CHANGELOG.md)

Tous les changements notables de `tilttek/score-sheets` sont consignés dans ce fichier.

Les mises à jour suivent les principes de [Keep a CHANGELOG](https://keepachangelog.com/).

## Non publié

La prochaine version est la 0.1.2-alpha.

### Sécurité

- `SheetDefinition::fromArray()` et `fromJson()` lisaient chaque catégorie, départage, opérande et place d'une
  déclaration avant de les compter. Ils sont comptés d'abord, avec les mêmes refus.

## 0.1.1-alpha - 2026-12-15

### Ajouté

- `Operation\TrimmedMean`, déclarée `trimmed_mean` : la moyenne d'un jury une fois 0 note ou plus écartée à chaque
  extrémité, multipliée par une échelle de 1 à 10000 et arrondie à la demie en s'éloignant de zéro ; entre notes
  égales, seules autant qu'il en est demandé sont écartées. Son `Step` garde toutes les notes, la somme et le nombre des
  notes gardées, et nomme les notes écartées sous `dropped`.
- `Ranking` et `SheetDefinition::$ranking`, déclaré `ranking` : le rang après une égalité, `competition` — 1, 2, 2, 4,
  la valeur par défaut — ou `dense` — 1, 2, 2, 3 —, pour les participants comme pour les équipes.

### Modifié

- `Scoring\Step` prend les opérandes qu'elle a écartés, écrits sous `dropped` seulement quand il y en a.

## 0.1.0-alpha - 2026-11-26

### Ajouté

- `SheetDefinition`, `Category` et `Tiebreaker` : la feuille d'un jeu déclarée comme données — de 1 à 64 catégories,
  chacune entrée entre ses bornes ou calculée à partir des précédentes, comptée dans le total ou non, jusqu'à 8 critères
  de départage et la façon dont les équipes se combinent —, lue depuis du JSON d'au plus 64 Kio et réécrite.
- Les opérations `Sum`, `Product`, `Majority` — des points par place, les égalités partageant leur place — et `Bonus`,
  et `Operations`, qui les relit ; des résultats entiers qui refusent de déborder.
- `Entries` et `Team` : de 1 à 100 participants, jusqu'à 50 équipes, et des valeurs entrées, corrigées ou effacées.
- `Scoring\Scorer` : le tableau des pointages calculé à chaque entrée — les totaux des catégories qui comptent, les
  rangs par total puis par critères de départage, des rangs partagés, les pointages des équipes par somme ou par
  meilleur — avec une `Step` explicative par catégorie.
- `ScoreKeeper`, `MatchSheet` et `SheetStatus` : la feuille d'une partie préparée hors de la vue des joueurs, publiée,
  remplie contre sa version, close, et rouverte pour corriger un pointage entré trop tôt, chaque clôture formant une
  nouvelle révision.
- `MatchResult`, `Placement` et `Message\MatchResultRecorded` : le résultat neutre d'une partie close pour un journal de
  parties ou une cote, et son message avec la partie et la révision seulement.
- `BlankSheet` : la feuille vierge à imprimer, en données neutres.
- `Contract\MatchSheetStore` et `Store\InMemoryMatchSheetStore` : le port du stockage, écrit par-dessus la version
  précédente seulement, et le stockage en mémoire pour les tests.
- Des exceptions sous une seule interface `ScoreSheetsException` : `InvalidSheet`, `InvalidEntry`, `IllegalTransition`,
  `UnknownMatch` et `ConcurrentChange`.
- Des tests de propriétés sur des entrées aléatoires et une cible de fuzzing des déclarations.
- La documentation dans `doc/`, un fichier par sujet, indexée par le README.
- `CONTRIBUTING.md`, `SECURITY.md` et `CODE_OF_CONDUCT.md`.
