<!-- phil-dev source-sha256=93d34348f6e85dc81a8c2a527cc27e5e5f7c1622444d10136a2f68d5c5493ef8 -->
# tilttek/rpg-data-dungeon-world

Les règles de Dungeon World, le jeu de fantasy de Sage LaTorra et Adam Koebel, qu'un outil lit comme des fiches —
caractéristiques, classes, actions, sorts, équipement et monstres —, importées dans le format de
`tilttek/rpg-systems`, chaque fiche avec la source, la licence et l'attribution du matériel. Les fiches sont en
anglais.

L'attribution reste en anglais, telle que l'éditeur la donne.

## Attribution

<!-- markdownlint-disable MD013 MD034 -->
<!-- cspell:disable -->

This work is based on Dungeon World (https://github.com/Sagelt/Dungeon-World), by Sage LaTorra and Adam Koebel. This work is licensed under the Creative Commons Attribution 3.0 Unported License. To view a copy of this license, visit http://creativecommons.org/licenses/by/3.0/ or send a letter to Creative Commons, 444 Castro Street, Suite 900, Mountain View, California, 94041, USA. This work includes material taken from the System Reference Document 5.1 (“SRD 5.1”) by Wizards of the Coast LLC and available at https://dnd.wizards.com/resources/systems-reference-document. The SRD 5.1 is licensed under the Creative Commons Attribution 4.0 International License available at https://creativecommons.org/licenses/by/4.0/legalcode.

<!-- cspell:enable -->
<!-- markdownlint-enable MD013 MD034 -->

Une page qui montre ces fiches affiche cette attribution ; `AttributionRenderer` de `tilttek/rpg-systems` la donne
pour les fiches qu'une page montre, et `ATTRIBUTION.txt` la garde en texte.

## Contenu

| Fichier | Ce qu'il contient |
|---|---|
| `system.json` | Le système `dungeon-world`, version `2023`, dans le format `tilttek-rpg-systems/1` |
| `rpg-data.json` | Le manifeste : la source, sa licence et son attribution, et l'empreinte SHA-256 de `system.json` |
| `ATTRIBUTION.txt` | L'attribution et la licence |
| `LICENSE` | La licence du matériel |

| Fiches | Fichier du dépôt |
|---|---|
| 6 attributs, et les nombres de difficulté `modifier` et `character` | `Character_Creation.xml` |
| 8 termes `basic-move.…`, 13 `special-move.…` | `Moves.xml` |
| 8 termes `class.…`, 192 `class-move.…`, et une expression de dés `damage-…` par classe | Le fichier de chaque classe |
| 33 termes `cleric-spell.…`, 30 `wizard-spell.…` | `Cleric_Spells.xml`, `Wizard_Spells.xml` |
| 90 termes d'équipement et de services, avec leurs étiquettes : `weapon.…`, `armor.…`, `gear.…`, `poison.…`, `service.…`, `meal.…`, `transport.…`, `building.…`, `bribe.…`, `finery.…`, `hoard.…` | `Equipment.xml` |
| 39 termes `magic-item.…` | `Equipment.xml` |
| 154 termes `monster.…`, avec leurs étiquettes, leur attaque, leurs points de vie et leur armure | `monster_settings/` |
| Expression de dés `move`, `2d6`, et les nombres de difficulté `move` : le plus petit résultat de chaque palier | `Playing_the_Game.xml` |

Les textes des actions, des sorts et des monstres, les actions des races, les alignements et les liens ne sont pas
repris.

## Utilisation

```shell
composer require tilttek/rpg-data-dungeon-world
```

```php
use Tilttek\RpgSystems\Attribution\AttributionRenderer;
use Tilttek\RpgSystems\Package\InstalledDataPackages;

$system = new InstalledDataPackages()->load('tilttek/rpg-data-dungeon-world');

$system->term('monster.ankheg')->names->in('en');          // "Ankheg"
$system->dice('damage-fighter')->notation;                 // "1d10"
$system->difficulty('move')->band('partial')?->number;     // 7
$system->difficulty('modifier')->band('plus-2')?->number;  // 16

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

Les fiches sont extraites des fichiers XML du [dépôt des auteurs](https://github.com/Sagelt/Dungeon-World), au commit
`e67bd51c` du 28 février 2023. Le manifeste nomme chaque fichier, avec sa taille et son empreinte SHA-256. Le dépôt
n'a pas de numéro de version : la version est l'année de ce commit. Les règles sont celles de la première édition.

Le matériel a été adapté :

- les noms, les étiquettes et les nombres sont repris, et les nombres sont mis dans une ligne de description ;
- une action de classe est nommée par sa classe et les niveaux où elle se choisit.

Aucune traduction française libre, publiée par un ayant droit nommé, n'a été trouvée.

Une erreur dans une fiche est un bogue de ce paquet : signalez-la.

## Contribuer

Les contributions sont les bienvenues sur le monodépôt Tilttek : lisez le [guide de contribution](CONTRIBUTING.fr.md) et
le [code de conduite](CODE_OF_CONDUCT.fr.md). Signalez une vulnérabilité en privé, comme l'explique la
[politique de sécurité](SECURITY.fr.md), jamais dans un ticket public.

## Licence

Le matériel est placé sous la licence [Creative Commons Attribution 3.0
Unported](https://creativecommons.org/licenses/by/3.0/) (CC BY 3.0) ; voir `LICENSE`.

Le paquet, ses tests compris, est distribué sous la même licence. © Philippe Gamache, doing business as Le Gnome
Archiviste, pour l'empaquetage ; a Tilttek project.
