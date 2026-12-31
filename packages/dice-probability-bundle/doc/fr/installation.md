<!-- phil-dev source-sha256=b8bb07faf11b276b34a9ea9a3979354700a911de44fabe45e92717782ec3c362 -->
# Installation

## Prérequis

PHP 8.5 ou plus récent, Symfony 8.2.2, `tilttek/dice-probability` et `tilttek/dice-bundle`, dont le `DiceRoller` lit les
expressions avec les notations, les limites et les dés personnalisés de l'application. Twig, le traducteur et Symfony
UX sont facultatifs :

| Paquet | Pour |
|---|---|
| `symfony/twig-bundle`, `symfony/ux-twig-component` | Les fonctions Twig, le filtre, le tableau et le graphique |
| `symfony/ux-live-component` | Le composant qui calcule les probabilités pendant la saisie |
| `symfony/rate-limiter` | La limite de débit du composant, activée par défaut : nécessaire avec `symfony/ux-live-component` sauf si elle est désactivée |
| `symfony/translation` | Les mots du tableau, du graphique et du composant, en anglais et en français |
| `ext-gmp` | Les fractions dont les termes ont plus de 18 chiffres, écrites sous leur forme irréductible |

Symfony UX 3.8.1 ou plus récent (TwigComponent 3.8) et Twig 3.32.1 ou plus récent, pour leurs correctifs de sécurité :
les versions plus anciennes sont refusées.

## Installer

```sh
composer require tilttek/dice-probability-bundle
```

Enregistrez les deux bundles, `TilttekDiceBundle` en premier :

```php
// config/bundles.php
return [
    // …
    Tilttek\DiceBundle\TilttekDiceBundle::class => ['all' => true],
    Tilttek\DiceProbabilityBundle\TilttekDiceProbabilityBundle::class => ['all' => true],
];
```

Sans `TilttekDiceBundle`, le conteneur refuse de compiler et l'indique. Pour les gabarits, enregistrez
`TwigComponentBundle` ; pour le composant, aussi `LiveComponentBundle` et `StimulusBundle`, ainsi que les routes des
Live Components, comme l'explique leur documentation.

## Les recettes du kit UX

Le tableau, le graphique et le composant sont dessinés avec des recettes du kit PHIL UX, que le Symfony UX Toolkit
installe dans l'application, rien n'étant produit depuis `vendor/` :

```sh
composer require symfony/http-client
composer require --dev symfony/ux-toolkit
for recipe in alert card chart field input radio-group table; do
    php bin/console ux:install $recipe --kit=github.com/parler-haut-interagir-librement/ux-kit-bundle
done
```

Les recettes deviennent les composants propres de l'application, mis en forme par phil-ux, la feuille de style de
`phil/ux-css` ; une application peut les modifier. Le bundle les trouve sous le sous-répertoire des composants de la
configuration `ux_toolkit`, ou de `kit_subdirectory`, comme l'explique la [configuration](configuration.md).
