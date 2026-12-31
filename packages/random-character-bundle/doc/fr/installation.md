<!-- phil-dev source-sha256=8d53cb60b128a02830afebdb28d4d32bf66c09d07bf0377834b43a850219022c -->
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

L'application a besoin de la traduction et de Twig de Symfony, et de sa protection CSRF dès qu'elle crée des fiches :

```bash
composer require symfony/translation symfony/twig-bundle
```

Configurez ensuite le bundle, importez les routes et écrivez les premières règles, comme le montre le
[README](../../README.fr.md#démarrage-rapide). Ses règles, le système et le générateur ci-dessous fonctionnent ensemble
tels quels.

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

```yaml
# config/systems/lanterns.yaml
format: tilttek-rpg-systems/1
system:
  key: lanterns
  names: { en: Lanterns in the Dark, fr: Lanternes dans le noir }
source: { title: Lanterns in the Dark, licence: owned }
attributes:
  - { key: grit, names: { en: Grit, fr: Cran }, minimum: 1, maximum: 6 }
  - { key: wits, names: { en: Wits, fr: Esprit }, minimum: 1, maximum: 6 }
  - { key: glow, names: { en: Glow, fr: Lueur }, minimum: 1, maximum: 6 }
```

Tant qu'il n'y en a pas, l'application démarre, et chaque jeu de règles est refusé pour son système inconnu.

## Les générateurs

Les champs d'un personnage tirent des listes et des générateurs de `tilttek/generator-bundle`, dans `config/generators`
par défaut. Quand ils ne sont pas en anglais, réglez `tables_locale` sur la langue de `tilttek_generator.locale`.

```yaml
# config/generators/lanterns.yaml
lists:
  lanterns.name:
    source: Lanterns in the Dark
    licence: owned
    entries: [Maren, Tobin, Isla, Corin]
generators:
  lanterns.name:
    locale: en
    templates: "{{ pick('lanterns.name') }}"
```

## Les pages

Elles étendent `base.html.twig`, ou le `layout` que vous configurez, et remplissent ses blocs `title` et `body`. Elles
sont dessinées avec les recettes `button` et `alert` de `phil/ux-kit-bundle`, installées une fois dans l'application :

```bash
composer require --dev symfony/ux-toolkit
composer require symfony/http-client
for recipe in button alert; do
    php bin/console ux:install $recipe --kit=github.com/parler-haut-interagir-librement/ux-kit-bundle
done
```

Là où le Toolkit n'est pas activé, comme en production, répétez le sous-dossier des composants de `ux_toolkit` dans
`phil_ux_kit.components.subdirectory`. Le gabarit charge la feuille de style du kit : son [guide d'installation][kit] dit
comment.

## La vérification

Avant le premier tirage, la [commande](commands.md) dit ce qui manque, un système ou un générateur par exemple :

```bash
php bin/console tilttek:random-character:check
```

Le bouton est ensuite à `/characters/random/`.

## Paquets facultatifs

- `tilttek/character-sheet` : les fiches que crée [`CharacterTaker`](extension-points.md#créer-une-fiche).
- `tilttek/dice-bundle` : ses dés et ses limites lancent alors aussi les personnages.
- `symfony/rate-limiter` : la [limite des tirages](pages.md#la-limite).

[kit]: https://github.com/parler-haut-interagir-librement/ux-kit-bundle/blob/main/doc/fr/installation.md
