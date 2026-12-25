<!-- phil-dev source-sha256=435c4774cce834251e9949ea873f7942681130ae2cbea5a322ea42d89e108ed3 -->
# tilttek/paint-recipes

[![OpenSSF Scorecard](https://api.scorecard.dev/projects/github.com/TiltTek/paint-recipes/badge)](https://scorecard.dev/viewer/?uri=github.com/TiltTek/paint-recipes)

**Des recettes de peinture de figurines : les étapes, les peintures, les photos, et ce qui manque sur l'étagère.**

tilttek/paint-recipes est une bibliothèque PHP. Un membre écrit comment il peint une partie d'une figurine, étape par
étape, la partage, adapte les recettes que d'autres partagent, et garde les peintures qu'il possède pour voir ce qu'il
manque encore à une recette.

- **Des étapes typées** : sous-couche, aplat, lavis, brossage à sec, couches successives, éclaircissement, glacis,
  vernis ; chaque étape pose une peinture, ou un mélange avec la part de chaque peinture, dit quoi faire, sur plusieurs
  lignes au besoin, et, quand ça compte, avec quel outil.
- **Les peintures telles que vendues** : une peinture, c'est son fabricant, sa gamme et son nom, quelle que soit la
  casse de leurs lettres et la façon dont leurs accents ont été saisis, avec un échantillon si le membre en donne un.
  Aucun catalogue n'est fourni, et aucune peinture n'en remplace une autre parce qu'elle lui ressemble : les variantes
  d'une étape sont celles dont son auteur se porte garant.
- **Des photos créditées** : une photo d'une étape, gardée là où l'application range l'image, avec de qui elle montre
  le travail et un texte de remplacement pour qui ne peut pas la voir.
- **Partagées et adaptées** : une recette appartient à son auteur tant qu'il ne la partage pas ; un autre membre
  l'adapte en une copie privée qui garde le lien et le crédit de l'originale, sans ses photos. Le crédit reste quand
  l'originale est retirée ; un auteur qui part choisit s'il reste ou devient anonyme.
- **Ce qui manque sur l'étagère** : un membre garde les peintures qu'il possède ; `missing()` donne les peintures d'une
  recette qui lui manquent, une étape comptant comme couverte par sa peinture, par tout son mélange ou par l'une de
  ses variantes.
- **Quoi racheter** : un membre marque un pot presque vide, et `toBuyAgain()` en donne la liste.
- **Un pot renommé** : quand un fabricant renomme sa marque, le membre déclare que les deux noms sont le même pot, et la
  peinture qu'il possède ne manque plus.
- **Borné et vérifié** : 1 000 recettes par auteur, 50 étapes par recette, 5 variantes par étape, 5 peintures par
  mélange, 2 000 peintures par étagère et 2 000 paires de noms par membre ; un magasin qui enregistre une recette
  par-dessus la révision lue ; passé au fuzz.

## État

| Partie | État |
|---|---|
| `Technique`, `Paint`, `Mix`, `Part`, `SamePot`, `Photo`, `Step`, `Origin`, `Recipe` : les valeurs | Implémenté et testé |
| `PaintRecipes` : écriture, révision, partage, adaptation, le crédit, l'étagère, ce qui y manque et quoi racheter | Implémenté et testé, passé au fuzz |
| `Store\InMemoryRecipeStore` : le magasin des tests | Implémenté et testé |
| Le bundle, un paquet à part : un magasin Doctrine, les recettes à l'écran, le téléversement des photos | Pas commencé |

## Documentation

| Document | Contenu |
|---|---|
| [Installation](doc/fr/installation.md) | Les prérequis et l'installation. |
| [Les recettes](doc/fr/recipes.md) | Les peintures, les étapes, les photos, le partage, l'adaptation et l'étagère. |
| [Points d'extension](doc/fr/extension-points.md) | Ce qu'une application peut remplacer ou ajouter, et quand c'est stable. |
| [Exceptions](doc/fr/exceptions.md) | Les exceptions et leurs messages. |
| [Tests](doc/fr/testing.md) | Les tests et la cible de fuzz. |
| [Référence](doc/fr/reference.md) | Chaque type public, avec son rôle. |

## Démarrage rapide

```sh
composer require tilttek/paint-recipes
```

```php
use Tilttek\PaintRecipes\Paint;
use Tilttek\PaintRecipes\PaintRecipes;
use Tilttek\PaintRecipes\Recipe;
use Tilttek\PaintRecipes\Step;
use Tilttek\PaintRecipes\Technique;

$recipes = new PaintRecipes($store);
$bone = new Paint('Maker', 'Base', 'Bone White', '#E8DCC0');
$sepia = new Paint('Maker', 'Wash', 'Sepia');

$recipes->write(new Recipe('bone', 'member-ana', 'Old bone', [
    new Step(Technique::BaseCoat, $bone, 'Two thin coats over the whole skeleton.'),
    new Step(Technique::Wash, $sepia, 'Into the recesses, then let it dry.'),
], shared: true));

$recipes->adapt('bone', 'bob-bone', 'member-bob');
$recipes->addPaint('member-bob', $bone);
$recipes->missing('bob-bone', 'member-bob'); // [$sepia]
```

## Prérequis

PHP 8.5 ou une version plus récente, avec `ext-mbstring`, et `symfony/polyfill-intl-normalizer`, qui remplace
`ext-intl` quand l'extension manque.

## Contribuer

Les contributions sont les bienvenues sur le monodépôt de PHIL : lisez le [guide de contribution](CONTRIBUTING.fr.md) et
le [code de conduite](CODE_OF_CONDUCT.fr.md). Signalez une vulnérabilité en privé, comme l'explique la
[politique de sécurité](SECURITY.fr.md), jamais dans un ticket public.

## Licence

MIT, © Philippe Gamache, doing business as Le Gnome Archiviste; a Tilttek project. Voir [LICENSE](LICENSE).
