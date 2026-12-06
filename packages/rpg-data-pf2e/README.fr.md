<!-- phil-dev source-sha256=568f63d692de5dbf8e72e86b8c34e3b42bb9c9b47ecf808cbd707726438a9d48 -->
# tilttek/rpg-data-pf2e

Les règles de Pathfinder Second Edition qu'un outil lit comme des nombres — les jets, les variantes de règles et les
nombres de difficulté —, importées dans le format de `tilttek/rpg-systems` à partir de matériel sous l'ORC License,
chaque fiche avec la source, la licence et la notice ORC du matériel.

Les notices que l'ORC License demande restent en anglais, telles que la licence et l'éditeur les donnent.

## ORC Notice

<!-- markdownlint-disable MD013 MD034 -->
<!-- cspell:disable -->

This product is licensed under the ORC License located at the Library of Congress at TX 9-307-067 and available online at various locations including https://paizo.com/orclicense and others. All warranties are disclaimed as set forth therein.

<!-- cspell:enable -->
<!-- markdownlint-enable MD013 MD034 -->

## Attribution

<!-- markdownlint-disable MD013 MD034 -->
<!-- cspell:disable -->

This product is based on the following Licensed Material: Pathfinder Player Core © 2023 Paizo Inc., Designed by Logan Bonner, Jason Bulmahn, Stephen Radney-MacFarland, and Mark Seifter. Authors: Alexander Augunas, Kate Baker, Logan Bonner, Jason Bulmahn, Carlos Cabrera, Calder CaDavid, James Case, Eleanor Ferron, Steven Hammond, Joan Hong, Vanessa Hoskins, James Jacobs, Jenny Jarzabski, Erik Keith, Dustin Knight, Lyz Liddell, Luis Loza, Patchen Mortimer, Dennis Muldoon, Stephen Radney-MacFarland, Mikhail Rekun, David N. Ross, Michael Sayre, Mark Seifter, Kendra Leigh Speedling, Mark Thompson, Clark Valentine, Andrew White, Landon Winkler, and Linda Zayas-Palmer. Pathfinder GM Core © 2023 Paizo Inc., Designed by Logan Bonner and Mark Seifter. Authors: Amirali Attar Olyaee, Logan Bonner, Creighton Broadhurst, Jason Bulmahn, James Case, Jesse Decker, Eleanor Ferron, Fabby Garza Marroquín, Jaym Gates, Matthew Goetz, James Jacobs, Brian R. James, Jenny Jarzabski, Dustin Knight, Jason LeMaitre, Lyz Liddell, Luis Loza, Ron Lundeen, Stephen Radney-MacFarland, David N. Ross, Michael Sayre, Mark Seifter, Owen K.C. Stephens, Amber Stewart, Clark Valentine, Landon Winkler, and Linda Zayas-Palmer.

If you use our Licensed Material in your own published works, please credit us as follows: tilttek/rpg-data-pf2e © 2026 Philippe Gamache, doing business as Le Gnome Archiviste; a Tilttek project.

<!-- cspell:enable -->
<!-- markdownlint-enable MD013 MD034 -->

Une page qui montre ces fiches affiche la notice ; `AttributionRenderer` de `tilttek/rpg-systems` la donne pour les
fiches qu'une page montre, et `ATTRIBUTION.txt` la garde en texte.

## Reserved Material

Ce paquet ne contient aucun Reserved Material qui lui soit propre. Pathfinder et Paizo sont des marques de commerce de
Paizo Inc. qui ne sont pas placées sous l'ORC License ; elles ne sont nommées que pour désigner la source du matériel,
et leur usage n'implique aucun lien avec Paizo Inc., ni parrainage ni approbation de sa part.

## Expressly Designated Licensed Material

Aucun.

## Contenu

| Fichier | Ce qu'il contient |
|---|---|
| `system.json` | Le système `pf2e`, version `2023`, dans le format `tilttek-rpg-systems/1` |
| `rpg-data.json` | Le manifeste : la source, sa licence et sa notice ORC, et l'empreinte SHA-256 de `system.json` |
| `ATTRIBUTION.txt` | La notice ORC et l'attribution, et la licence |
| `LICENSE` | Les notices que l'ORC License demande, et où trouver son texte |

