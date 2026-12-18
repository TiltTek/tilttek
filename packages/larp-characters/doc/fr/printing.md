<!-- phil-dev source-sha256=4dc761f2b465a96548ab9ec9a570a45853ca0934a88c6c6dab8ed6a1a39ef61b -->
# Impression

Un lot, ce sont les fiches d'un même gabarit imprimées ensemble avant l'événement.

```php
$batch = Batch::of($template, Copy::Player, ...$characters)
    ->sortedBy(Order::Player)
    ->groupedBy('faction')
    ->collatedIn('fr-CA')
    ->withAppendices(new PlotAppendix($plots))
    ->withBlanks();

$batch->held();                                            // the incomplete characters, not printed
$batch->groups();                                          // list<Group>: the envelopes
$batch->sheets();                                          // list<Sheet>: every sheet, envelope after envelope
```

Un lot tient jusqu'à 5 000 personnages, chacun une fois, tous écrits selon le même jeu et la même version que le lot :
passez les autres à cette version d'abord. Chaque réglage donne un nouveau lot.

## Copies

| Copie | Imprime |
|---|---|
| `Copy::Player` | Les champs de `Visibility::Player` : la fiche remise au joueur. |
| `Copy::Team` | Tous les champs : la fiche que gardent les organisateurs. |

Une fiche montre les sections qui gardent au moins une ligne sur sa copie. Un champ sans valeur est laissé de côté, ou
imprimé en ligne vide à remplir à la main avec `withBlanks()`.

## Fiches incomplètes

Un personnage dont un champ requis n'a pas de valeur est retenu, et listé par `held()` dans l'ordre donné.
`withIncomplete()` l'imprime aussi.

## Ordres

| Ordre | Trie par |
|---|---|
| `Order::Given` | L'ordre dans lequel les personnages ont été donnés. |
| `Order::Name` | Le nom du personnage, dans la collation du lot. |
| `Order::Player` | Le nom du joueur, dans la collation du lot ; les personnages non distribués en dernier. |
| `Order::Field` | La valeur d'un champ donné par sa clé : un nombre, un texte dans la collation du lot, ou un choix dans l'ordre de ses options ; sans valeur en dernier. |

Les noms et les textes suivent la collation Unicode d'une langue, par le `Collator` d'`ext-intl` : sans tenir compte
de la casse, accents gardés, si bien qu’« élan » vient avant « envoyé » et non après « zèbre ». `collatedIn('fr-CA')`
prend la langue du jeu, une étiquette BCP 47 ; la collation racine, `und`, est celle par défaut. Des clés égales
gardent l'ordre donné.

## Enveloppes

`groupedBy()` prend la clé d'un champ à choix : une enveloppe par option, dans l'ordre des options, puis une pour les
personnages sans valeur ; une enveloppe vide est laissée de côté. `groupedBy(null)` imprime une seule enveloppe.

## Fiches assemblées

`withAppendices()` ajoute, après chaque fiche, ce que d'autres sources tiennent pour le personnage, dans l'ordre des
annexes : une annexe implémente `Contract\Appendix` et donne une liste d'`Insert` — une source, un titre, un texte pour
le joueur ou aucun encore, et des notes pour l'équipe. `PlotAppendix` de tilttek/larp-plots donne les intrigues du
personnage comme son livret les tient : sur la copie des joueurs, seulement les intrigues finies et écrites pour le
joueur.

Sur la copie des joueurs, le lot retire les notes d'équipe de chaque encart, quoi que donne l'annexe. Un lot prend 20
annexes au plus, et une fiche 200 encarts ; un encart tient un texte et jusqu'à 10 notes de 100 000 caractères chacun.

## Le fragment HTML

`HtmlSheets::render()` écrit le lot en un seul fragment HTML pour un moteur paginé, comme phil/paged-media :

- une couverture par enveloppe quand le lot est groupé, titrée par son option, ou par `Words::$others` ;
- une `section.larp-sheet` par personnage, avec son nom, son joueur, et une `section.larp-sheet__section` par section,
  ses champs dans un `dl` ;
- un texte long en paragraphes, coupé à ses lignes vides, ses sauts de ligne gardés ; les choix et les listes à
  puces ; oui ou non dans les mots de `Words` ; une ligne vide en `dd.larp-sheet__blank` vide ;
- après les champs, une `section.larp-sheet__insert` par encart, son titre dans un `h2`, son texte en paragraphes,
  chaque note d'équipe dans un `aside.larp-sheet__note`.

Chaque texte est échappé. `HtmlSheets::css()` donne la feuille de style dont le fragment a besoin : une page par fiche
et par couverture, une section gardée entière quand elle tient, le titre d'un encart gardé avec ce qui le suit.
