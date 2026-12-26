<!-- phil-dev source-sha256=dfadd3b77bb988824ea3ad9a6f0981578ff904d56ec4c5ef99a9c82838b2fd77 -->
# tilttek/rpg-data-firelights

Les règles de Firelights, le jeu de voyage solo ou coopératif de René-Pier Deshaies-Gélinas (Fari RPGs), qu'un outil
lit comme des fiches — approches, actions, résultats, Curses et cartes —, importées dans le format de
`tilttek/rpg-systems`, chaque fiche avec la source, la licence et l'attribution du matériel. Les fiches sont en
anglais.

L'attribution reste en anglais, telle que l'éditeur la donne.

## Attribution

<!-- markdownlint-disable MD013 MD034 -->
<!-- cspell:disable -->

This work is based on Firelights, product of Fari RPGs (https://farirpgs.com/), developed and authored by René-Pier Deshaies-Gélinas, and licensed for our use under the Creative Commons Attribution 4.0 License (https://creativecommons.org/licenses/by/4.0/)

<!-- cspell:enable -->
<!-- markdownlint-enable MD013 MD034 -->

Une page qui montre ces fiches affiche cette attribution ; `AttributionRenderer` de `tilttek/rpg-systems` la donne
pour les fiches qu'une page montre, et `ATTRIBUTION.txt` la garde en texte.

## Contenu

| Fichier | Ce qu'il contient |
|---|---|
| `system.json` | Le système `firelights`, version `2026-12-26`, dans le format `tilttek-rpg-systems/1` |
| `rpg-data.json` | Le manifeste : la source, sa licence et son attribution, et l'empreinte SHA-256 de `system.json` |
| `ATTRIBUTION.txt` | L'attribution et la licence |
| `LICENSE` | La licence du matériel |

| Fiches | Section de la page |
|---|---|
| 3 termes `approach.…`, 3 `outcome.…` | Creating Your Firelight, Making An Action |
| 7 termes `action.…`, avec leur modificateur et leurs trois résultats | The Actions |
| 4 termes `curse.…`, et les nombres de difficulté `curse` : leur Strength | Fighting Curses |
| Expression de dés `action`, `2d6` | Making An Action |
| Nombres de difficulté `approaches`, `cards`, `journey` et `oracle` : les modificateurs, la valeur des cartes, la piste de Fatigue et les balises | The Basics, The Game, The Actions, Fatigue |

L'univers, les dessins et les conseils de conception ne sont pas repris.

## Utilisation

```shell
composer require tilttek/rpg-data-firelights
```

```php
use Tilttek\RpgSystems\Attribution\AttributionRenderer;
use Tilttek\RpgSystems\Package\InstalledDataPackages;

$system = new InstalledDataPackages()->load('tilttek/rpg-data-firelights');

$system->term('curse.talon')->names->in('en');          // "Talon"
$system->dice('action')->notation;                      // "2d6"
$system->difficulty('curse')->number('talon');          // 13
$system->difficulty('approaches')->number('starting');  // [2, 1, 0]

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

Les fiches ont été lues le 26 décembre 2026 sur la page [Firelights Creator
Kit](https://farirpgs.com/firelights/creator-kit). La page ne donne aucune version : celle du système est la date de
lecture. Une page web n'est pas un fichier dont l'empreinte tient : le manifeste ne nomme aucun fichier amont.

Le matériel a été adapté :

- les descriptions sont de courts résumés écrits pour ce paquet, pas le texte de la page.

Aucune traduction française n'a été trouvée.

Une erreur dans une fiche est un bogue de ce paquet : signalez-la.

## Contribuer

Les contributions sont les bienvenues sur le monodépôt Tilttek : lisez le [guide de contribution](CONTRIBUTING.fr.md) et
le [code de conduite](CODE_OF_CONDUCT.fr.md). Signalez une vulnérabilité en privé, comme l'explique la
[politique de sécurité](SECURITY.fr.md), jamais dans un ticket public.

## Licence

Le matériel est placé sous la licence [Creative Commons Attribution 4.0
International](https://creativecommons.org/licenses/by/4.0/) (CC BY 4.0) ; voir `LICENSE`.

Le paquet, ses tests compris, est distribué sous la même licence. © Philippe Gamache, doing business as Le Gnome
Archiviste, pour l'empaquetage ; a Tilttek project.
