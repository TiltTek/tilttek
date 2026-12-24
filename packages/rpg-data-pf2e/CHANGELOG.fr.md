<!-- phil-dev source-sha256=e803acd58179e502bf39bef515242c6f48ac31d93282c9edb3f5bb35c7d4cf2f -->
# Journal des modifications

[English](CHANGELOG.md)

Tous les changements notables de `tilttek/rpg-data-pf2e` seront consignés dans ce fichier.

Les mises à jour devraient suivre les principes de [Keep a CHANGELOG](https://keepachangelog.com/).

## Non publié

La prochaine version est la 0.1.1-alpha.

### Sécurité

- Exige `tilttek/rpg-systems` 0.1.4-alpha, sa dernière version de sécurité ; les versions antérieures ne sont plus
  acceptées.

## 0.1.0-alpha - 2026-12-08

### Ajouté

- Le système `pf2e`, version `2023`, dans le format `tilttek-rpg-systems/1` de `tilttek/rpg-systems` : les 3 expressions
  de dés de Pathfinder Player Core, et les 4 variantes de règles et les 3 jeux de nombres de difficulté de Pathfinder GM
  Core — les DD simples, les DD par niveau avec leurs ajustements, et le budget de rencontre —, du matériel sous l'ORC
  License, chaque fiche avec la source, la licence et la notice ORC.
- `rpg-data.json`, le manifeste dans le format `tilttek-rpg-data/1` : la source, sa licence et sa notice ORC, et
  l'empreinte SHA-256 de `system.json`, pour que `DataPackageReader` refuse un paquet modifié après son écriture ; il ne
  nomme aucun fichier amont, l'éditeur ne distribuant aucun document de référence en fichier.
- `ATTRIBUTION.txt`, `LICENSE` et le README : la notice ORC, l'attribution des livres, la façon de créditer ce paquet,
  la notice de Reserved Material et celle d'Expressly Designated Licensed Material que l'ORC License demande.
- Le type Composer `tilttek-rpg-data`, par lequel `InstalledDataPackages` de `tilttek/rpg-systems` charge le paquet
  parmi ceux que Composer a installés, et l'identifiant de licence `LicenseRef-ORC` ; le paquet s'installe seul,
  `tilttek/rpg-systems` à sa version de développement.
- Des tests qui chargent le paquet par `InstalledDataPackages` et vérifient ses fiches contre le profil d'import, son
  manifeste, les notices de `ATTRIBUTION.txt`, de `LICENSE` et du README, le titulaire de l'empaquetage et son
  installation seul.
- La documentation dans `doc/` : l'utilisation et les points d'extension.
