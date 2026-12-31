<!-- phil-dev source-sha256=a4c60d662d4934c48797bd1ae6e12ffcd250ff260810113d334bd6d2fc38bfaf -->
# Écrans

Le bundle dessine trois écrans : les chances d'une boîte sur la page du produit, les tirages d'une commande sur la page
de l'acheteur, et le formulaire des dés physiques sur la page de la caisse. Leurs mots sont dans le domaine
`tilttek_loot_tables`, en anglais et en français. Aucun n'a besoin de JavaScript.

## Les chances avant un achat

```twig
<twig:TilttekLootTables:Odds box="starter" boxes="{{ quantity }}" />
```

Un composant Twig, `TilttekLootTables:Odds`, pour la page du produit, montré avant que l'acheteur paie. Chaque table de
la boîte, une seule fois, est une `Card` du kit UX :

- son titre nomme la table ;
- d'où elle vient : sa licence, sa source (un lien quand la provenance donne une URL) et sa version, ou le fait que la
  table n'en donne pas ;
- un tableau de ses objets (ses entrées du même nom sont un seul objet), chacun avec ses faces sur les faces du dé,
  `4 sur 6`, et sa chance ;
- combien de fois l'achat la lance, et la chance que le même objet revienne parmi ces jets : le problème des
  anniversaires, que l'acheteur sous-estime quand plusieurs faces donnent le même objet.

Sous les tables, la chance qu'au moins une table donne deux fois le même objet.

| Propriété | Ce qu'elle contient |
|---|---|
| `box` | La clé de la boîte dans le catalogue |
| `boxes` | Les boîtes achetées, 1 par défaut ; ramenées entre 1 et 100, car une quantité lue d'une requête peut valoir n'importe quoi |
| `id` | L'identifiant de la section, `tilttek-loot-odds` par défaut ; son titre est `<id>-title` |

Une chance est un pourcentage à une décimale, jamais arrondi à 0 ou à 100 quand elle n'est ni l'un ni l'autre : `< 0,1`
et `> 99,9` en tiennent lieu. Une boîte que le catalogue ne contient pas dit qu'elle n'est pas vendue ici. La recette
dont il se sert est `Card`, avec `Card:Header`, `Card:Title` et `Card:Content`.

Les classes, pour le styler : `tilttek-loot-odds`, `__empty`, `__intro`, `__tables`, `__table`, `__provenance`,
`__objects`, `__repeat` et `__any`. Chaque table porte sa clé dans `data-table`.

## Les tirages de l'acheteur

```twig
<twig:TilttekLootTables:Commitments order="{{ order.number }}" />
```

Un composant Twig, `TilttekLootTables:Commitments`, pour la page de la commande et la confirmation. Chaque tirage est
une `Card` du kit UX, les recettes que `ux:install` met dans l'application :

- son titre nomme la ligne, l'option et l'unité qu'il tire ;
- un `Badge` dit où il en est : scellé jusqu'au paiement de la commande, se vérifiant par rapport à son engagement, ne
  se vérifiant pas, ou dés physiques saisis à une caisse ;
- son engagement envers la boîte, pris quand la commande a été passée et montré avant le paiement ;
- une fois révélé, le germe qu'il a publié, l'entrée de chaque table avec sa face, et le code de boutique.

| Propriété | Ce qu'elle contient |
|---|---|
| `order` | Le numéro de la commande |
| `id` | L'identifiant de la section, `tilttek-loot-commitments` par défaut ; son titre est `<id>-title` |

Le composant ne fait que lire : les tirages sont engagés quand la commande est passée, jamais en les montrant. Il ne
décide pas qui peut voir une commande : ne le rendez que sur une page que l'acheteur de la commande peut ouvrir. Une
commande qui n'existe pas, ou qui n'a rien à tirer ici, dit qu'elle n'a rien à tirer.

Les recettes avec lesquelles il dessine sont `Card`, `Card:Header`, `Card:Title`, `Card:Content` et `Badge`, comme les
donne le kit PHIL UX :

```sh
composer require symfony/http-client
composer require --dev symfony/ux-toolkit
for recipe in card badge; do
    php bin/console ux:install $recipe --kit=github.com/parler-haut-interagir-librement/ux-kit-bundle
done
```

Elles sont nommées d'après le sous-répertoire des composants du Toolkit de Symfony UX, `ui:Card` quand il s'agit de
`ui`, à moins que `kit_subdirectory` n'indique où elles sont.

Les classes, pour le mettre en forme : `tilttek-loot-commitments`, `__empty`, `__intro`, `__draws`, `__draw`,
`__state`, `__commitment`, `__seed` et `__entries`. Chaque tirage porte son identifiant dans `data-draw`.

## Les dés physiques à une caisse

`PhysicalDiceType` est le formulaire des dés qu'un acheteur a lancés devant le caissier, et
`TilttekLootTables:PhysicalDice` le dessine :

```php
$toEnter = $physicalDice->toEnter($order, $line->reference, 'loot'); // the box and the number of units
$form = $this->createForm(PhysicalDiceType::class, null, $toEnter)->handleRequest($request);

if ($form->isSubmitted() && $form->isValid()) {
    $physicalDice->enter($order, $line->reference, 'loot', PhysicalDiceType::codes($form));
    $orders->add($order);
}
```

```twig
<twig:TilttekLootTables:PhysicalDice :form="form.createView" />
```

- `toEnter()` refuse, avec `LootDrawRefused`, une ligne que la commande n'a pas ou une option qui n'est pas une boîte qui
  reste à tirer ici, comme le fait `enter()`, avant que le formulaire ne soit montré.
- Un champ par unité, `unit_1`, `unit_2`…, chacun étiqueté de son unité, son aide nommant les tables dans l'ordre des
  dés. Un champ prend un caractère par dé (`1` à `9`, puis `A` pour 10 jusqu'à `K` pour 20, en majuscules ou en
  minuscules) : le navigateur vérifie sa longueur et ses caractères, et le formulaire lit chaque code selon la boîte,
  refusant sur son champ un code qui ne se lit pas avant que rien ne soit saisi.
- `codes()` donne les codes d'un formulaire soumis, dans l'ordre des unités, pour `PhysicalDice::enter()`.
- Un formulaire demande de 1 à 100 unités.

Le composant dessine la légende qui nomme la boîte, les champs avec leurs étiquettes, leur aide et leurs erreurs, et le
bouton. La page de la caisse décide qui peut saisir des dés, comme toute page de la caisse.

## Accessibilité

- Les chances forment une section avec son titre, une liste de tables, chacune avec un titre du niveau suivant ; les
  objets sont un tableau avec sa légende et les en-têtes de ses colonnes et de ses lignes.
- Les tirages de l'acheteur forment une section avec son titre, une liste ordonnée de tirages, chacun avec un titre du
  niveau suivant.
- Où en est un tirage est dit en mots dans son badge, jamais par une couleur seule.
- L'engagement et le germe sont dans des éléments `code`, sous les termes d'une liste de description.
- Chaque champ des dés physiques a son étiquette et son aide, et son erreur lui est rattachée.
