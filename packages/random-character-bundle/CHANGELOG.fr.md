<!-- phil-dev source-sha256=1b2af734c7108eef04098ee63e2d7fd1627c448dfb316b75bbadb3312c3b29bf -->
# Journal des modifications

[English](CHANGELOG.md)

Tous les changements notables de `tilttek/random-character-bundle` sont consignés dans ce fichier.

Les mises à jour suivent les principes de [Keep a CHANGELOG](https://keepachangelog.com/).

## Non publié

La prochaine version est la 0.1.0-alpha.

### Ajouté

- `TilttekRandomCharacterBundle` et sa configuration `tilttek_random_character` : les documents des règles de création,
  les systèmes, le service qui crée les fiches, le limiteur et les pages.
- `RulesCatalogue` comme service, lu des documents YAML et JSON au réchauffement du cache.
- `CharacterRoller` comme service, sur les systèmes de l'application, les générateurs de `tilttek/generator-bundle` et
  les dés de `tilttek/dice-bundle` quand il est installé.
- La page qui tire un personnage et le montre à sa propre adresse, avec ses points restants et ses sources.
- Le composant Twig `TilttekRandomCharacter:Roll`, le bouton sur n'importe quelle page.
- Le port `CharacterTaker`, par lequel l'application crée une fiche de personnage ; le jeton de son bouton est sans état,
  pour qu'un personnage s'affiche sans session.
- `SheetFiller` comme service quand `tilttek/character-sheet` est installé.
- L'événement `CharacterRolled`, par le répartiteur d'événements.
- La commande `tilttek:random-character:check`.
- Les textes des pages en français et en anglais.
