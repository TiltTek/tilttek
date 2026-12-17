<!-- phil-dev source-sha256=0e366768757dffcd273afe534311ceddccdf5e744f5f7ae1b1e1d44cb0a93c14 -->
# Tables et boîtes

## Entrées

Une `LootEntry` est une chose qu'une table peut donner :

| Propriété | Contrat |
|---|---|
| `key` | 1 à 64 lettres minuscules, chiffres, `_` ou `-`, commençant par une lettre ou un chiffre |
| `name` | 1 à 1000 caractères UTF-8, non vide : ce qu'affiche un reçu, ou le texte entier d'une entrée de liste |
| `image` | le chemin ou l'URL de son image, 1 à 2048 caractères ASCII visibles, ou `null` |
| `slot` | où elle va sur ce qui en est fait (`head`, `left-hand`, `belt`), une clé, ou `null` |

## Tables

Une `LootTable` est lancée avec un seul dé : elle a autant d'entrées que le dé a de faces, de 2 à 1000, l'entrée de la
face 1 en premier. Six entrées lancent un d6, dix un d10, vingt un d20. Sa clé suit la règle de celle d'une entrée, son
nom compte 1 à 200 caractères, et chaque clé d'entrée n'y paraît qu'une fois.

- `sides()` : les faces de son dé.
- `entry($face)` : l'entrée d'une face, `InvalidLoot` pour une face que le dé n'a pas.
- `LootTable::ofTexts($key, $name, $texts, $provenance)` : une table de textes, chacun étant une entrée dont la clé est
  sa face ; la liste dans laquelle un texte est tiré, comme une épitaphe parmi celles qu'offre un produit.
- `provenance` : d'où vient la table et sous quelle licence, une `Provenance`, ou `null` pour une table encore à
  retracer.

## Provenance

Une `Provenance` nomme la source et la licence d'une table, pour qu'une fiche de boîte, une page de produit ou un
export montre celles de chaque table et ne fasse jamais passer des tables de licences différentes pour une seule :

| Propriété | Contrat |
|---|---|
| `licence` | un identifiant SPDX comme `CC-BY-4.0`, ou la licence en toutes lettres : 1 à 100 caractères UTF-8, non vide |
| `source` | l'œuvre et ses auteurs d'où vient la table : 1 à 200 caractères UTF-8, non vide |
| `url` | où la source est publiée, une URL `http` ou `https` de 1 à 2048 caractères ASCII visibles, ou `null` |
| `version` | l'édition ou la version de la source, 1 à 64 caractères, ou `null` |

L'URL n'est qu'une adresse web : une page y renvoie, et une URL `javascript:` ou `data:` est refusée avant d'en
atteindre une. La provenance décrit la table, pas ce qu'elle donne : elle n'entre pas dans l'empreinte d'une boîte, si
bien qu'une licence corrigée après l'engagement d'un tirage ne change pas le tirage.

## Boîtes

Une `LootBox` est ce qu'un produit déclare lancer : 1 à 10 tables, dans l'ordre, chacune lancée une fois avec son
propre dé. Six tables de six entrées lancent 6d6 ; une table d20 et deux tables d8 lancent `1d20, 1d8, 1d8`. Une table
peut revenir plus d'une fois. Dix est le nombre d'instructions que `tilttek/dice` lance ensemble par défaut.

- `dice()` : les faces de chaque dé, dans l'ordre des tables.
- `pool()` : les dés tels que `tilttek/dice` les lance, une instruction par table.
- `LootBox::single($table)` : une boîte d'une seule table, pour un texte tiré d'une liste.
- `licences()` : les licences de ses tables, chacune une fois, dans l'ordre des tables ; s'il y en a plus d'une, ce qui
  montre la boîte nomme celle de chaque table.
- `unattributed()` : ses tables sans provenance, chacune une fois, ce qui reste à retracer avant de vendre la boîte.

## Catalogues

Un `LootCatalog` contient les tables et les boîtes d'une application, par clé. Il refuse une clé énumérée deux fois,
une boîte qui lance une table qu'il ne contient pas, et une boîte dont `DrawText` ne pourrait pas écrire les tirages en
1000 caractères : les faces, les séparateurs et le plus long nom de chaque table comptent. `box()` et `table()` lèvent
`UnknownLoot` pour une clé qu'ils ne connaissent pas ; `hasBox()`, `boxes()` et `tables()` les énumèrent dans l'ordre où
elles ont été données.

`CatalogReader::read()` en construit un à partir de simples tableaux, tels que les donne un document YAML ou JSON
décodé :

```yaml
tables:
    headgear:
        name: Headgear
        entries:
            - { key: helmet, name: Helmet, image: /loot/helmet.png, slot: head }
            - { key: hood, name: Hood, slot: head }
        provenance: { licence: CC-BY-4.0, source: Hats of the Realm by Ada, url: 'https://example.com/hats', version: '2' }
boxes:
    starter:
        name: Starter box
        tables: [headgear, headgear]
```

Une valeur illisible est refusée avec `InvalidLoot`, qui nomme son chemin : `tables.headgear.entries.0.key is a text.`
Une clé numérique est lue comme son texte ; une version est un texte, donc `'2'` et non `2`.
