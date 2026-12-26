<!-- phil-dev source-sha256=19a642fa0952b8e5d74701a41cd8de4610410f8f991c9553595d2ebfc0cc2960 -->
# tilttek/rpg-data-breathless

Les règles de la deuxième édition de Breathless, le jeu d'horreur et de survie de René-Pier Deshaies-Gélinas (Fari
RPGs), qu'un outil lit comme des fiches — compétences, positions, jets, résultats et tables aléatoires —, importées
dans le format de `tilttek/rpg-systems`, chaque fiche avec la source, la licence et l'attribution du matériel. Les
fiches sont en anglais.

L'attribution et les notices que l'ORC License demande restent en anglais, telles que la licence et l'éditeur les donnent.

## Attribution

<!-- markdownlint-disable MD013 MD034 -->
<!-- cspell:disable -->

This product is based on Breathless, published by Fari RPGs (https://farirpgs.com/), developed and authored by Rene-Pier Deshaies-Gelinas, and is licensed for use under the Open RPG Creative License. This product is licensed under the ORC License held in the Library of Congress at TX 9-307-067 and available online at various locations including www.azoralaw.com/orclicense and others. All warranties are disclaimed as set forth therein.

If you use our Licensed Material in your own published works, please credit us as follows: tilttek/rpg-data-breathless © 2026 Philippe Gamache, doing business as Le Gnome Archiviste; a Tilttek project.

<!-- cspell:enable -->
<!-- markdownlint-enable MD013 MD034 -->

L'attribution porte la notice ORC. Une page qui montre ces fiches l'affiche ; `AttributionRenderer` de
`tilttek/rpg-systems` la donne pour les fiches qu'une page montre, et `ATTRIBUTION.txt` la garde en texte. C'est le
[texte de crédit](https://farirpgs.com/breathless/creator-kit/license) de l'éditeur, copié tel quel : l'éditeur y écrit
le nom de René-Pier Deshaies-Gélinas sans ses accents.

## Reserved Material

Ce paquet ne contient aucun Reserved Material qui lui soit propre. L'éditeur désigne tout le contenu de Breathless
comme du Licensed Material. Breathless et Fari RPGs ne sont nommés que pour désigner la source du matériel, ce qui
n'implique aucun lien avec Fari RPGs, ni parrainage ni approbation de sa part.

## Expressly Designated Licensed Material

Aucun.

## Contenu

| Fichier | Ce qu'il contient |
|---|---|
| `system.json` | Le système `breathless`, version `2e`, dans le format `tilttek-rpg-systems/1` |
| `rpg-data.json` | Le manifeste : la source, sa licence et son attribution, et l'empreinte SHA-256 de `system.json` |
| `ATTRIBUTION.txt` | L'attribution et la licence |
| `LICENSE` | La licence du matériel et les notices que l'ORC License demande |

| Fiches | Section de la page |
|---|---|
| 6 termes `skill.…`, 5 `position.…` | Breathless, Position |
| 20 termes `weapon.…`, 12 `long-range-weapon.…`, 20 `occupation.…`, 20 `location.…` | Rolling Tables |
| 6 expressions de dés : `rating-d4` à `rating-d12`, et `grit` `1d12` | Checks, Grit |
| Nombres de difficulté `check`, `luck`, `loot` et `item`, méthode `highest-die` : le plus petit résultat de chaque palier | Checks, Loot Checks, Items |
| Nombres de difficulté `ratings`, méthode `die-ladder` : les crans de d4 à d12 et les valeurs de départ | Breathless, Checks |
| Nombres de difficulté `harm` : le seuil où un personnage est Vulnerable, le Harm d'une Consequence et ce qu'un Safe Rest efface | Consequences & Harm, Safe Rest |

Les tables des complications et des missions, dont les entrées sont des phrases, et les conseils de conception ne sont
pas repris.

## Utilisation

```shell
composer require tilttek/rpg-data-breathless
```

```php
use Tilttek\RpgSystems\Attribution\AttributionRenderer;
use Tilttek\RpgSystems\Package\InstalledDataPackages;

$system = new InstalledDataPackages()->load('tilttek/rpg-data-breathless');

$system->term('skill.bash')->names->in('en');              // "Bash"
$system->dice('grit')->notation;                           // "1d12"
$system->difficulty('loot')->band('item')?->number;        // 5, the lowest result that finds an Item
$system->difficulty('ratings')->number('ladder');          // [4, 6, 8, 10, 12]

echo new AttributionRenderer()->html($system);
```

Le type du paquet est `tilttek-rpg-data` : `InstalledDataPackages` le trouve parmi les paquets que Composer a installés
et le refuse quand un document ne correspond pas à l'empreinte du manifeste.

## Documentation

| Document | Ce qu'il couvre |
|---|---|
| [Utilisation](doc/fr/usage.md) | Charger le système, lire ses fiches, les montrer avec leur attribution, et tester le code qui les lit. |
| [Points d'extension](doc/fr/extension-points.md) | Ce qu'une application pose par-dessus les fiches. |

## Prérequis

`tilttek/rpg-systems` 0.2, qui lit le paquet, et Composer 2.2 ou une version plus récente.

## Source et modifications

Les fiches ont été lues le 26 décembre 2026 sur la page [Breathless SRD, second
edition](https://farirpgs.com/breathless/creator-kit/breathless-srd/). Une page web n'est pas un fichier dont
l'empreinte tient : le manifeste ne nomme aucun fichier amont.

Le matériel a été adapté :

- une valeur est nommée par son dé, `rating-d8`, et les crans forment une liste de nombres de faces ;
- les descriptions sont de courts résumés écrits pour ce paquet, pas le texte de la page.

La traduction française est celle de la version 1.0, et sa page ne nomme pas sa licence. Elle n'est pas dans ce paquet,
dont les fiches suivent la deuxième édition.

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
