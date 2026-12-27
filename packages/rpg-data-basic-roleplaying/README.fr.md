<!-- phil-dev source-sha256=de8be54861a1adc4aaa187b40b1886c18bc21029d8c91cd342288a8514c49dc1 -->
# tilttek/rpg-data-basic-roleplaying

Les règles de Basic Roleplaying: Universal Game Engine, le système à pourcentages de Chaosium Inc., qu'un outil lit
comme des fiches — caractéristiques, compétences, professions, pouvoirs, armes et armures —, importées dans le format
de `tilttek/rpg-systems`, chaque fiche avec la source, la licence et l'attribution du matériel. Les fiches sont en
anglais.

L'attribution reste en anglais, telle que l'éditeur la donne.

## Attribution

<!-- markdownlint-disable MD013 MD034 -->
<!-- cspell:disable -->

This product is based on the following Licensed Material: "Basic Roleplaying: Universal Game Engine," copyright © 2024 Chaosium Inc., by Jason Durall and Steve Perrin. Powered by BRP. This product is licensed under the ORC License held in the Library of Congress at TX 9-307-067 and available online at various locations including www.chaosium.com/orclicense, www.azoralaw.com/orclicense, www.gencon.com/orclicense and others. All warranties are disclaimed as set forth therein.

If you use our Licensed Material in your own published works, please credit us as follows: tilttek/rpg-data-basic-roleplaying © 2026 Philippe Gamache, doing business as Le Gnome Archiviste; a Tilttek project.

<!-- cspell:enable -->
<!-- markdownlint-enable MD013 MD034 -->

Une page qui montre ces fiches affiche cette attribution ; `AttributionRenderer` de `tilttek/rpg-systems` la donne
pour les fiches qu'une page montre, et `ATTRIBUTION.txt` la garde en texte.

