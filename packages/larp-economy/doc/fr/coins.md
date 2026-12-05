<!-- phil-dev source-sha256=7bebcc700cf7b9354b86bce456f39bc5485f407a3dd770edf1346a5579758bc9 -->
# Pièces

## Le système de pièces

Les pièces d'un jeu sont l'affichage d'une unité de base entière, tenue dans une monnaie du grand livre de
`tilttek/points` :

```php
$system = CoinSystem::fromArray(['currency' => 'crowns', 'coins' => ['gold' => 100, 'silver' => 10, 'copper' => 1]]);
$system->split(1237)->toArray();                                  // ['gold' => 12, 'silver' => 3, 'copper' => 7]
$system->value(new Coins(['gold' => 2, 'copper' => 3]));         // 203
$system->toArray();                                               // the same plain values, largest coin first
```

Un système contient 1 à 10 pièces, de valeurs distinctes de 1 à 1 000 000 000 unités de base ; la plus petite vaut 1,
et chaque pièce est un multiple entier de la suivante. Avec ces règles, les plus grosses pièces d'abord donnent le
moins de pièces, et chaque montant se lit d'une seule façon. Un code de pièce compte 1 à 32 lettres minuscules,
chiffres et `_`, et commence par une lettre. Un montant va de 0 à 10¹⁵ unités de base, le plus grand mouvement du grand
livre.

## Bourses

`Holder::character($reference)` est un personnage, par la référence de sa fiche — de tout genre sauf `npc` —, et
détient le compte membre de cette référence. `Holder::npc('merchant')` est un détenteur joué par le jeu — un marchand,
la banque, le coffre d'une guilde —, et détient le compte `redemption:larp-economy.npc.merchant`. `toString()` écrit
`character:7` ou `npc:merchant`, et `fromString()` le relit.

## Déplacer des pièces

```php
$economy->mint($aria, 500, 'game-12/start/aria', 'game-start');   // from the mint
$economy->pay($aria, $merchant, 30, 'game-12/sale/81f2');        // from purse to purse
$economy->withdraw($aria, 10, 'game-12/tax/aria', 'tax');        // into the sink
```

- **Sous une clé** : 1 à 200 octets sans espace, choisis par l'application — la requête, la vente, la quête. Le même
  appel rejoué rend le mouvement écrit la première fois, avec `new` à faux, ne déplace rien et ne répartit rien ; une
  clé déjà écrite pour un autre mouvement lève `CoinMovementConflict`.
- **Jamais sous zéro** : un paiement ou un retrait plus grand que la bourse lève `InsufficientCoins` ; la vérification
  et l'écriture forment un seul pas du grand livre (`appendCovered()`), où aucun paiement concurrent ne se glisse.
  L'hôtel des monnaies n'a pas cette limite.
- **Une cause**, facultative : 1 à 255 octets sans caractère de contrôle, gardée avec le mouvement.
- `CoinsMoved` nomme la clé et les deux comptes, une fois par mouvement écrit.

## Lire

- `balance($holder)` est la bourse en unités de base, `purse($holder)` la même au moins de pièces.
- `statement($holder, $after, $limit)` liste les mouvements de la bourse après une position du grand livre, les plus
  anciens d'abord, 1 à 1 000 à la fois : le montant, au-dessus de zéro pour ce qui est entré, le compte de l'autre
  côté, le moment et la cause.
- `circulation()` est ce que l'hôtel des monnaies a frappé, ce que le puits a reçu, et la différence : les pièces en
  circulation.
- `audit(...$holders)` lit jusqu'à 10 000 bourses et compare leur somme à la circulation : quand les bourses listées
  sont toutes celles du jeu, un audit équilibré montre qu'aucune pièce n'est apparue ni disparue.

## Jamais d'argent réel

Les pièces sont une monnaie du jeu : aucune partie du paquet ne les achète, ne les vend ni ne les échange contre de
l'argent, et une application ne devrait pas le faire non plus.
