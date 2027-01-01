<!-- phil-dev source-sha256=fb8222743bc0919c08d0a9d7e0fc6793f87190ac025462d7fa9c0471c366000d -->
# Journal des modifications

[English](CHANGELOG.md)

Tous les changements notables de `tilttek/initiative-cards` seront consignés dans ce fichier.

Les mises à jour devraient suivre les principes de [Keep a CHANGELOG](https://keepachangelog.com/).

## Non publié

La prochaine version est la 0.3.0-alpha.

### Ajouté

- `InitiativeView::isWaiting()`, et `waiting` dans `toArray()` : personne que le spectateur voit ne détient le tour. C'est
  pareil pendant qu'un combattant caché joue et une fois que tout le monde a agi, pour qu'une page dise *En attente de la
  suite* sans apprendre aux joueurs que quelqu'un est caché.

## 0.2.1-alpha - 2026-12-26

### Sécurité

- Exige `tilttek/card-deck` 0.2.0-alpha, sa dernière version de sécurité ; les versions antérieures ne sont plus
  acceptées.

## 0.2.0-alpha - 2026-12-18

`View\InitiativeView::$drawPile` et `$version` acceptent maintenant null, et
valent null dans toute vue autre que celle du maître de jeu.

### Sécurité

- `InitiativeTracker::view()` donnait à chacun les cartes restantes dans la pioche et la version de la rencontre : un
  joueur qui voyait la pioche raccourcir, ou la version monter, sans qu'aucun combattant qu'on lui montrait ne pige ou
  ne change savait qu'un combattant caché s'était joint. Seule la vue du maître de jeu les garde maintenant ; celle d'un
  joueur ou d'un spectateur les laisse toutes deux à null (audit T-92).

## 0.1.0-alpha - 2026-11-27

### Ajouté

- `Encounter` et `Combatant` : une rencontre — son meneur de jeu, un paquet de `tilttek/card-deck`, sa pioche et sa
  défausse, jusqu'à 100 combattants dans l'ordre des tours, son round et sa version — et ses combattants, chacun avec un
  contrôleur, caché ou non, vaincu ou non, piochant une à trois cartes, bornés et vérifiés.
- `InitiativeTracker` : une rencontre commencée sur un paquet mélangé, changée par son meneur de jeu ; il ne garde aucun
  état entre les appels.
- `InitiativeTracker::deal()` : un round distribué, les cartes en main défaussées, la défausse remélangée dans la pioche
  après une carte qui fait remélanger ou quand la pioche manque de cartes, la meilleure des cartes de chaque combattant
  gardée, les tours ordonnés par les cartes, les égalités dans leur ordre précédent et les vaincus en dernier.
- `InitiativeTracker::endTurn()` : le tour du combattant qui le tient terminé par son contrôleur ou par le meneur de
  jeu, qui peut nommer le suivant parmi ceux qui n'ont pas agi.
- `InitiativeTracker::join()` et `leave()` : un combattant qui rejoint un round avec ses cartes piochées, attendant
  après le tour en cours selon sa carte, ou qui le quitte avec sa carte défaussée.
- `InitiativeTracker::defeat()` et `revive()` : un combattant vaincu estompé et sauté, qui se relève dans ce round ou le
  suivant selon la place de sa carte.
- `InitiativeTracker::reveal()` : un combattant caché aux joueurs ou révélé.
- `InitiativeTracker::end()` : une rencontre close.
- `View\InitiativeView` et `View\Slot` : l'ordre des tours qu'un membre peut voir — chaque combattant pour le meneur de
  jeu, les combattants cachés laissés de côté pour tout autre — en données simples.
- `StandardRanking` et `Contract\CardRanking` : le paquet de 52 cartes et ses jokers, un joker en premier qui fait
  remélanger, un ordre des couleurs ; un autre paquet classé par l'application.
- Les événements `EncounterStarted`, `RoundDealt`, `DeckReshuffled`, `TurnStarted`, `TurnEnded`, `RoundEnded`,
  `CombatantJoined`, `CombatantLeft`, `CombatantDefeated`, `CombatantRevived`, `CombatantRevealed`, `CombatantHidden` et
  `EncounterEnded`, par identifiants seulement, annoncés une fois à un `Contract\InitiativeObserver`.
- `Contract\EncounterStore`, gardé à une version, et `Store\InMemoryEncounterStore` pour les tests.
- Les exceptions `InvalidEncounter`, `InitiativeRefused`, `EncounterNotFound` et `EncounterConflict`, sous
  `InitiativeException`.
- La documentation dans `doc/`, un fichier par sujet, indexée par le README.
- `CONTRIBUTING.md`, `SECURITY.md` et `CODE_OF_CONDUCT.md`.
