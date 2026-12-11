<!-- phil-dev source-sha256=c982e4553834544a9f4eb47bab1c63337980aa7c35bec0b0958e13b2a92fc5ee -->
# tilttek/rpg-data-srd-5.2

Le System Reference Document 5.2.1, importé dans le format de `tilttek/rpg-systems` : les fiches qu'un outil lit —
noms, descriptions, jets et nombres de difficulté —, chacune avec la source, la licence et la mention d'attribution du
matériel.

## Attribution

La mention que la licence demande, en anglais comme l'éditeur la donne :

<!-- markdownlint-disable MD013 MD034 -->
<!-- cspell:disable -->

This work includes material from the System Reference Document 5.2.1 (“SRD 5.2.1”) by Wizards of the Coast LLC, available at https://www.dndbeyond.com/srd. The SRD 5.2.1 is licensed under the Creative Commons Attribution 4.0 International License, available at https://creativecommons.org/licenses/by/4.0/legalcode.

<!-- cspell:enable -->
<!-- markdownlint-enable MD013 MD034 -->

Une page qui montre ces fiches affiche cette mention ; `AttributionRenderer` de `tilttek/rpg-systems` la donne pour les
fiches qu'une page montre, et `ATTRIBUTION.txt` la garde en texte.

## Contenu

| Fichier | Ce qu'il contient |
|---|---|
| `system.json` | Le système `srd-5.2`, version `5.2.1`, dans le format `tilttek-rpg-systems/1` |
| `rpg-data.json` | Le manifeste : la source, sa licence et son attribution, l'empreinte SHA-256 de `system.json` et le fichier de l'éditeur dont il a été importé |
| `ATTRIBUTION.txt` | La mention d'attribution et sa licence |
| `LICENSE` | La licence du matériel |

| Fiches | Tirées de |
|---|---|
| 6 attributs, de `str` à `cha`, de 1 à 30 | Le tableau Ability Descriptions : ce que mesure chaque caractéristique |
| 18 termes `skill.…` | Le tableau Skills : les exemples d'usage de chaque compétence |
| 15 termes `condition.…` | Les entrées « [Condition] » du « Rules Glossary » |
| 13 termes `damage-type.…` | Le tableau Damage Types du glossaire : des exemples de chaque type |
| 8 termes `magic-school.…` | Le tableau Schools of Magic : les effets typiques de chaque école |
| 3 expressions de dés : `d20-test`, `advantage`, `disadvantage` | Le profil d'import |
| Nombres de difficulté `check`, méthode `check` : 6 paliers de `very-easy` (5) à `nearly-impossible` (30) | Le profil d'import : le tableau Typical Difficulty Classes |
| Nombres de difficulté `encounter`, méthode `budget` : les paliers `low`, `moderate`, `high` ; `budgets` par niveau de personnage, de 1 à 20, et `costs` par facteur de puissance, de 0 à 30 | Le profil d'import : le tableau XP Budget per Character de « Combat Encounters » et les XP de chaque facteur de puissance ; 10 XP pour le facteur 0 |

## Utilisation

```shell
composer require tilttek/rpg-data-srd-5.2
```

Le type du paquet est `tilttek-rpg-data` : `InstalledDataPackages` de `tilttek/rpg-systems` le trouve parmi les paquets
que Composer a installés et le lit avec le lecteur strict, qui vérifie chaque document contre l'empreinte du manifeste
et refuse un paquet modifié après son écriture.

```php
use Tilttek\RpgSystems\Attribution\AttributionRenderer;
use Tilttek\RpgSystems\Package\InstalledDataPackages;

$system = new InstalledDataPackages()->load('tilttek/rpg-data-srd-5.2');   // the system "srd-5.2"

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
| SRD 5.2.1, English | <https://media.dndbeyond.com/compendium-images/srd/5.2/SRD_CC_v5.2.1.pdf> | 6031375 | `8974902d109d6e63672d7c490bde9ccf052410503d9cfa768237154fbc5e3d87` |

Le matériel a été adapté :

- le texte a été extrait du PDF, colonne par colonne, et ses lignes jointes en paragraphes ; les titres courants et les
  numéros de page sont laissés de côté ;
- chaque effet d'un état (« Can’t See. ») commence un paragraphe à lui ;
- les tableaux sont lus ligne par ligne : la première colonne donne le nom de la fiche, la deuxième sa description.

Les tableaux ont été extraits par un script, et chaque fiche a été relue contre le fichier de l'éditeur ; les fiches que
le profil d'import énonce — les jets et les nombres de difficulté — sont relues contre le même fichier. La source ne
déclare aucun rôle de groupe. Une erreur dans une fiche est un bogue de ce paquet : signalez-la.

## Contribuer

Les contributions sont les bienvenues sur le monodépôt Tilttek : lisez le [guide de contribution](CONTRIBUTING.fr.md) et
le [code de conduite](CODE_OF_CONDUCT.fr.md). Signalez une vulnérabilité en privé, comme l'explique la
[politique de sécurité](SECURITY.fr.md), jamais dans un ticket public.

## Licence

Le matériel est placé sous la licence [Creative Commons Attribution 4.0
International](https://creativecommons.org/licenses/by/4.0/legalcode) (`CC-BY-4.0`) ; voir `LICENSE`.

Le paquet, ses tests compris, est distribué sous la même licence. © Philippe Gamache, doing business as Le Gnome
Archiviste, pour l'empaquetage ; a Tilttek project.
