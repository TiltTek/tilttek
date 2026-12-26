<!-- phil-dev source-sha256=1bd8a5a227c3d78f3d17212caf8516d58f8464c872bcd6b93bb9c551951bee44 -->
# Paquets de données de tilttek/rpg-systems

[English](README.md)

Les sources ouvertes importées dans le format de `tilttek/rpg-systems`, un paquet de données par source et par version,
chacun publié comme un paquet Composer à part, du type `tilttek-rpg-data`, que charge `InstalledDataPackages` de
`tilttek/rpg-systems`. Les paquets vivent sous `packages/`, comme les autres paquets du monodépôt ; ce répertoire
garde ce dont ils sont construits — les extraits des fichiers des éditeurs et les scripts — et n'est pas scindé. Les
tests de `tilttek/rpg-systems` relisent chaque paquet avec le lecteur strict, et les tests propres à chaque paquet,
sous son `tests/`, le chargent par `InstalledDataPackages` et vérifient ses fiches et son attribution ; la suite Unit
du monodépôt les exécute.

| Paquet | Source | Version | Licence | Fichier de l'éditeur |
|---|---|---|---|---|
| [`tilttek/rpg-data-srd-5.1`](../packages/rpg-data-srd-5.1/) | System Reference Document 5.1 | 5.1 | CC BY 4.0 | `SRD_CC_v5.1.pdf`, 3 158 713 octets |
| [`tilttek/rpg-data-srd-5.2`](../packages/rpg-data-srd-5.2/) | System Reference Document 5.2.1 | 5.2.1 | CC BY 4.0 | `SRD_CC_v5.2.1.pdf`, 6 031 375 octets |
| [`tilttek/rpg-data-fate-core`](../packages/rpg-data-fate-core/) | Fate Core System et Fate Accelerated Edition | 2013 | CC BY 3.0 | `CC-BY-SRDs.zip`, 920 452 octets |
| [`tilttek/rpg-data-pf2e`](../packages/rpg-data-pf2e/) | Pathfinder Player Core et Pathfinder GM Core | 2023 | ORC | Aucun : livres imprimés |
| [`tilttek/rpg-data-24xx`](../packages/rpg-data-24xx/) | 24XX | 1.41 | CC BY 4.0 | `24XX SRD.txt`, 10 817 octets |
| [`tilttek/rpg-data-boundless`](../packages/rpg-data-boundless/) | Boundless | 1.4 | ORC | Aucun : une page web |
| [`tilttek/rpg-data-breathless`](../packages/rpg-data-breathless/) | Breathless | 2e | ORC | Aucun : une page web |
| [`tilttek/rpg-data-charge`](../packages/rpg-data-charge/) | Charge | 1.2 | CC BY 4.0 | `charge-srd.md`, 40 254 octets |
| [`tilttek/rpg-data-basic-roleplaying`](../packages/rpg-data-basic-roleplaying/) | Basic Roleplaying | 2023 | ORC | Le ORC Content Document, un PDF |
| [`tilttek/rpg-data-dungeon-world`](../packages/rpg-data-dungeon-world/) | Dungeon World | 2023 | CC BY 3.0 | Les fichiers XML du dépôt des auteurs |
| [`tilttek/rpg-data-firelights`](../packages/rpg-data-firelights/) | Firelights | 2026-12-26 | CC BY 4.0 | Aucun : une page web |

L'adresse, la taille et l'empreinte SHA-256 de chaque fichier de l'éditeur sont dans le manifeste du paquet,
`rpg-data.json`.

En plus des tables de son extrait, un paquet garde les fiches que son profil d'import déclare une fois pour toutes,
telles que la source les donne : les jets nommés, les variantes de règles et les nombres de difficulté. Le SRD 5.1
offre deux variantes de règles et ses degrés de difficulté typiques ; le SRD 5.2.1 ses degrés de difficulté typiques
et le budget de PX d'une rencontre de combat. Aucune source ne déclare de rôles de groupe.

## Pathfinder Second Edition

