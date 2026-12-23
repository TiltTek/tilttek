<!-- phil-dev source-sha256=d9f9f86e2b81d151ab49389222c7439d3544d8b7c4b8d02b4554d1853d2f1021 -->
# Journal des modifications

[English](CHANGELOG.md)

Tous les changements notables de `tilttek/cosplay-contest` seront consignés dans ce fichier.

Les mises à jour devraient suivre les principes de [Keep a CHANGELOG](https://keepachangelog.com/).

## 0.1.1-alpha - 2026-12-22

### Modifié

- Exige `phil/proposal-review` 0.2, la version mineure publiée le 2026-12-18, et aucune plus ancienne.

## 0.1.0-alpha - 2026-12-11

### Ajouté

- `Contest` et `Division` : les divisions dans l'ordre où elles passent, chacune avec une capacité ou aucune et un
  temps de scène de 10 à 900 secondes ; la fenêtre d'inscription, gardée en UTC ; les inscriptions dont une personne
  peut faire partie ; le changement de scène entre deux inscriptions. `Division::byExperience()` donne débutant,
  intermédiaire et maître.
- `Entry` et `PhotoConsent` : 1 à 20 porteurs, le personnage, l'œuvre, les secondes sur scène, la musique déposée
  d'avance, et ce que l'inscription permet de ses photos ; les photos d'un mineur ne sont montrées ni publiées sans
  l'accord d'un tuteur.
- `Registrations` et `Status` : les inscriptions dans l'ordre d'arrivée, en liste d'attente une fois leur division
  pleine ; un retrait donne la place à la première inscription qui attend ; 5 000 inscriptions au plus.
- `RunningOrder` et `Slot` : l'ordre tiré d'une graine, chaque division d'un seul bloc, avec le changement de scène et
  une pause entre les divisions ; une inscription déplacée dans sa division, ou retirée.
- `Jury` : une campagne de phil/proposal-review par division, les porteurs comme auteurs ; la grille de confection,
  de fidélité et de présentation, pondérées 3, 2 et 1, et une politique qui n'est pas à l'aveugle et garde les juges
  indépendants.
- `PublicVote`, `Vote` et `PublicVoteResult` : un choix parmi 2 à 100 inscriptions, compté par phil/poll ; le premier
  vote d'un badge compte, et un porteur ne vote jamais pour sa propre inscription.
- `Awards`, `Award` et `AwardKind` : meilleur du concours, gagnant et second de chaque division, prix du public ; les
  inscriptions à égalité partagent leur prix.
- `ContestCodec` : les formes stockées versionnées des inscriptions et d'un ordre de passage, chaque refus à sa place ;
  une cible de fuzz.
- La documentation dans `doc/`, un fichier par sujet, indexée par le README, avec ses miroirs français.
- Le squelette du paquet : `composer.json`, `phil-dev.php` et `composer-dependency-analyser.php`.
- `CONTRIBUTING.md`, `SECURITY.md` et `CODE_OF_CONDUCT.md`.
