<!-- phil-dev source-sha256=3f9dfa85152f8277e2e64602625f2b76b1cb22307ef239be71c99801b20c48b3 -->
# Journal des modifications

[English](CHANGELOG.md)

Tous les changements notables de `tilttek/paint-recipes` seront consignés dans ce fichier.

Les mises à jour devraient suivre les principes de [Keep a CHANGELOG](https://keepachangelog.com/).

## Non publié

La prochaine version est la 0.1.0-alpha.

### Ajouté

- `Technique` : les huit techniques d'une étape, de la sous-couche au vernis, couches successives comprises.
- `Paint` : une peinture telle que vendue, son fabricant, sa gamme et son nom, avec un échantillon, la même
  quelle que soit la casse de ses lettres, accentuées ou non ; aucun catalogue, aucune équivalence entre fabricants.
- Tout texte, sauf l'emplacement d'une photo, est gardé sous la forme composée d'Unicode (NFC) : « é » saisi en un ou en
  deux caractères donne une seule peinture, sur l'étagère comme dans une recette. Le paquet demande
  `symfony/polyfill-intl-normalizer` ; `ext-intl` est suggérée.
- `Photo` : une photo d'une étape, là où l'application la garde, qui l'a prise et son texte de remplacement.
- `Mix` et `Part` : de deux à cinq peintures mélangées pour une étape, avec la part de chacune.
- `Step` : une technique, une peinture ou un mélange, quoi faire sur une ligne ou plusieurs, un outil, les variantes
  dont son auteur se porte garant, et une photo.
- `Origin` et `Recipe` : une recette, ses étapes dans l'ordre, si elle est partagée, et la recette dont elle est
  adaptée.
- `PaintRecipes` : écrire, réviser par-dessus la révision lue, partager et retirer des recettes, par leur auteur
  seulement ; adapter une recette en une copie privée qui garde son origine ; lire les recettes et les adaptations
  comme l'auteur ou un autre membre le peut ; garder les peintures d'une étagère et lister celles qui manquent à une
  recette, celles d'un mélange comprises.
- `PaintRecipes::markLow()`, `lowPaints()` et `toBuyAgain()` : les peintures de l'étagère presque vides, et la liste de
  rachat.
- `SamePot`, `PaintRecipes::declareSamePot()`, `forgetSamePot()` et `samePots()` : deux noms qu'un membre déclare être
  le même pot, comme quand un fabricant renomme sa marque ; pour ce membre seulement.
- `PaintRecipes::anonymizeCredit()`, `Origin::anonymous()` et `isAnonymous()` : un auteur qui part choisit si les
  recettes adaptées des siennes le nomment encore.
- `Contract\RecipeStoreInterface`, qui n'enregistre une recette que par-dessus la révision lue, et
  `Store\InMemoryRecipeStore`.
- `Exception\PaintRecipesExceptionInterface`, `Exception\InvalidRecipe`, `Exception\RecipeConflict`,
  `Exception\NotAllowed` et `Exception\RecipeNotFound`.
- Une cible de fuzz, `recipes`.
- Le squelette du paquet : `composer.json`, `phil-dev.php` et `composer-dependency-analyser.php`.
- La documentation dans `doc/`, un fichier par sujet, indexée par le README.
- `CONTRIBUTING.md`, `SECURITY.md` et `CODE_OF_CONDUCT.md`.