`ImportProfile::pathfinder2e()` lit du matériel sous la licence ORC (<https://paizo.com/orclicense>), et déclare
lui-même ses jets, ses variantes de règles et ses nombres de difficulté. L'éditeur imprime les règles sous ORC dans ses
livres et ne distribue aucun document de référence en fichier : `tilttek/rpg-data-pf2e` ne garde donc que ces fiches,
lues dans Pathfinder Player Core et Pathfinder GM Core, et son manifeste ne nomme aucun fichier de l'éditeur. Son
extrait, `extracts/pf2e.json`, ne contient aucune table : seulement la mention ORC et les crédits des deux livres, qui
deviennent l'attribution de chaque fiche. Le README et le `LICENSE` du paquet ajoutent les autres mentions que demande
la licence ORC : comment créditer le paquet, son matériel réservé — aucun qui lui soit propre — et son matériel
expressément désigné sous licence — aucun. Seul le matériel que couvre la licence ORC est repris : aucun nom propre,
univers ou autre matériel réservé. Le matériel sous OGL 1.0a est refusé, quelle que soit la source.

## 24XX, Boundless, Breathless et Charge

Les profils de ces petits systèmes sont dans `tools/profiles.php`. Boundless et Breathless ont été lus sur une page web,
qui n'est pas un fichier dont l'empreinte tient : leurs manifestes ne nomment donc aucun fichier de l'éditeur. 24XX et
Charge ont été lus dans le fichier texte que leurs auteurs offrent sur itch.io, dont l'adresse expire : leurs manifestes
nomment la page, la taille et l'empreinte. Leurs extraits, dans `extracts/`, sont écrits à la main d'après la page ou le
fichier : les noms et les nombres des règles, et de courtes descriptions écrites pour le paquet. Ni leur univers, ni
leurs personnages, ni leurs longs textes ne sont repris. `php data/tools/build.php boundless` construit un paquet, et
`php data/tools/build.php charge <charge-srd.md>` un paquet dont le fichier est nommé.

24XX, Boundless et Breathless ont une traduction française d'une version plus ancienne : 1.3 pour 24XX, 1.0 pour les
deux autres. Celle de Charge n'a pas été trouvée. Les paquets sont en anglais tant qu'une traduction de la même version
n'a pas été lue.

## Basic Roleplaying, Dungeon World et Firelights

Leurs profils sont aussi dans `tools/profiles.php`. Les paquets sont en anglais : aucune traduction française libre de la
même version n'a été trouvée.

- **Basic Roleplaying** est lu dans le ORC Content Document, jamais dans l'ancien BRP System Reference Document, dont la
  licence est autre. Son extrait, les noms et les nombres de ses tables, s'écrit sous macOS par
  `swift data/tools/pdf-text.swift <document.pdf> > <document.txt>`, puis
  `php data/tools/extract-basic-roleplaying.php <document.txt> data/extracts/basic-roleplaying.json`.
- **Dungeon World** est extrait par `php data/tools/extract-dungeon-world.php <directory> data/extracts/dungeon-world.json`,
  où `<directory>` est la racine du dépôt des auteurs au commit que nomme le manifeste. `php data/tools/build.php
  dungeon-world <directory>` écrit le paquet et l'empreinte de chaque fichier.
- **Firelights** est lu sur une page web, comme Boundless et Breathless.

## Reconstruire un paquet

Les fichiers des éditeurs ne sont pas gardés ici : ils sont téléchargés chez leur éditeur dans un répertoire à part,
hors de celui-ci, et lus comme des données non fiables.

```shell
# 1. Download the upstream file named in the package's manifest and check its digest.
mkdir -p var/srd-upstream
curl -sSfL -o var/srd-upstream/SRD_CC_v5.2.1.pdf https://media.dndbeyond.com/compendium-images/srd/5.2/SRD_CC_v5.2.1.pdf
shasum -a 256 var/srd-upstream/SRD_CC_v5.2.1.pdf

# 2. Extract the tables the import profile reads, and the attribution statement, into data/extracts/.
php data/tools/extract.php srd-5.2 var/srd-upstream/SRD_CC_v5.2.1.pdf data/extracts/srd-5.2.json

# 3. Import the extract and write the package, which is read back with the strict reader.
php data/tools/build.php srd-5.2 var/srd-upstream/SRD_CC_v5.2.1.pdf
```

Après le seul changement d'un profil d'import, `php data/tools/build.php srd-5.2` reconstruit le paquet depuis le même
extrait et garde les fichiers de l'éditeur que nomme son manifeste. `php data/tools/build.php pf2e` construit le paquet
de Pathfinder, qui ne prend aucun fichier de l'éditeur.

`extract.php` a besoin de `pdftotext` (Poppler) pour les PDF et de l'extension `zip` pour l'archive de Fate. Il cherche
chaque fiche par un nom qu'il attend et s'arrête quand un nom manque, se trouve deux fois ou ne donne aucun texte, pour
qu'un fichier de l'éditeur changé échoue au lieu de donner un extrait partiel. Il s'arrête aussi quand `pdftotext` donne
plus de 64 Mo, 2 000 pages ou 1 000 000 lignes, ou quand un fichier HTML de l'archive de Fate a plus de 500 000 balises.
Les extraits de `extracts/` sont gardés pour qu'un changement du script se voie comme un changement des fiches ; chacun
est relu contre le fichier de l'éditeur avant la publication de son paquet.

`build.php` écrit `system.json`, `rpg-data.json` et `ATTRIBUTION.txt` dans `packages/rpg-data-<source>/` ; le
`composer.json`, le `README.md`, le `LICENSE`, le `CHANGELOG.md`, le `CONTRIBUTING.md`, le `SECURITY.md`, le
`CODE_OF_CONDUCT.md`, `doc/` et `tests/` d'un paquet sont écrits à la main, chaque document avec son miroir français
estampillé (`README.fr.md`, `doc/fr/`…), tout comme son `phil-dev.php` et son `composer-dependency-analyser.php`,
qui permettent à `phil-dev check-packages` de l'installer seul. Avec eux, chaque paquet est scindé dans son propre
dépôt comme les autres paquets du monodépôt : un dépôt, une entrée Packagist et la version de sa source chacun, sous
la licence du matériel.