L'année est celle du modèle d'attribution que l'éditeur donne sur sa [page de l'ORC
License](https://www.chaosium.com/orclicense/) ; le document lui-même porte 2023.

### Le logo « Powered by BRP »

![Powered by Basic Roleplaying, Chaosium](logo/powered-by-brp.png)

L'éditeur demande le crédit « Powered by BRP » sous la forme de ce logo, donné sur la même page. L'attribution le porte
en texte, et `logo/powered-by-brp.png` est l'image, inchangée, telle que [le site de
l'éditeur](https://cdn11.bigcommerce.com/s-9zhx02uo/product_images/uploaded_images/powered-by-brp.png) l'a donnée le
26 décembre 2026 : 160 × 160 pixels, 4 668 octets, SHA-256
`f72dbb47b2ff76480c4780245f207ed1227af243b5f41e95acc9bcd21b5529a8`.

**Le logo n'est ni sous la licence MIT ni sous l'ORC License : il reste la propriété de Chaosium Inc.**, qui réserve ses
œuvres graphiques et ses marques. Il n'est ici que pour donner le crédit que l'éditeur demande ; ne le modifiez pas, et
demandez à l'éditeur avant tout autre usage.

## Reserved Material

Ce paquet ne contient aucun Reserved Material qui lui soit propre. L'éditeur réserve ses œuvres graphiques, ses
illustrations et sa mise en page, et ses marques, dont Call of Cthulhu, Chaosium, Fantasy World, Futureworld,
Pendragon, RuneQuest et Superworld : aucune ne nomme une fiche. Chaosium Inc. et Basic Roleplaying ne sont nommés
que pour désigner la source du matériel, ce qui n'implique aucun lien avec Chaosium Inc., ni parrainage ni approbation
de sa part.

## Expressly Designated Licensed Material

Aucun.

## Contenu

| Fichier | Ce qu'il contient |
|---|---|
| `system.json` | Le système `basic-roleplaying`, version `2023`, dans le format `tilttek-rpg-systems/1` |
| `rpg-data.json` | Le manifeste : la source, sa licence et son attribution, et l'empreinte SHA-256 de `system.json` |
| `ATTRIBUTION.txt` | L'attribution et la licence |
| `logo/powered-by-brp.png` | Le logo du crédit, propriété de Chaosium Inc., hors de la licence du paquet |
| `LICENSE` | La licence du matériel et les notices que l'ORC License demande |

| Fiches | Chapitre du document |
|---|---|
| 7 attributs, et 6 termes `characteristic-roll.…` | 2. Characters |
| 44 termes `profession.…` | 2. Characters |
| 6 termes `skill-category.…`, 57 `skill.…`, et les nombres de difficulté `skill-base-chance` des 39 compétences dont la base est un seul nombre | 3. Skills |
| 30 termes `magic-spell.…`, 30 `mutation.…`, 21 `psychic-ability.…`, 45 `sorcery-spell.…`, 34 `superpower.…` | 4. Powers |
| 12 termes `weapon.…`, les armes de mêlée primitives, et 14 `armor.…`, les armures anciennes et médiévales | 8. Equipment |
| 3 expressions de dés : `skill` `1d100`, `characteristic` `3d6`, `size-and-intelligence` `2d6+6` | 2. Characters, 3. Skills |
| Nombres de difficulté `skill-rating`, `success` et `damage-modifier`, méthode `strength-plus-size` : le plus petit total de chaque modificateur | 1. Introduction, 2. Characters, 3. Skills |

Les autres armes, les véhicules, les créatures, les règles facultatives et les descriptions des pouvoirs ne sont pas
repris.

## Utilisation

```shell
composer require tilttek/rpg-data-basic-roleplaying
```

```php
use Tilttek\RpgSystems\Attribution\AttributionRenderer;
use Tilttek\RpgSystems\Package\InstalledDataPackages;

$system = new InstalledDataPackages()->load('tilttek/rpg-data-basic-roleplaying');

$system->term('skill.climb')->names->in('en');                      // "Climb"
$system->dice('size-and-intelligence')->notation;                   // "2d6+6"
$system->difficulty('skill-base-chance')->number('climb');          // 40
$system->difficulty('damage-modifier')->band('plus-1d4')?->number;  // 25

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

Les fiches ont été lues dans le [Basic Roleplaying ORC Content
Document](https://www.chaosium.com/content/orclicense/BasicRoleplaying-ORC-Content-Document.pdf), dont la taille et
l'empreinte SHA-256 sont dans le manifeste, jamais dans l'ancien BRP System Reference Document, qui a une autre
licence. Le document n'a pas de numéro de version : la version est l'année de sa notice de copyright.

Le matériel a été adapté :

- une compétence, un sort ou une armure est une fiche, et ses nombres sont une ligne de description ;
- les noms d'armes et d'armures sont remis dans l'ordre courant : Hand Axe, et non Axe, Hand ;
- les descriptions sont écrites pour ce paquet, pas le texte du document.

La traduction française trouvée est celle de l'ancien System Reference Document, sous une autre licence : elle n'est
pas utilisée.

Une erreur dans une fiche est un bogue de ce paquet : signalez-la.

## Contribuer

Les contributions sont les bienvenues sur le monodépôt Tilttek : lisez le [guide de contribution](CONTRIBUTING.fr.md) et
le [code de conduite](CODE_OF_CONDUCT.fr.md). Signalez une vulnérabilité en privé, comme l'explique la
[politique de sécurité](SECURITY.fr.md), jamais dans un ticket public.

## Licence

Le matériel est placé sous l'[ORC License](https://paizo.com/orclicense), enregistrée auprès du United States Copyright
Office sous le numéro TX 9-307-067 ; voir `LICENSE`. Son identifiant de licence Composer est `LicenseRef-ORC`, l'ORC
License n'ayant aucun identifiant SPDX.

Le paquet, ses tests compris, est distribué sous la même licence, sauf le logo « Powered by BRP », qui reste la
propriété de Chaosium Inc. © Philippe Gamache, doing business as Le Gnome
Archiviste, pour l'empaquetage ; a Tilttek project.
