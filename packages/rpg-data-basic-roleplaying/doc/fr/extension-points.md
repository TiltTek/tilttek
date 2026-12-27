<!-- phil-dev source-sha256=e0134aacf21dda7dfb62f2608d27b9beff7e6743b01ff23d0ea68ae68e52b708 -->
# Points d'extension

Le paquet contient des données, pas du code : ses fiches sont lues par `tilttek/rpg-systems`, dont les points
d'extension s'appliquent ; son `doc/extension-points.md` les énumère.

| Point | Ce qu'une application donne | Où |
|---|---|---|
| Une localisation | Les textes des fiches dans une langue de plus, avec la source de la traduction, posés par `SystemReader` sur le système `basic-roleplaying` | Le format de `tilttek/rpg-systems` |
| Ses propres systèmes | Ses propres systèmes à côté de celui-ci, dans un même `Systems` avec `Systems::with()` | `tilttek/rpg-systems` |
| Le dossier du paquet | Le paquet gardé hors de `vendor/`, donné par son nom à `InstalledDataPackages` | [Utilisation](usage.md#tester-le-code-qui-le-lit) |

Les fiches ne se modifient pas sur place : un document modifié après l'écriture du manifeste est refusé. La correction
d'une fiche est une nouvelle version de ce paquet.

Ce qu'une application ajoute à ces fiches sous l'ORC License — ses propres règles et nombres — est de l'Adapted Licensed
Material : il est offert aux autres sous la même licence, avec la notice de ce paquet à côté de la sienne.
