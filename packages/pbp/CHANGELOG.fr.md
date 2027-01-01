<!-- phil-dev source-sha256=fc3760b782590b14ee61f57d88cfe578f65c30ccbcee7350707b7b7681208988 -->
# Journal des modifications

[English](CHANGELOG.md)

Tous les changements notables de `tilttek/pbp` seront consignés dans ce fichier.

Les mises à jour devraient suivre les principes de [Keep a CHANGELOG](https://keepachangelog.com/).

## Non publié

La prochaine version est la 0.4.0-alpha.

### Ajouté

- `PlayByPost::skipTurn()` prend le tour que le meneur a vu, son joueur et son début : quand un autre tour a commencé
  depuis, elle n'en passe aucun et lève `Exception\TurnChanged`, qui dit qui joue maintenant. Sans eux, elle passe le tour
  en cours, quel qu'il soit, comme avant.

## 0.3.0-alpha - 2026-12-29

Un magasin de l'application garde `Scene::$summary`.

### Ajouté

- `PlayByPost::summarize()`, `Scene::$summary` et `Scene::summarized()` : où en est l'histoire d'une scène, en 2 000
  octets au plus, écrit par le meneur et lu par toute la scène. Une scène archivée peut aussi avoir son résumé, et
  `openScene()` prend celui d'une nouvelle scène.

## 0.2.2-alpha - 2026-12-26

### Sécurité

- Exige `tilttek/dice` 0.4.0-alpha, sa dernière version de sécurité ; les versions antérieures ne sont plus acceptées.

## 0.2.1-alpha - 2026-12-22

### Corrigé

- Un tour dure le temps prévu autour d'un changement d'heure, quand l'horloge est dans un fuseau qui en a un : l'écart
  était d'une heure.

## 0.2.0-alpha - 2026-12-16

`PlayByPost::declareAbsence()` prend le moment de la déclaration,
`PlayByPost::MAX_ABSENCES` cède la place à `PlayByPost::MAX_ABSENCES_AHEAD`, et `Scene::reopened()` prend les
participants.

### Sécurité

- Un membre retiré d'une scène, ou de la partie, ne modifie plus ses messages dans cette scène : `PlayByPost::edit()`
  vérifie que l'auteur est le meneur ou un joueur assis dans la scène avant de lire le message (audit T-11).
- Un joueur retiré de la partie pendant qu'une scène était archivée ne revient plus avec elle : `PlayByPost::reopen()`
  ne garde que les participants toujours assis, le tour passant à celui qui tient la place d'un participant parti, et
  `post()`, `edit()`, `thread()` et `scenes()` refusent un membre qui n'est plus assis, comme un chuchotement ne le
  nomme plus comme destinataire (audit T-12).
- `PlayByPost::post()` et `PlayByPost::edit()` bornent le corps à 20 000 octets avant d'en lire les dés, et la lecture
  s'arrête au 21e jet au lieu de relever d'abord chaque balise du corps (audit T-55).
- `PlayByPost::scenes()` donne à un joueur chaque scène telle qu'il la lit, par `Scene::readAs()` : le nombre de
  messages de son fil, le dernier message qu'il lit ou la dernière réouverture, et aucune révision. Un chuchotement
  entre d'autres ne se voit plus dans ses compteurs (audit T-88).
- Les absences ne remplissent plus une partie : chaque membre en garde 20 pas encore finies, le meneur aussi, une
  absence déjà finie est refusée, et déclarer de nouveau une absence que le membre garde donne celle gardée, au lieu
  d'un quota commun de 1 000 qu'un seul joueur pouvait épuiser pour tous les autres (audit T-91).

### Ajouté

- `Absence::sameAs()` et `Scene::readAs()`.

### Modifié

- `PlayByPost::declareAbsence()` prend le moment de la déclaration, et `PlayByPost::MAX_ABSENCES_AHEAD` (20 par
  membre) remplace `PlayByPost::MAX_ABSENCES` (1 000 par partie).
- `Scene::reopened()` prend les participants de la scène reprise.

## 0.1.0-alpha - 2026-12-11

### Ajouté

- `Game` : une partie jouée par messages, son meneur, son rythme, combien de temps une scène tranquille reste ouverte,
  et si un message peut porter des liens.
- `Player` : un membre assis à la partie avec le personnage qu'il joue, lié à sa fiche.
- `Absence` : une absence déclarée d'avance.
- `Scene`, `SceneStatus` et `TurnMode` : un fil de scène, ses participants, son tour et sa révision.
- `Post`, `PostKind` et `Roll` : un message en personnage, un geste, un message hors personnage ou un chuchotement,
  avec les dés qu'il a lancés ; modifié ou caché sur place.
- `Turn` et `PaceStatus`.
- `PlayByPost` : créer des parties ; asseoir et retirer des joueurs ; déclarer des absences ; ouvrir des scènes, inviter
  et retirer ; écrire, modifier et cacher ; lire un fil comme un membre le lit ; lire et passer les tours ; archiver,
  rouvrir et archiver les scènes tranquilles ; lire où chaque joueur en est du rythme. Les dés écrits
  `[roll]...[/roll]` roulent par tilttek/dice à l'envoi d'un message.
- `Contract\PbpStoreInterface`, qui n'enregistre une scène que par-dessus la révision lue et un message avec sa scène
  tous deux ou aucun, et `Store\InMemoryPbpStore`.
- `Exception\PbpExceptionInterface`, `Exception\InvalidPbp`, `Exception\PbpConflict`, `Exception\NotAllowed`,
  `Exception\GameNotFound`, `Exception\SceneNotFound` et `Exception\PostNotFound`.
- Une cible de fuzz, `pbp`.
- Le squelette du paquet : `composer.json`, `phil-dev.php` et `composer-dependency-analyser.php`.
- La documentation dans `doc/`, un fichier par sujet, indexée par le README.
- `CONTRIBUTING.md`, `SECURITY.md` et `CODE_OF_CONDUCT.md`.
