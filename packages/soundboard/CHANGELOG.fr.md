<!-- phil-dev source-sha256=2dad65baa5211b338c37e2ec07936bc41647d96e904af9d53780f57babd829bf -->
# Journal des modifications

[English](CHANGELOG.md)

Tous les changements notables de `tilttek/soundboard` seront consignés dans ce fichier.

Les mises à jour devraient suivre les principes de [Keep a CHANGELOG](https://keepachangelog.com/).

## Non publié

La prochaine version est la 0.2.0-alpha.

### Ajouté

- `LoopSpan`, donné à une `Ambience` : la partie de sa boucle qui se répète, avec un fondu enchaîné sur le raccord si
  on le veut, pour qu'un lecteur planifie lui-même chaque tour et ne laisse aucun trou.
- `Crossfade`, donné à une `Playlist` : le temps pendant lequel une piste et la suivante s'entendent ensemble, et le
  gain de chacune.
- `Loudness`, mesurée par l'application, sur une `Track` et comme `level` d'une `Playlist` : `Playlist::volumeOf()`
  ramène au niveau les pistes plus fortes que lui.
- La bibliothèque donne les valeurs ; le lecteur de `tilttek/soundboard-bundle` ne les lit pas encore.

## 0.1.0-alpha - 2026-12-18

### Ajouté

- `Effect`, `EffectLimits`, `Board` et `PlayPolicy` : des sons courts de 5,2 secondes et 512 Kio par défaut, avec un
  volume, un émoji et un nom que les joueurs peuvent ne pas voir ; jusqu'à 100 par planche, joués par le meneur et
  tous les joueurs ou ceux nommés, le joueur vérifié avant la clé.
- `Ambience`, `Layer`, `AmbienceScheduler` et `Cue` : une boucle et jusqu'à 20 couches, chacune rejouée après un
  intervalle de 1 à 3 600 secondes tiré par le générateur aléatoire donné ; les repères d'un tronçon d'au plus un
  jour.
- `Playlist`, `Track` et `PlaybackMode` : jusqu'à 200 pistes jouées dans l'ordre, mélangées, toutes à la fois ou à
  la demande, avec des fondus d'au plus 30 secondes.
- `Mixer`, `Channel` et `Volume` : le volume général et les volumes par canal d'un auditeur, en pour cent entiers,
  jamais au-dessus de l'enregistrement.
- `Exception\SoundboardExceptionInterface`, `Exception\InvalidSound` et `Exception\PlayRefused`.
- Le squelette du paquet : `composer.json`, `phil-dev.php` et `composer-dependency-analyser.php`.
- La documentation dans `doc/`, un fichier par sujet, indexée par le README.
- `CONTRIBUTING.md`, `SECURITY.md` et `CODE_OF_CONDUCT.md`.
