<!-- phil-dev source-sha256=e82b5b9b5eba62e3ea24157137d5580607979932bc6176860af2815c2c7a14b7 -->
# Exceptions

Chaque exception de la bibliothèque implémente `Tilttek\RulesLookup\Exception\RulesLookupException`.

| Exception | Levée quand | Message, par exemple |
|---|---|---|
| `InvalidRule` | Une règle, un identifiant, un renvoi, un dépôt ou un message est refusé à sa construction : une clé, une version, un titre manquant, un renvoi à elle-même, deux règles de même identifiant | `The rule "a:b" refers to itself.` |
| `InvalidQuery` | Une requête sort de ses bornes : texte trop long ou pas en UTF-8, trop de mots, ni mots ni catégorie, une locale, un filtre ou une page refusés ; la longueur d'un extrait hors de 20 à 1 000 caractères | `A search holds at most 16 words.` |

Les textes d'une règle sont des `Translations` de `tilttek/rpg-systems`, qui refusent un texte de leur propre chef avec
leur `InvalidRecord`.
