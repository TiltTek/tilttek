<!-- phil-dev source-sha256=b609b01342cd2def4eebe2f028194bfce4cc215b0546402219e57b57dfed390d -->
# tilttek/rpg-data-24xx

Les règles de 24XX, le système de science-fiction de Jason Tocci, qu'un outil lit comme des fiches — compétences,
spécialités, équipement, jets et résultats —, importées dans le format de `tilttek/rpg-systems`, chaque fiche avec la
source, la licence et l'attribution du matériel. Les fiches sont en anglais.

L'attribution reste en anglais, telle que l'auteur la donne.

## Attribution

<!-- markdownlint-disable MD013 MD034 -->
<!-- cspell:disable -->

24XX rules are CC BY Jason Tocci.

<!-- cspell:enable -->
<!-- markdownlint-enable MD013 MD034 -->

Une page qui montre ces fiches l'affiche ; `AttributionRenderer` de `tilttek/rpg-systems` la donne pour les fiches
qu'une page montre, et `ATTRIBUTION.txt` la garde en texte.

L'auteur demande d'employer 24XX, et non 2400, dans le nom d'un jeu, et de n'employer ni son nom ni le texte dans un
produit qui promeut l'intolérance. Nommer 24XX et son auteur n'implique aucune approbation de ce paquet.

## Contenu

| Fichier | Ce qu'il contient |
|---|---|
| `system.json` | Le système `24xx`, version `1.41`, dans le format `tilttek-rpg-systems/1` |
| `rpg-data.json` | Le manifeste : la source, sa licence et son attribution, et l'empreinte SHA-256 de `system.json` |
| `ATTRIBUTION.txt` | L'attribution et la licence |
| `LICENSE` | La licence du matériel |

| Fiches | Section du fichier |
|---|---|
| 17 termes `skill.…`, 6 `specialty.…`, 3 `origin.…` | Characters |
| 3 termes `armor.…`, 7 `cybernetic.…`, 6 `tool.…`, 6 `weapon.…`, 7 `ship-function.…` | Gear |
| 20 termes chacun `surname.…`, `nickname.…`, `demeanor.…`, `ship-name.…` | Details : ses quatre tables de 20 entrées |
| 12 expressions de dés : `skill` `1d6`, `skill-hindered` `1d4`, `skill-d8` à `skill-d12`, chacune aussi en `-helped`, `job-pay` et `job-search` | Rules, et Details pour les contrats |
| Nombres de difficulté `outcome` et `job-search`, méthode `highest-die` : le plus petit résultat de chaque palier | Rules et Details |
| Nombres de difficulté `credits`, méthode `cost` : les crédits de départ et les prix | Rules et Gear |

La table des contacts, dont les entrées sont des personnages de l'univers, et les notes de conception ne sont pas
reprises.

## Utilisation

```shell
composer require tilttek/rpg-data-24xx
```

```php
use Tilttek\RpgSystems\Attribution\AttributionRenderer;
use Tilttek\RpgSystems\Package\InstalledDataPackages;

$system = new InstalledDataPackages()->load('tilttek/rpg-data-24xx');

$system->term('skill.hacking')->names->in('en');           // "Hacking"
$system->dice('skill-d8-helped')->notation;                // "{1d8, 1d6}kh1"
$system->difficulty('outcome')->band('setback')?->number;   // 3, the lowest result of a setback
$system->difficulty('credits')->number('hardsuit');         // 3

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

Les fiches ont été lues dans `24XX SRD.txt`, version 1.41, le texte que l'auteur offre sur [sa
page](https://jasontocci.itch.io/24xx), dont la taille et l'empreinte SHA-256 sont dans le manifeste. itch.io donne le
fichier à une adresse qui expire : le manifeste nomme la page qui l'offre.

Le matériel a été adapté :

- un jet aidé par les circonstances est écrit comme le plus haut de deux dés, `{1d8, 1d6}kh1` ;
- les descriptions sont de courts résumés écrits pour ce paquet, pas le texte du fichier.

Une traduction française de la version 1.3 existe, par Blondin, sous CC BY 4.0. Elle n'est pas dans ce paquet, dont les
fiches suivent la version 1.41.

Une erreur dans une fiche est un bogue de ce paquet : signalez-la.

## Contribuer

Les contributions sont les bienvenues sur le monodépôt Tilttek : lisez le [guide de contribution](CONTRIBUTING.fr.md) et
le [code de conduite](CODE_OF_CONDUCT.fr.md). Signalez une vulnérabilité en privé, comme l'explique la
[politique de sécurité](SECURITY.fr.md), jamais dans un ticket public.

## Licence

Le matériel est placé sous la licence [Creative Commons Attribution 4.0
International](https://creativecommons.org/licenses/by/4.0/legalcode) (`CC-BY-4.0`) ; voir `LICENSE`.

Le paquet, ses tests compris, est distribué sous la même licence. © Philippe Gamache, doing business as Le Gnome
Archiviste, pour l'empaquetage ; a Tilttek project.
