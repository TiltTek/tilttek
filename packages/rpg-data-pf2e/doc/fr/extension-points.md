<!-- phil-dev source-sha256=a800ae79ed0316e4115f69c84e689e2843977208e12e8c1874d08045385daa44 -->
# Points d'extension

Le paquet contient des données, pas du code : ses fiches sont lues par `tilttek/rpg-systems`, dont les points
d'extension s'appliquent ; son `doc/extension-points.md` les énumère.

| Point | Ce qu'une application donne | Où |
|---|---|---|
| Une localisation | Les textes des fiches dans une langue de plus, avec la source de la traduction, posés par `SystemReader` sur le système `pf2e` ; une traduction est créditée dans la notice ORC à côté des livres | Le format de `tilttek/rpg-systems` |
| Les attributs et les termes | Les caractéristiques, les compétences, les états et les traits, importés par `ImportProfile::pathfinder2e()` d'un extrait d'une source sous l'ORC License, comme un système propre à l'application | `tilttek/rpg-systems` |
| Ses propres systèmes | Ses propres systèmes à côté de celui-ci, dans un même `Systems` avec `Systems::with()` | `tilttek/rpg-systems` |
| Le dossier du paquet | Le paquet gardé hors de `vendor/`, donné par son nom à `InstalledDataPackages` | [Utilisation](usage.md#tester-le-code-qui-le-lit) |

Les fiches ne se modifient pas sur place : un document modifié après l'écriture du manifeste est refusé. La correction
d'une fiche est une nouvelle version de ce paquet.

Ce qu'une application ajoute à ces fiches sous l'ORC License — ses propres règles et nombres — est de l'Adapted Licensed
Material : il est offert aux autres sous la même licence, avec la notice de ce paquet à côté de la sienne.
