<!-- phil-dev source-sha256=75156fa3d385f6c23151d95923909a9feea4dae0adaaa8b1b21e657363d5bff7 -->
# Chances et paliers

Ce qu'un acheteur ou une meneuse voit avant tout jet : la chance de chaque objet d'une table, la chance que le même
objet revienne sur plusieurs jets, et les paliers que des jets bonus peuvent atteindre.

## Les chances d'une table

`TableOdds::of($table)` énumère les objets d'une table, chacun avec les faces qui le donnent sur les faces du dé, en
`ObjectOdds` : `name`, `faces`, `sides` et `chance()`, de 0 à 1. Des entrées du même nom sont un seul objet, quelles
que soient leurs clés et leurs faces : l'acheteur lit le nom sur le reçu, si bien que quatre faces nommées `Potion`
sont une potion sur 4 faces de 6.

## Le même objet deux fois

`TableOdds::repeatChance($draws)` est la chance, de 0 à 1, qu'au moins deux de `$draws` jets indépendants de la table
donnent le même objet : le problème des anniversaires, que l'acheteur sous-estime. Chaque face d'un d6 est aussi
probable qu'une autre, mais quand quatre faces donnent une potion, deux coffres donnent le même objet 18 fois sur 36,
une fois sur deux :

```php
$odds = TableOdds::of($chest);   // Potion on 4 faces, Key on 1, Gem on 1
$odds->repeatChance(2);          // 0.5
$odds->repeatChance(4);          // 1.0: four rolls, three objects
```

Un jet ne se répète jamais, et plus de jets que d'objets se répètent toujours. Elle prend 1 à 1000 jets ; `InvalidLoot`
refuse tout autre nombre. La chance se calcule objet par objet, sans factorielle, en au plus un million d'étapes pour
une table de mille objets.

## Avant d'acheter des boîtes

`BoxOdds::of($box, $boxes)` est ce qu'une page de produit montre avant l'achat de 1 à 100 boîtes : chaque table de la
boîte une fois, en `TableRepeat` — ses `odds`, les `draws` qu'en fait l'achat, soit les jets de la table dans une boîte
multipliés par les boîtes, et la `chance` d'une répétition parmi eux —, dans l'ordre de son premier jet. `anyRepeat()`
est la chance qu'au moins une table se répète, les tables lancées indépendamment.

```php
$odds = BoxOdds::of($catalog->box('starter'), boxes: 3);

foreach ($odds->tables as $table) {
    printf("%s, rolled %d times: %.1f %% of a repeat\n", $table->odds->table->name, $table->draws, 100 * $table->chance);
}
```

Une répétition se compte dans une table : deux tables qui donnent chacune une potion font deux potions pour l'acheteur.
Une boîte dont les tables reviennent, `[rings, rings]`, lance `rings` deux fois par boîte.

## Paliers relevés par des jets bonus

Une table lue comme une échelle range ses entrées par palier, le plus bas sur la face 1 et le plus haut sur la dernière.
`BonusRolls` décrit les jets qui la relèvent : `count`, 0 à 20 jets bonus, d'un dé de `sides`, 2 à 1000 faces, chacun
réussi sur `succeedsFrom` ou plus ; 1 est un bonus toujours gagné. Après le jet de la table, chaque réussite monte la
face d'un cran, jamais au-delà de la dernière.

```php
$bonus = new BonusRolls(count: 2, sides: 6, succeedsFrom: 5);
$climb = $bonus->climb($tiers, face: 3, bonusFaces: [6, 2]);

$climb->initial()->name;   // the tier of face 3, what the table gave
$climb->successes;         // 1
$climb->final()->name;     // the tier of face 4, what the bonus raised it to
$climb->lost();            // 0: no success went past the last tier
```

`climb()` garde à part le premier palier et les bonus, pour que la meneuse voie ce que la table a donné et ce que les
bonus ont ajouté : `initialFace`, `bonusFaces`, `successes`, `finalFace`, `raised()` et `lost()`, les réussites qui
n'ont trouvé aucun palier au-dessus. Elle refuse une face que la table n'a pas, un nombre de faces bonus autre que
`count`, et une face bonus que le dé bonus n'a pas.

`odds($table)` donne, avant tout jet, la chance de chaque face finale, de la face 1 à la dernière, le dé de la table
étant juste : la dernière face rassemble toutes les montées qui l'auraient dépassée. `succeeds($face)` et
`successChance()` disent ce que fait un jet bonus.

L'application lance les dés bonus — des dés physiques, ou `tilttek/dice` — et les donne à `climb()` tels qu'ils sont
tombés.
