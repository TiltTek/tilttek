<!-- phil-dev source-sha256=8d1f1b90173a3050eab07f15487e4132375ff19e021dd3c5c75559f1f48eb1c1 -->
# Journal des modifications

[English](CHANGELOG.md)

Tous les changements notables de `tilttek/token-maker` seront consignés dans ce fichier.

Les mises à jour devraient suivre les principes de [Keep a CHANGELOG](https://keepachangelog.com/).

## 0.1.0-alpha - 2026-12-11

### Ajouté

- `Dimensions` et `Crop` : la taille d'une image source, 8 192 pixels de côté et 16 777 216 pixels au plus ; le carré
  qu'un jeton garde, à partir du plus grand au centre, glissé et zoomé de 10 à 1 000 pour cent autour de son centre,
  arrêté aux bords, retourné pour regarder de l'autre côté.
- `Shape`, `Ring` et `Colour` : un jeton rond ou carré ; un anneau de 1 à 20 pour cent du côté, au moins un pixel,
  d'une couleur écrite `#rrggbb`.
- `Layout`, `Span` et `Paint` : ce qui est peint par-dessus l'image, rangée par rangée, chaque pixel décidé en nombres
  entiers par son centre ; 2 048 pixels de côté au plus.
- `Template` : un jeton réutilisable — son nom, sa forme, son anneau, les 1 à 4 cases qu'il couvre, jusqu'à 100
  images — et `pick()`, qui tire une de ses images avec le générateur donné.
- `TemplateCodec` : la forme stockée versionnée d'un modèle, chaque clé vérifiée, chaque refus à son endroit ; une
  cible de fuzz.
- `TokenMaker` : l'image mesurée avant d'être décodée, 20 Mio au plus, PNG, JPEG, GIF ou WebP ; le PNG du jeton de 16
  à 512 pixels par case, avec sa transparence ; un banc d'essai.
- `Exception\TokenMakerExceptionInterface`, `Exception\InvalidToken` et `Exception\UnreadableImage`.
- Le squelette du paquet : `composer.json`, `phil-dev.php` et `composer-dependency-analyser.php`.
- La documentation dans `doc/`, un fichier par sujet, indexée par le README.
- `CONTRIBUTING.md`, `SECURITY.md` et `CODE_OF_CONDUCT.md`.
