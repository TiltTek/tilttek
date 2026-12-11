<!-- phil-dev source-sha256=b3addcec6b5731b2f16507e35ae7109298491a1fc65707a87704458cad7f4cba -->
# Journal des modifications

[English](CHANGELOG.md)

Tous les changements notables de `tilttek/pbp` seront consignés dans ce fichier.

Les mises à jour devraient suivre les principes de [Keep a CHANGELOG](https://keepachangelog.com/).

## 0.1.0-alpha - 2026-12-15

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
