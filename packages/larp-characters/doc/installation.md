# Installation

```sh
composer require tilttek/larp-characters
```

The package needs PHP 8.5 or later with `ext-intl`, for the collation of names, and `ext-mbstring`. It holds no
bundle and no state: an application builds its templates, its characters and its services itself, or lets its
container build the services.

## Wiring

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

- `$storedTemplate` and `$storedCharacter` are the plain arrays `toArray()` wrote, kept in a JSON column or a file.
- `Words` holds the few words a printed sheet writes itself; the labels and titles are those of the template.
