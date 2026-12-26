# Installation

```bash
composer require tilttek/cosplay-contest-bundle
```

Enregistrez le bundle, nommez vos services et importez les routes, comme le montre le [README](../../README.fr.md).
L'application a besoin de DoctrineBundle, et de l'horloge, des formulaires, de la validation, du CSRF, de la traduction, de
la sécurité et de Twig dans Symfony. Faites ensuite les tables :

```bash
php bin/console doctrine:migrations:diff
php bin/console doctrine:migrations:migrate
```

## Les pages

Elles étendent `base.html.twig`, ou le `layout` configuré, et remplissent son bloc `body`. Elles sont faites de trois
recettes de `phil/ux-kit-bundle`, installées une fois dans l'application :

```bash
composer require symfony/ux-toolkit symfony/ux-twig-component
php bin/console ux:install button alert celebration --kit=github.com/parler-haut-interagir-librement/ux-kit-bundle
```

## Paquets facultatifs

- `phil/privacy-bundle` : l'exportation et l'effacement d'un membre ; le bundle s'y joint de lui-même.
- `symfony/mime` : nécessaire dès que `music_library` est réglé, pour contrôler le type des fichiers.
