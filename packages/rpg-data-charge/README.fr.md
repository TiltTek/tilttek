<!-- phil-dev source-sha256=ff0d18e576536babb5f84e1dd1839cc07f1d9b4d57ff8256ac677ef971c9a132 -->
# tilttek/rpg-data-charge

Les règles de Charge, le système générique de René-Pier Deshaies-Gélinas (Fari RPGs) fondé sur Blades in the Dark,
qu'un outil lit comme des fiches — actions, réserves de dés, résultats, conséquences, élan et horloges —, importées
dans le format de `tilttek/rpg-systems`, chaque fiche avec la source, la licence et l'attribution du matériel. Les
fiches sont en anglais.

L'attribution reste en anglais, telle que l'éditeur la donne.

## Attribution

<!-- markdownlint-disable MD013 MD034 -->
<!-- cspell:disable -->

This work is based on Charge, product of Fari RPGs (https://farirpgs.com/), developed and authored by René-Pier Deshaies-Gélinas, and licensed for our use under the Creative Commons Attribution 4.0 License (https://creativecommons.org/licenses/by/4.0/). This work is also based on Blades in the Dark (found at http://www.bladesinthedark.com/), product of One Seven Design, developed and authored by John Harper, and licensed for our use under the Creative Commons Attribution 3.0 Unported license (http://creativecommons.org/licenses/by/3.0/).

<!-- cspell:enable -->
<!-- markdownlint-enable MD013 MD034 -->

Une page qui montre ces fiches affiche ces deux crédits ; `AttributionRenderer` de `tilttek/rpg-systems` les donne
pour les fiches qu'une page montre, et `ATTRIBUTION.txt` les garde en texte. Nommer Charge, Blades in the Dark et
leurs auteurs n'implique aucune approbation de ce paquet.

## Contenu

| Fichier | Ce qu'il contient |
|---|---|
| `system.json` | Le système `charge`, version `1.2`, dans le format `tilttek-rpg-systems/1` |
| `rpg-data.json` | Le manifeste : la source, sa licence et son attribution, et l'empreinte SHA-256 de `system.json` |
| `ATTRIBUTION.txt` | L'attribution et la licence |
| `LICENSE` | La licence du matériel |

| Fiches | Section du fichier |
|---|---|
| 12 termes `action.…`, 3 `detail.…` | Character Creation |
| 3 termes `risk.…`, 3 `effect.…`, 4 `outcome.…` | Action Rolls |
| 2 termes `boost.…`, 3 `teamwork.…` | Boosting Action Rolls, Team work |
| 5 termes `consequence.…`, et les nombres de difficulté `consequence-rating` | Consequences |
| 5 expressions de dés, `pool-0` à `pool-4` | Rolling Dice |
| Nombres de difficulté `outcome`, `determination` et `mission`, méthode `highest-die` : le plus petit résultat de chaque palier | Action Rolls, Fortune Rolls, Determination Roll, World Extra |
| Nombres de difficulté `momentum`, `clock` et `character` : ce qui se gagne et se dépense, les segments, les nombres de départ | Momentum, Flashbacks, Clocks, Health and Condition, Character Creation |

Les notes de conception, les conseils, les listes d'actions plus courtes qu'elles proposent, les cartes d'accroche,
laissées vides dans le fichier, et les logos « Powered by Charge » ne sont pas repris.

## Utilisation

```shell
composer require tilttek/rpg-data-charge
```

```php
use Tilttek\RpgSystems\Attribution\AttributionRenderer;
use Tilttek\RpgSystems\Package\InstalledDataPackages;

$system = new InstalledDataPackages()->load('tilttek/rpg-data-charge');

$system->term('action.sneak')->names->in('en');                // "Sneak"
$system->dice('pool-2')->notation;                             // "2d6kh1"
$system->difficulty('outcome')->band('partial')?->number;      // 4, the lowest result of a partial success
$system->difficulty('consequence-rating')->number('high');     // 3
$system->difficulty('clock')->number('sizes');                 // [4, 6, 8]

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

Les fiches ont été lues dans `charge-srd.md`, le texte du [Charge SRD](https://farirpgs.itch.io/charge-srd), dont la
taille et l'empreinte SHA-256 sont dans le manifeste. itch.io donne le fichier à une adresse qui expire : le manifeste
nomme la page qui l'offre. Le fichier ne donne aucune version : `1.2` est celle des notes de version de la page.

Le matériel a été adapté :

- les descriptions sont de courts résumés écrits pour ce paquet, pas le texte du fichier ;
- une réserve de dés est écrite comme le plus haut de ses dés, `2d6kh1`, et une réserve sans dé comme le plus bas de
  deux, `2d6kl1` ;
- les liens des crédits sont écrits comme de simples adresses.

La page annonce une traduction française, qui n'a pas été trouvée : son adresse a expiré.

Une erreur dans une fiche est un bogue de ce paquet : signalez-la.

## Contribuer

Les contributions sont les bienvenues sur le monodépôt Tilttek : lisez le [guide de contribution](CONTRIBUTING.fr.md) et
le [code de conduite](CODE_OF_CONDUCT.fr.md). Signalez une vulnérabilité en privé, comme l'explique la
[politique de sécurité](SECURITY.fr.md), jamais dans un ticket public.

## Licence

Le matériel est placé sous la licence [Creative Commons Attribution 4.0
International](https://creativecommons.org/licenses/by/4.0/) (CC BY 4.0), et ce qui vient de Blades in the Dark sous la
licence [Creative Commons Attribution 3.0 Unported](https://creativecommons.org/licenses/by/3.0/) (CC BY 3.0) ; voir
`LICENSE`.

Le paquet, ses tests compris, est distribué sous CC BY 4.0. © Philippe Gamache, doing business as Le Gnome
Archiviste, pour l'empaquetage ; a Tilttek project.
