<!-- phil-dev source-sha256=0131b0fcfc5f4004b8d035c0eac555acfeef1544da71612ebc0c093414814596 -->
# Points d'extension

Le paquet contient des données, pas du code : ses fiches sont lues par `tilttek/rpg-systems`, dont les points
d'extension s'appliquent ; son `doc/extension-points.md` les énumère.

| Point | Ce qu'une application donne | Où |
|---|---|---|
| Une localisation | Les textes des fiches dans une langue de plus, avec la source de la traduction, posés par `SystemReader` sur le système `srd-5.1` | Le format de `tilttek/rpg-systems` |
| Ses propres systèmes | Ses propres systèmes à côté de celui-ci, dans un même `Systems` avec `Systems::with()` | `tilttek/rpg-systems` |
| Le dossier du paquet | Le paquet gardé hors de `vendor/`, donné par son nom à `InstalledDataPackages` | [Utilisation](usage.md#tester-le-code-qui-le-lit) |

Les fiches ne se modifient pas sur place : un document modifié après l'écriture du manifeste est refusé. La correction
d'une fiche est une nouvelle version de ce paquet.
