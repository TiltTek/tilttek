<!-- phil-dev source-sha256=76fff4b530a95066099923386614c4a48fb7d57be264d5afe3cb217f3590cd26 -->
# Journal des modifications

[English](CHANGELOG.md)

Tous les changements notables de `tilttek/larp-timeline` seront consignés dans ce fichier.

Les mises à jour devraient suivre les principes de [Keep a CHANGELOG](https://keepachangelog.com/).

## Non publié

La prochaine version est la 0.1.1-alpha.

### Modifié

- Accepte `tilttek/fantasy-calendar` 0.2.

## 0.1.0-alpha - 2026-12-08

### Ajouté

- `WorldDate`, `Precision` et `Span` : une date du monde au jour, au mois, à l'année, à la décennie ou au siècle,
  approximative ou incertaine, en années à un million de l'an 0 au plus, mois de 1 à 100 et jours de 1 à 1 000 ; son
  texte canonique dans l'esprit d'EDTF (`1420-03-15`, `1420-03`, `1420`, `142X`, `14XX`, puis `~`, `?` ou `%`), une
  décennie ou un siècle nommés par leur année la plus proche de l'an 0 (`-142X` va de -1429 à -1420) ; les jours qu'elle
  couvre dans un calendrier de `tilttek/fantasy-calendar`, une décennie ou un siècle coupés aux bornes des années, les
  mois sans jours sautés, les refus du calendrier enveloppés.
- `Bound` et `BoundKind` : une date connue, inconnue (un texte vide) ou ouverte (`..`), tenues distinctes.
- `Entry` et `Link` : un événement, à une date, ou une période avec au moins une borne datée ; un identifiant de 1 à 64
  caractères, un titre de 1 à 200, au plus 50 liens chacun une fois ; `with…()` immuables ; `isSeenBy()`.
- `Audience`, `AudienceKind` et `Viewer` : tous, l'équipe, ou 1 à 50 clés ; l'équipe lit tout ; un joueur détient au
  plus 200 clés.
- `RevealTime` : une heure murale lue dans une région de la base des fuseaux horaires ou `UTC` (abréviations et
  décalages refusés, une heure murale sautée refusée, une heure vue deux fois prise la première), un instant gardé à la
  seconde, son texte UTC ; `local()`, `isDueAt()` dès sa seconde, `isBefore()`.
- `Timeline` et `Status` : au plus 10 000 entrées construites d'un coup et vérifiées contre le calendrier (une fin avant
  tous les jours du début refusée, une fin dans un début flou admise) ; `with()` en place, `without()`, `get()`,
  `has()`, `span()`, `entries()` dans l'ordre du monde, `entriesAsAdded()`, `statusOn()` parmi sept statuts,
  `between()`, `involving()` et `seenBy()` ; identifiants faits de chiffres gérés.
- `Layout` et `Placement` : les entrées d'une fenêtre dans la plus basse rangée libre, par deux tas, en O(n log n), avec
  `continuesBefore`, `continuesAfter`, `blurredStart` et `blurredEnd`.
- `TimelineReader` : `seenBy()`, `nextReveal()` et `revealedSince()` selon une horloge PSR-20.
- `TimelineCodec` : la forme stockée, version 1, le calendrier vérifié, chaque clé exacte, le lieu de chaque refus
  nommé, les doublons refusés, l'ordre d'ajout gardé.
- `Exception\LarpTimelineExceptionInterface`, `InvalidLarpTimeline` et `UnknownEntry`.
- Les cibles de fuzzing `world-date` et `timeline`, et le banc de 10 000 entrées : la forme stockée relue, l'ordre du
  monde, la vue d'un joueur, la frise d'un siècle et le statut d'une entrée.
- La documentation dans `doc/`, un fichier par sujet, indexée par le README.
- `CONTRIBUTING.md`, `SECURITY.md` et `CODE_OF_CONDUCT.md`.
