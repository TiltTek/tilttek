<!-- phil-dev source-sha256=03bbb96baca4ca8c75b4ee7c02fc295b33d0f2a7f30c86fa24c050883f0c15fb -->
# Installation

```sh
composer require tilttek/looking-for-group
```

Le paquet exige PHP 8.5 ou une version plus récente, avec `ext-mbstring` : un message de candidature est compté en
caractères, et une annonce Discord est raccourcie sans couper un caractère en deux. Il requiert `phil/listings`, dont
les critères sont ce que deviennent les détails d'une annonce, `phil/url` pour les liens d'une annonce Discord,
`tilttek/rpg-systems` pour les systèmes qu'une annonce nomme et `tilttek/table-safety` pour ses outils de sécurité.

## Annoncer et chercher

La bibliothèque porte les valeurs ; les annoncer et les chercher comme jumelage de `phil/matchmaking-bundle`, les
premiers pas d'une personne nouvelle et l'annuaire de campagnes sont dans `tilttek/looking-for-group-bundle`, qui garde
aussi les détails et les messages de candidature dans Doctrine DBAL :

```sh
composer require tilttek/looking-for-group-bundle
```

Une application sans Symfony implémente elle-même `Contract\TableDetailsStore` et `Contract\ApplicationMessages`, ou
se sert des magasins en mémoire dans ses tests.
