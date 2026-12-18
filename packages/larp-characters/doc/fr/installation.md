<!-- phil-dev source-sha256=ac80a1c659726fbd978a1b4400a3bafb9ab74c5639b31905fb1663c1e144da35 -->
# Installation

```sh
composer require tilttek/larp-characters
```

Le paquet demande PHP 8.5 ou plus récent avec `ext-intl`, pour la collation des noms, et `ext-mbstring`. Il n'a ni
bundle ni état : une application construit elle-même ses gabarits, ses personnages et ses services, ou laisse son
conteneur construire les services.

## Câblage

```php
use Tilttek\LarpCharacters\CharacterCodec;
use Tilttek\LarpCharacters\HtmlSheets;
use Tilttek\LarpCharacters\TemplateCodec;
use Tilttek\LarpCharacters\Words;

$templates = new TemplateCodec();
$characters = new CharacterCodec();
$printer = new HtmlSheets(new Words('Oui', 'Non', 'Joueur', 'Autres'));

$template = $templates->fromArray($storedTemplate);
$character = $characters->fromArray($storedCharacter, $template);
```

- `$storedTemplate` et `$storedCharacter` sont les tableaux simples qu'a écrits `toArray()`, gardés dans une colonne
  JSON ou un fichier.
- `Words` tient les quelques mots qu'une fiche imprimée écrit elle-même ; les libellés et les titres sont ceux du
  gabarit.
