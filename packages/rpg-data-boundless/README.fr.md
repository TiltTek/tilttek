<!-- phil-dev source-sha256=41a811809ee0dabed006a875f7682536fd106845f8e8f05148f1ac3eb41b911a -->
# tilttek/rpg-data-boundless

Les règles de Boundless, le jeu de fantastique et de péril de René-Pier Deshaies-Gélinas (Fari RPGs), qu'un outil lit
comme des fiches — attributs, positions, jets, ennemis et tables aléatoires —, importées dans le format de
`tilttek/rpg-systems`, chaque fiche avec la source, la licence et l'attribution du matériel. Les fiches sont en
anglais.

L'attribution et les notices que l'ORC License demande restent en anglais, telles que la licence et l'éditeur les donnent.

## Attribution

<!-- markdownlint-disable MD013 MD034 -->
<!-- cspell:disable -->

This product is based on Boundless, published by Fari RPGs (https://farirpgs.com/), developed and authored by René-Pier Deshaies-Gélinas, and is licensed for use under the Open RPG Creative License. This product is licensed under the ORC License held in the Library of Congress at TX 9-307-067 and available online at various locations including www.azoralaw.com/orclicense and others. All warranties are disclaimed as set forth therein.

If you use our Licensed Material in your own published works, please credit us as follows: tilttek/rpg-data-boundless © 2026 Philippe Gamache, doing business as Le Gnome Archiviste; a Tilttek project.

<!-- cspell:enable -->
<!-- markdownlint-enable MD013 MD034 -->

L'attribution porte la notice ORC. Une page qui montre ces fiches l'affiche ; `AttributionRenderer` de
`tilttek/rpg-systems` la donne pour les fiches qu'une page montre, et `ATTRIBUTION.txt` la garde en texte.

## Reserved Material

Ce paquet ne contient aucun Reserved Material qui lui soit propre. Boundless et Fari RPGs ne sont nommés que pour
désigner la source du matériel, ce qui n'implique aucun lien avec Fari RPGs, ni parrainage ni approbation de sa part.

## Expressly Designated Licensed Material

Aucun.

## Contenu

| Fichier | Ce qu'il contient |
|---|---|
| `system.json` | Le système `boundless`, version `1.4`, dans le format `tilttek-rpg-systems/1` |
| `rpg-data.json` | Le manifeste : la source, sa licence et son attribution, et l'empreinte SHA-256 de `system.json` |
| `ATTRIBUTION.txt` | L'attribution et la licence |
| `LICENSE` | La licence du matériel et les notices que l'ORC License demande |

| Fiches | Section de la page |
|---|---|
| 4 attributs, `strength`, `agility`, `presence`, `willpower`, de 0 à 6 | Attributes, Advancements, Critical Saves |
| 4 termes `condition.…`, 5 `position.…`, 3 `pool.…` | Slots, Position, Pools |
| 6 termes chacun `physique.…`, `age.…`, `look.…`, `speech.…`, `physical-spell.…`, `physical-effect.…`, `ethereal-spell.…`, `ethereal-effect.…` | Les tables à d6 de Details |
| 17 expressions de dés : les Pools `pool-p2` à `pool-p8`, les Fortune Rolls, les dégâts par ennemi et par Position, `short-rest`, `starting-coins` | Tools, Combat, Recovery, Slots |
| Nombres de difficulté `position`, méthode `hit-face` : la plus petite face qui est un Hit | Position |
| Nombres de difficulté `check` et `critical-save`, méthode `hits` : le plus petit nombre de Hits de chaque palier | Checks, Critical Saves |
| Nombres de difficulté `enemy`, méthode `hit-points` : le plus petit nombre de Hit Points de chaque sorte d'ennemi, et le plus grand sous `maximum` | Combat |
| Nombres de difficulté `character`, méthode `creation` : les valeurs, les Hit Points de base, les Slots, l'Advancement | Characters, Advancements |

Les Kits, le bestiaire et l'univers ne sont pas repris.

## Utilisation

```shell
composer require tilttek/rpg-data-boundless
```

```php
use Tilttek\RpgSystems\Attribution\AttributionRenderer;
use Tilttek\RpgSystems\Package\InstalledDataPackages;

$system = new InstalledDataPackages()->load('tilttek/rpg-data-boundless');

$system->attribute('willpower')->maximum;                   // 6
$system->dice('pool-p4')->notation;                         // "4d6>=5", the Hits of a Pool P4
$system->difficulty('position')->band('good')?->number;     // 4, the lowest face that is a Hit
$system->difficulty('enemy')->number('maximum', 'weak');    // 5 Hit Points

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

Les fiches ont été lues le 26 décembre 2026 sur la page [Boundless Core Rules, version
1.4](https://farirpgs.com/boundless/game/rules). Une page web n'est pas un fichier dont l'empreinte tient : le
manifeste ne nomme aucun fichier amont.

Le matériel a été adapté :

- un jet compte ses Hits : un Pool P4 est `4d6>=5`, et un Fortune Roll sans dé est `1d6=6` ;
- un ennemi `deadly` n'a pas de maximum, la page n'en donnant aucun ;
- les descriptions sont de courts résumés écrits pour ce paquet, pas le texte de la page.

Une traduction française de la version 1.0 existe, par Jo Sévigny, sous l'ORC License. Elle n'est pas dans ce paquet, dont
les fiches suivent la version 1.4.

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
