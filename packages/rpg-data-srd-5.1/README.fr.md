<!-- phil-dev source-sha256=b8606d618c6136f87f8f0c65b687b2f4a2a46f21376cccb79ba007b72456770b -->
# tilttek/rpg-data-srd-5.1

Le System Reference Document 5.1, importé dans le format de `tilttek/rpg-systems` : les fiches qu'un outil lit — noms,
descriptions, jets et nombres de difficulté —, chacune avec la source, la licence et la mention d'attribution du
matériel.

## Attribution

La mention que la licence demande, en anglais comme l'éditeur la donne :

<!-- markdownlint-disable MD013 MD034 -->
<!-- cspell:disable -->

This work includes material taken from the System Reference Document 5.1 (“SRD 5.1”) by Wizards of the Coast LLC and available at https://dnd.wizards.com/resources/systems-reference-document. The SRD 5.1 is licensed under the Creative Commons Attribution 4.0 International License available at https://creativecommons.org/licenses/by/4.0/legalcode.

<!-- cspell:enable -->
<!-- markdownlint-enable MD013 MD034 -->

Une page qui montre ces fiches affiche cette mention ; `AttributionRenderer` de `tilttek/rpg-systems` la donne pour les
fiches qu'une page montre, et `ATTRIBUTION.txt` la garde en texte.

## Contenu

| Fichier | Ce qu'il contient |
|---|---|
| `system.json` | Le système `srd-5.1`, version `5.1`, dans le format `tilttek-rpg-systems/1` |
| `rpg-data.json` | Le manifeste : la source, sa licence et son attribution, l'empreinte SHA-256 de `system.json` et le fichier de l'éditeur dont il a été importé |
| `ATTRIBUTION.txt` | La mention d'attribution et sa licence |
| `LICENSE` | La licence du matériel |

| Fiches | Tirées de |
|---|---|
| 6 attributs, de `str` à `cha`, de 1 à 30 | Le paragraphe qui ouvre chaque caractéristique dans « Using Ability Scores » |
| 18 termes `skill.…` | L'entrée de la compétence parmi les tests de sa caractéristique |
| 15 termes `condition.…` | « Appendix PH-A: Conditions » |
| 13 termes `damage-type.…` | « Damage Types » dans « Combat » |
| 8 termes `magic-school.…` | « The Schools of Magic » dans « Spellcasting » |
| 3 expressions de dés : `d20-roll`, `advantage`, `disadvantage` | Le profil d'import |
| 2 variantes de règles : `encumbrance`, `skills-with-different-abilities` | Le profil d'import : les règles « Variant: Encumbrance » et « Variant: Skills with Different Abilities » |
| Nombres de difficulté `check`, méthode `check` : 6 paliers de `very-easy` (5) à `nearly-impossible` (30) | Le profil d'import : le tableau Typical Difficulty Classes |

## Utilisation

```shell
composer require tilttek/rpg-data-srd-5.1
```

Le type du paquet est `tilttek-rpg-data` : `InstalledDataPackages` de `tilttek/rpg-systems` le trouve parmi les paquets
que Composer a installés et le lit avec le lecteur strict, qui vérifie chaque document contre l'empreinte du manifeste
et refuse un paquet modifié après son écriture.

```php
use Tilttek\RpgSystems\Attribution\AttributionRenderer;
use Tilttek\RpgSystems\Package\InstalledDataPackages;

$system = new InstalledDataPackages()->load('tilttek/rpg-data-srd-5.1');   // the system "srd-5.1"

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
| SRD 5.1, English | <https://media.dndbeyond.com/compendium-images/srd/5.1/SRD_CC_v5.1.pdf> | 3158713 | `2504d2a0abb0a4d491a939be4f17910a2dde0312570ab8d208080225ccf0a1f0` |

Le matériel a été adapté :

- le texte a été extrait du PDF et ses lignes jointes en paragraphes ; les traits d'union que le PDF écrit en plusieurs
  caractères sont écrits en un seul, et les titres courants et les numéros de page sont laissés de côté ;
- le tableau des niveaux d'épuisement est écrit en un paragraphe par niveau : « Level 1: Disadvantage on ability
  checks » ;
- la description d'une compétence ou d'un type de dégâts commence après son titre en ligne (« Athletics. »).

Les tableaux ont été extraits par un script, et chaque fiche a été relue contre le fichier de l'éditeur ; les fiches que
le profil d'import énonce — les jets, les variantes de règles et les classes de difficulté — sont relues contre le même
fichier. La source ne déclare aucun rôle de groupe. Une erreur dans une fiche est un bogue de ce paquet : signalez-la.

## Contribuer

Les contributions sont les bienvenues sur le monodépôt Tilttek : lisez le [guide de contribution](CONTRIBUTING.fr.md) et
le [code de conduite](CODE_OF_CONDUCT.fr.md). Signalez une vulnérabilité en privé, comme l'explique la
[politique de sécurité](SECURITY.fr.md), jamais dans un ticket public.

## Licence

Le matériel est placé sous la licence [Creative Commons Attribution 4.0
International](https://creativecommons.org/licenses/by/4.0/legalcode) (`CC-BY-4.0`) ; voir `LICENSE`.

Le paquet, ses tests compris, est distribué sous la même licence. © Philippe Gamache, doing business as Le Gnome
Archiviste, pour l'empaquetage ; a Tilttek project.
