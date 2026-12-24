<!-- phil-dev source-sha256=9cf7c7c5a17b7dcff1f90b53bae3cb765ab0fb22172f6fea69e8dee50d3e91bd -->
# Installation

## Prérequis

- PHP 8.5 ou une version plus récente.
- `tilttek/dice` 0.4, qui donne la graine, son engagement et son générateur aléatoire.

## Installer

```sh
composer require tilttek/card-deck
```

## Brancher la bibliothèque

La bibliothèque n'a aucun service à configurer. Une application donne à `CardTable` son propre magasin — une
implémentation de `Contract\GameStore` sur sa base de données
([Parties et magasins](games-and-stores.md#un-magasin-à-vous)) — et les règles de son jeu, un `Contract\GestureAccess`
([Gestes](gestures.md#qui-peut-jouer-un-geste)) :

```php
$table = new CardTable(
    new DoctrineGameStore($connection), // the application's adapter
    new OwnHand(),                      // the rules of its game
);
```

`CardTable` ne garde rien entre deux appels : une instance sert chaque requête, dans un *worker* comme dans une
requête. Chaque appel lit la partie dans le magasin et rejoue son journal ; un journal de 1 000 gestes se rejoue en
quelques millisecondes ([Tests](testing.md#bancs-dessai)).

`Store\InMemoryGameStore` sert aux tests : il garde ses parties dans l'objet, qu'un *worker* ne doit jamais partager
entre des requêtes.