| Fiches | Tirées de |
|---|---|
| 3 expressions de dés : `check` `1d20`, `fortune` `2d20kh1`, `misfortune` `2d20kl1` | Pathfinder Player Core : le test, et les effets de fortune et d'infortune, qui lancent deux fois et gardent le meilleur ou le pire résultat |
| 4 variantes de règles : `automatic-bonus-progression`, `dual-class`, `free-archetype`, `proficiency-without-level` | Pathfinder GM Core : les variantes de règles de ces noms |
| Nombres de difficulté `simple`, méthode `check` : `untrained` 10, `trained` 15, `expert` 20, `master` 30, `legendary` 40 | Pathfinder GM Core : les DD simples |
| Nombres de difficulté `level`, méthode `level-dc` : le DD de chaque niveau, de 0 (14) à 25 (50), et les ajustements de `incredibly-easy` (−10) à `incredibly-hard` (+10) | Pathfinder GM Core : les DD par niveau et les ajustements de difficulté |
| Nombres de difficulté `encounter`, méthode `level` : les paliers de `trivial` à `extreme`, le budget d'XP d'un groupe de quatre (40 à 160), l'ajustement par personnage de plus ou de moins (10 à 40), et les XP d'une créature de quatre niveaux sous celui du groupe (10) à quatre au-dessus (160) | Pathfinder GM Core : le budget de rencontre et les XP des créatures |

Le paquet ne contient aucun attribut ni aucun terme : les noms et les descriptions des caractéristiques, des compétences,
des états et des traits sont lus d'une source par le profil d'import de `tilttek/rpg-systems`, ce qu'un paquet de ce nom
ne revendique pas. Aucun rôle de groupe n'est déclaré.

## Utilisation

```shell
composer require tilttek/rpg-data-pf2e
```

Le type du paquet est `tilttek-rpg-data` : `InstalledDataPackages` de `tilttek/rpg-systems` le trouve parmi les paquets
que Composer a installés et le lit avec le lecteur strict, qui vérifie chaque document contre l'empreinte du manifeste
et refuse un paquet modifié après son écriture.

```php
use Tilttek\RpgSystems\Attribution\AttributionRenderer;
use Tilttek\RpgSystems\Package\InstalledDataPackages;

$system = new InstalledDataPackages()->load('tilttek/rpg-data-pf2e');   // the system "pf2e"

$encounter = $system->difficulty('encounter');
$budget = $encounter->number('budgets', 'moderate');                   // 80, for a party of four

echo new AttributionRenderer()->html($system);
```

## Documentation

| Document | Ce qu'il couvre |
|---|---|
| [Utilisation](doc/fr/usage.md) | Charger le système, lire ses nombres, montrer ses fiches avec la notice ORC, et tester le code qui le lit. |
| [Points d'extension](doc/fr/extension-points.md) | Ce qu'une application pose par-dessus les fiches. |

## Prérequis

`tilttek/rpg-systems` 0.1, qui lit le paquet, et Composer 2.2 ou une version plus récente.

## Source et modifications

L'éditeur imprime les règles sous l'ORC License dans ses livres et ne distribue aucun document de référence en fichier :
le manifeste ne nomme aucun fichier amont. Les fiches sont celles qu'énonce le profil d'import
`ImportProfile::pathfinder2e()` de `tilttek/rpg-systems`, chacune relue contre le livre que nomme le tableau ci-dessus.
Seul le matériel que couvre l'ORC License est repris — jets, règles et nombres, et les noms des règles — ; aucun nom
propre, univers, personnage ni autre élément de Reserved Material ne l'est.

Le matériel a été adapté :

- les jets sont écrits dans la notation de dés de `tilttek/dice` : un effet de fortune est `2d20kh1`, un effet
  d'infortune `2d20kl1` ;
- les DD par niveau forment une liste indexée par niveau, à partir du niveau 0 ;
- le budget de rencontre est écrit en nombres par palier, le coût d'une créature indexé par son niveau moins celui du
  groupe.

Une erreur dans une fiche est un bogue de ce paquet : signalez-la.

## Contribuer

Les contributions sont les bienvenues sur le monodépôt Tilttek : lisez le [guide de contribution](CONTRIBUTING.fr.md) et
le [code de conduite](CODE_OF_CONDUCT.fr.md). Signalez une vulnérabilité en privé, comme l'explique la
[politique de sécurité](SECURITY.fr.md), jamais dans un ticket public.

## Licence

Le matériel est placé sous l'[ORC License](https://paizo.com/orclicense), enregistrée auprès du United States Copyright
Office sous le numéro TX 9-307-067 ; voir `LICENSE`. Son identifiant de licence Composer est `LicenseRef-ORC`, l'ORC
License n'ayant aucun identifiant SPDX.

Le paquet, ses tests compris, est distribué sous la même licence. © Philippe Gamache, doing business as Le Gnome
Archiviste, pour l'empaquetage ; a Tilttek project.
