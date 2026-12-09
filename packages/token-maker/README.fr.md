<!-- phil-dev source-sha256=9b12e7f775dc65fe48b83346da669bb1b160d0f1105d1051575faedb8dcb5405 -->
# tilttek/token-maker

**Des jetons de table virtuelle faits à partir d'une image : recadrés, masqués en rond avec un anneau de couleur,
exportés à la taille d'une case de la carte, et réutilisables comme modèles.**

tilttek/token-maker est une bibliothèque PHP pour les tables qui jouent sur une carte virtuelle. Un joueur donne le
portrait d'un personnage ; l'application cadre la partie que le jeton montre, en la glissant et en zoomant, et la
bibliothèque fait le PNG du jeton : le carré gardé, mis à l'échelle des cases de la carte qu'il couvre, retourné pour
regarder du même côté que les autres jetons, découpé en rond ou laissé carré, et entouré de l'anneau de couleur qui
distingue une équipe de l'autre. Un modèle garde le tout pour le réutiliser, avec un ensemble d'images dont chaque
jeton posé tire une, pour que les dix gobelins d'une rencontre n'aient pas tous le même visage.

- **Un cadrage glissé et zoomé** : le plus grand carré au centre pour commencer, déplacé et zoomé en pixels entiers de
  la source, toujours dans l'image.
- **Une image retournée** : le cadrage dit quand l'image regarde de l'autre côté.
- **Un masque rond et un anneau de couleur** : décidés pixel par pixel en nombres entiers, les mêmes pixels pour le
  même côté.
- **Exporté à la taille d'une case** : 1 à 4 cases de côté, 16 à 512 pixels par case, un PNG avec sa transparence.
- **Des modèles réutilisables** : un nom, une forme, un anneau, les cases couvertes, jusqu'à 100 images tirées au
  hasard.
- **Des formes stockées vérifiées** : versionnées, chaque clé vérifiée, l'endroit de chaque refus nommé ; passées au fuzz.
- **Des entrées bornées** : 20 Mio, 8 192 pixels de côté et 16 777 216 pixels au plus, mesurés avant le décodage.
- **Sûr en worker** : des valeurs immuables, un fabricant et un codec sans état.

## État

| Partie | État |
|---|---|
| `Crop`, `Dimensions` : le cadrage | Implémenté et testé |
| `Layout`, `Span`, `Paint`, `Shape`, `Ring`, `Colour` : le masque et l'anneau | Implémenté et testé |
| `Template` : le jeton réutilisable et son ensemble d'images | Implémenté et testé |
| `TemplateCodec` : les formes stockées | Implémenté et testé, passé au fuzz |
| `TokenMaker` : le PNG, avec GD | Implémenté et testé |
| Le bundle : l'écran de cadrage, le magasin des modèles, la planche de jetons | Pas commencé |

## Documentation

| Document | Ce qu'il couvre |
|---|---|
| [Installation](doc/fr/installation.md) | Exigences et installation. |
| [Faire un jeton](doc/fr/tokens.md) | Le cadrage, le masque et l'anneau, le PNG. |
| [Modèles](doc/fr/templates.md) | Les jetons réutilisables, l'ensemble d'images, les formes stockées. |
| [Points d'extension](doc/fr/extension-points.md) | Ce qu'une application peut remplacer ou ajouter, et ce qui est stable. |
| [Exceptions](doc/fr/exceptions.md) | Les exceptions et leurs messages. |
| [Tests](doc/fr/testing.md) | Les tests, la cible de fuzz et le banc d'essai. |
| [Référence](doc/fr/reference.md) | Chaque type public, avec son rôle. |

## Démarrage rapide

```sh
composer require tilttek/token-maker
```

```php
use Random\Randomizer;
use Tilttek\TokenMaker\Colour;
use Tilttek\TokenMaker\Crop;
use Tilttek\TokenMaker\Ring;
use Tilttek\TokenMaker\Template;
use Tilttek\TokenMaker\TokenMaker;

$maker = new TokenMaker();
$image = file_get_contents('portrait.png');

$crop = Crop::centred($maker->dimensions($image))->zoom(150)->moveBy(0, -40);
$template = new Template('Party', ring: new Ring(Colour::fromHex('#2255cc'), 6));

file_put_contents('token.png', $maker->make($image, $crop, $template, pixelsPerSquare: 140));

$goblins = new Template('Goblin', squares: 1, images: ['goblin-1.png', 'goblin-2.png', 'goblin-3.png']);
$art = $goblins->pick(new Randomizer());
```

## Exigences

PHP 8.5 ou une version plus récente avec `ext-gd`, compilé avec PNG, et avec JPEG, GIF et WebP pour ces formats.

## Contribuer

Les contributions sont bienvenues sur le monodépôt PHIL : lisez le [guide de contribution](CONTRIBUTING.fr.md) et le
[code de conduite](CODE_OF_CONDUCT.fr.md). Signalez une vulnérabilité en privé, comme l'explique la
[politique de sécurité](SECURITY.fr.md), jamais dans un ticket public.

## Licence

MIT, © Philippe Gamache, faisant affaire sous le nom Le Gnome Archiviste ; un projet Tilttek. Voir [LICENSE](LICENSE).
