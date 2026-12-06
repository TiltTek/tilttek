<!-- phil-dev source-sha256=f861cf395c7cd0988bd1a57295c785b2937c38b8b36cee827c842f73d4c6f56e -->
# tilttek/rpg-data-fate-core

Le système Fate Core et Fate Accelerated Edition, importés dans le format de `tilttek/rpg-systems` : les fiches qu'un
outil lit — noms, descriptions et jets —, chacune avec la source, la licence et la mention d'attribution du matériel.

## Attribution

La mention que la licence demande, en anglais comme l'éditeur la donne :

<!-- markdownlint-disable MD013 MD034 -->
<!-- cspell:disable -->

This work is based on Fate Core System and Fate Accelerated Edition (found at http://www.faterpg.com/), products of Evil Hat Productions, LLC, developed, authored, and edited by Leonard Balsera, Brian Engard, Jeremy Keller, Ryan Macklin, Mike Olson, Clark Valentine, Amanda Valentine, Fred Hicks, and Rob Donoghue, and licensed for our use under the Creative Commons Attribution 3.0 Unported license (http://creativecommons.org/licenses/by/3.0/).

<!-- cspell:enable -->
<!-- markdownlint-enable MD013 MD034 -->

Une page qui montre ces fiches affiche cette mention ; `AttributionRenderer` de `tilttek/rpg-systems` la donne pour les
fiches qu'une page montre, et `ATTRIBUTION.txt` la garde en texte.

## Contenu

| Fichier | Ce qu'il contient |
|---|---|
| `system.json` | Le système `fate-core`, version `2013`, dans le format `tilttek-rpg-systems/1` |
| `rpg-data.json` | Le manifeste : la source, sa licence et son attribution, l'empreinte SHA-256 de `system.json` et le fichier de l'éditeur dont il a été importé |
| `ATTRIBUTION.txt` | La mention d'attribution et sa licence |
| `LICENSE` | La licence du matériel |

| Fiches | Tirées de |
|---|---|
| 18 termes `skill.…` | Les compétences de Fate Core : les paragraphes sous le titre de chaque compétence, avant ses actions |
| 6 termes `approach.…` | Les approches de Fate Accelerated, tirées de « How to Do Stuff » |
| 11 termes `ladder.…`, de `legendary` à `terrible`, chacun décrit par sa valeur | L'échelle de Fate Core |
| 1 expression de dés : `fate-roll`, `4dF` | Le profil d'import |

## Utilisation

```shell
composer require tilttek/rpg-data-fate-core
```

Le type du paquet est `tilttek-rpg-data` : `InstalledDataPackages` de `tilttek/rpg-systems` le trouve parmi les paquets
que Composer a installés et le lit avec le lecteur strict, qui vérifie chaque document contre l'empreinte du manifeste
et refuse un paquet modifié après son écriture.

```php
use Tilttek\RpgSystems\Attribution\AttributionRenderer;
use Tilttek\RpgSystems\Package\InstalledDataPackages;

$system = new InstalledDataPackages()->load('tilttek/rpg-data-fate-core');   // the system "fate-core"

echo new AttributionRenderer()->html($system);
```

## Documentation

| Document | Ce qu'il couvre |
|---|---|
| [Utilisation](doc/fr/usage.md) | Charger le système, montrer ses fiches avec leur attribution, et tester le code qui le lit. |
| [Points d'extension](doc/fr/extension-points.md) | Ce qu'une application pose par-dessus les fiches. |

## Prérequis

`tilttek/rpg-systems` 0.1, qui lit le paquet, et Composer 2.2 ou une version plus récente.

## Source et modifications

Les fiches ont été importées du fichier de l'éditeur :

| Fichier | Adresse | Octets | SHA-256 |
|---|---|---|---|
| Fate SRDs under CC BY, archive of HTML files | <https://fate-srd.com/downloads/CC-BY-SRDs.zip> | 920452 | `24b5bbdfed0a87ea17837428df72bf4e9a1784c1a8f3e683030e7ddee9ea2134` |

Le matériel a été adapté :

- le texte a été extrait des fichiers HTML de l'archive de l'éditeur, `Fate-Core-SRD-CC.html` et
  `Fate-Accelerated-SRD-CC.html`, ses espaces resserrées ;
- la description d'une compétence garde les paragraphes avant ses actions (« Overcome: »), celle d'une approche le texte
  qui suit son nom.

Fate Core n'a pas de version numérotée : la version du paquet, `2013`, est l'année de l'édition.

Les tableaux ont été extraits par un script, et chaque fiche a été relue contre le fichier de l'éditeur. Une erreur dans
une fiche est un bogue de ce paquet : signalez-la.

## Contribuer

Les contributions sont les bienvenues sur le monodépôt Tilttek : lisez le [guide de contribution](CONTRIBUTING.fr.md) et
le [code de conduite](CODE_OF_CONDUCT.fr.md). Signalez une vulnérabilité en privé, comme l'explique la
[politique de sécurité](SECURITY.fr.md), jamais dans un ticket public.

## Licence

Le matériel est placé sous la licence
[Creative Commons Attribution 3.0 Unported](https://creativecommons.org/licenses/by/3.0/legalcode)
(`CC-BY-3.0`) ; voir `LICENSE`.

Le paquet, ses tests compris, est distribué sous la même licence. © Philippe Gamache, doing business as Le Gnome
Archiviste, pour l'empaquetage ; a Tilttek project.
