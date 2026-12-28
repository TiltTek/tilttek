<!-- phil-dev source-sha256=8e8a575c53c59ba056fce5eb4b13019b56a1874e5973ab4dd3f8c6c2c5830197 -->
# Installation

```bash
composer require tilttek/random-character-bundle
```

Enregistrez les bundles que Symfony Flex n'a pas enregistrés :

```php
// config/bundles.php
Symfony\UX\TwigComponent\TwigComponentBundle::class => ['all' => true],
Phil\UxKitBundle\PhilUxKitBundle::class => ['all' => true],
Tilttek\GeneratorBundle\TilttekGeneratorBundle::class => ['all' => true],
Tilttek\RandomCharacterBundle\TilttekRandomCharacterBundle::class => ['all' => true],
```

Importez ensuite les routes et écrivez les premières règles, comme le montre le [README](../../README.fr.md).
L'application a besoin de la traduction et de Twig de Symfony, et de sa protection CSRF dès qu'elle crée des fiches.

## Les systèmes de jeu

Les règles remplissent les attributs d'un système de `tilttek/rpg-systems`. Donnez les systèmes de l'application sous
forme d'un service de la classe `Systems` :

```yaml
# config/services.yaml
services:
    Tilttek\RpgSystems\Format\SystemReader: ~
    Tilttek\RpgSystems\Systems:
        factory: ['@Tilttek\RpgSystems\Format\SystemReader', 'load']
        arguments: ['%kernel.project_dir%/config/systems/lanterns.yaml']
```

Tant qu'il n'y en a pas, l'application démarre, et chaque jeu de règles est refusé pour son système inconnu.

## Les générateurs

Les champs d'un personnage tirent des listes et des générateurs de `tilttek/generator-bundle`, dans `config/generators`
par défaut. Quand ils ne sont pas en anglais, réglez `tables_locale` sur la langue de `tilttek_generator.locale`.

## Les pages

Elles étendent `base.html.twig`, ou le `layout` que vous configurez, et remplissent ses blocs `title` et `body`. Elles
sont dessinées avec les recettes `button` et `alert` de `phil/ux-kit-bundle`, installées une fois dans l'application :

```bash
composer require --dev symfony/ux-toolkit
php bin/console ux:install button alert --kit=github.com/parler-haut-interagir-librement/ux-kit-bundle
```

Là où le Toolkit n'est pas activé, comme en production, répétez le sous-dossier des composants de `ux_toolkit` dans
`phil_ux_kit.components.subdirectory`. Le gabarit charge la feuille de style du kit : son [guide d'installation][kit] dit
comment.

## Paquets facultatifs

- `tilttek/character-sheet` : les fiches que crée [`CharacterTaker`](extension-points.md#créer-une-fiche).
- `tilttek/dice-bundle` : ses dés et ses limites lancent alors aussi les personnages.
- `symfony/rate-limiter` : la [limite des tirages](pages.md#la-limite).

[kit]: https://github.com/parler-haut-interagir-librement/ux-kit-bundle/blob/main/doc/fr/installation.md
