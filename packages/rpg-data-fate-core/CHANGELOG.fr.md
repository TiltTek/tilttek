<!-- phil-dev source-sha256=c9e63afc615d48b95264babecbf1663d51970b2c1dd382cb0bf85256a9c37271 -->
# Journal des modifications

[English](CHANGELOG.md)

Tous les changements notables de `tilttek/rpg-data-fate-core` seront consignés dans ce fichier.

Les mises à jour devraient suivre les principes de [Keep a CHANGELOG](https://keepachangelog.com/).

## Non publié

La prochaine version est la 0.1.1-alpha.

### Sécurité

- Exige `tilttek/rpg-systems` 0.1.4-alpha, sa dernière version de sécurité ; les versions antérieures ne sont plus
  acceptées.

## 0.1.0-alpha - 2026-12-08

### Ajouté

- Le système `fate-core`, version `2013`, importé du système Fate Core et de Fate Accelerated Edition dans le format
  `tilttek-rpg-systems/1` de `tilttek/rpg-systems` : 18 compétences, les 6 approches de Fate Accelerated, les 11 échelons
  de l'échelle et 1 expression de dés, chaque fiche avec la source, la licence et la mention d'attribution du matériel.
- `rpg-data.json`, le manifeste dans le format `tilttek-rpg-data/1` : la source, sa licence et son attribution,
  l'empreinte SHA-256 de `system.json`, et l'adresse, la taille et l'empreinte du fichier de l'éditeur dont les fiches
  ont été importées, pour que `DataPackageReader` refuse un paquet modifié après son écriture.
- `ATTRIBUTION.txt` et `LICENSE` : la mention d'attribution qu'affiche une page qui montre les fiches, et la licence
  CC BY 3.0 du matériel, qui couvre aussi l'empaquetage et en nomme le titulaire.
- Le type Composer `tilttek-rpg-data`, par lequel `InstalledDataPackages` de `tilttek/rpg-systems` charge le paquet
  parmi ceux que Composer a installés ; le paquet s'installe seul, `tilttek/rpg-systems` à sa version de développement.
- Des tests qui chargent le paquet par `InstalledDataPackages` et vérifient ses fiches, son manifeste, le fichier de
  l'éditeur qu'il nomme, l'attribution de `ATTRIBUTION.txt`, de `LICENSE` et du README, le titulaire de l'empaquetage et
  son installation seul.
- La documentation dans `doc/` : l'utilisation et les points d'extension.
