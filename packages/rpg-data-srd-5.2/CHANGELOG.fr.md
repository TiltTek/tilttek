<!-- phil-dev source-sha256=3435d1ba3c304359e8eb3e0d523bbe2152d6ad76c92981721532cc4eec1573cc -->
# Journal des modifications

[English](CHANGELOG.md)

Tous les changements notables de `tilttek/rpg-data-srd-5.2` seront consignés dans ce fichier.

Les mises à jour devraient suivre les principes de [Keep a CHANGELOG](https://keepachangelog.com/).

## Non publié

La prochaine version est la 0.1.2-alpha.

### Corrigé

- Le guide de contribution français nomme la licence du matériel, CC BY 4.0, et non plus CC BY 3.0.

## Non publié

La prochaine version est la 0.1.1-alpha.

### Sécurité

- Exige `tilttek/rpg-systems` 0.2.0-alpha, sa dernière version de sécurité ; les versions antérieures ne sont plus
  acceptées.

## 0.1.0-alpha - 2026-12-08

### Ajouté

- Le système `srd-5.2`, version `5.2.1`, importé du System Reference Document 5.2.1 dans le format
  `tilttek-rpg-systems/1` de `tilttek/rpg-systems` : 6 attributs, 18 compétences, 15 états, 13 types de dégâts, 8 écoles
  de magie, 3 expressions de dés et les nombres de difficulté `check` et `encounter`, chaque fiche avec la source, la
  licence et la mention d'attribution du matériel.
- `rpg-data.json`, le manifeste dans le format `tilttek-rpg-data/1` : la source, sa licence et son attribution,
  l'empreinte SHA-256 de `system.json`, et l'adresse, la taille et l'empreinte du fichier de l'éditeur dont les fiches
  ont été importées, pour que `DataPackageReader` refuse un paquet modifié après son écriture.
- `ATTRIBUTION.txt` et `LICENSE` : la mention d'attribution qu'affiche une page qui montre les fiches, et la licence
  CC BY 4.0 du matériel, qui couvre aussi l'empaquetage et en nomme le titulaire.
- Le type Composer `tilttek-rpg-data`, par lequel `InstalledDataPackages` de `tilttek/rpg-systems` charge le paquet
  parmi ceux que Composer a installés ; le paquet s'installe seul, `tilttek/rpg-systems` à sa version de développement.
- Des tests qui chargent le paquet par `InstalledDataPackages` et vérifient ses fiches, son manifeste, le fichier de
  l'éditeur qu'il nomme, l'attribution de `ATTRIBUTION.txt`, de `LICENSE` et du README, le titulaire de l'empaquetage et
  son installation seul.
- La documentation dans `doc/` : l'utilisation et les points d'extension.
