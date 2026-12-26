<!-- phil-dev source-sha256=b670b00b4cc1577fd62e43c5f2b82e7a1838bb629b93a727bfbe1d20e145551c -->
# Installation

```bash
composer require tilttek/cosplay-contest-bundle
```

Enregistrez le bundle, nommez vos services et importez les routes, comme le montre le [README](../../README.fr.md).
L'application a besoin de DoctrineBundle, et de l'horloge, des formulaires, de la validation, du CSRF, de la
traduction, de la sécurité et de Twig dans Symfony. Faites ensuite les tables :

```bash
php bin/console doctrine:migrations:diff
php bin/console doctrine:migrations:migrate
```

## Les pages

Elles étendent `base.html.twig`, ou le `layout` configuré, et remplissent ses blocs `title` et `body`. Elles sont faites
de trois recettes de `phil/ux-kit-bundle`, que le Symfony UX Toolkit copie dans l'application :

```bash
composer require --dev symfony/ux-toolkit

for recipe in alert button celebration; do
    php bin/console ux:install $recipe --kit=github.com/parler-haut-interagir-librement/ux-kit-bundle
done
```

Elles sont cherchées sous le sous-dossier des composants de la configuration `ux_toolkit` ; là où le Toolkit n'est pas
activé, comme en production, répétez-le dans `phil_ux_kit.components.subdirectory`.

## Paquets facultatifs

- `phil/privacy-bundle` : l'exportation et l'effacement d'un membre ; le bundle s'y joint de lui-même.
- `symfony/mime` : nécessaire dès que `music_library` est réglé, pour contrôler le type des fichiers.
