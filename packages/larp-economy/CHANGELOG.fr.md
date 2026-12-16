<!-- phil-dev source-sha256=6071b85918f37790250c71177b30eba65790efb91347b689cdc5643e09e87ea6 -->
# Journal des modifications

[English](CHANGELOG.md)

Tous les changements notables de `tilttek/larp-economy` seront consignés dans ce fichier.

Les mises à jour devraient suivre les principes de [Keep a CHANGELOG](https://keepachangelog.com/).

## 0.1.2-alpha - 2026-12-16

### Modifié

- Exige `tilttek/points` 0.4, la version mineure publiée le 2026-12-15, et aucune plus ancienne.

### Sécurité

- Exige `tilttek/points` 0.4.1-alpha, sa dernière version de sécurité ; les versions antérieures ne sont plus acceptées.

## 0.1.1-alpha - 2026-12-11

### Modifié

- Accepte `tilttek/points` 0.3, publiée en même temps que cette version, en plus de la 0.2.

## 0.1.0-alpha - 2026-12-08

### Ajouté

- `CoinSystem`, `Denomination` et `Coins` : 1 à 10 pièces de valeurs distinctes de 1 à 10⁹ unités de base, la plus
  petite valant 1, chacune multiple entier de la suivante ; un montant découpé au moins de pièces, une poignée évaluée,
  le système lu de valeurs simples et réécrit.
- `Holder` : un personnage par la référence de sa fiche (de tout genre sauf `npc`), ou un détenteur joué par le jeu
  par son code, sur le compte `redemption:larp-economy.npc.<code>` ; relu de son compte ou de son texte.
- `Economy` : pièces frappées par l'hôtel des monnaies (`issuance:larp-economy.mint`), payées de bourse à bourse,
  retirées dans le puits (`redemption:larp-economy.sink`), chacune sous une clé — un rejeu ne déplace rien, une clé
  reprise pour un autre mouvement est un conflit nommé —, une bourse jamais sous zéro (`appendCovered()` du grand
  livre) ; `balance()`, `purse()`, `statement()` (1 à 1 000 mouvements), `circulation()` et `audit()` de 10 000
  bourses au plus ; `CoinMovement`, `CoinMove`, `Circulation` et `Audit`.
- `Donation\Need`, `Donation\Pledge` et `Donation\PledgeState` : un besoin de 1 à 10 000 unités et de 0 à 10⁶ points
  par unité, dans une monnaie des points, fermé sur demande ; une promesse de 1 à 1 000 lots de 1 à 10 000 unités,
  entiers ou divisibles, offerte, acceptée, reçue, retirée ou déclinée ; leurs formes stockées vérifiées à la lecture
  (moments RFC 3339 relus au même texte).
- `Donation\LotMatcher`, `LotMatch` et `Allocation` : le compte exact en lots entiers, avec le moins de promesses, puis
  le plus possible pris aux plus anciennes ; une fenêtre glissante par reste fait coûter à chaque promesse la quantité,
  jamais les lots, et 2 octets par quantité et par promesse sont gardés pour revenir en arrière ; 200 promesses et
  10 000 unités au plus.
- `Donation\DonationDrive`, `NeedStatus` et `Receipt` : le statut d'un besoin et sa suggestion parmi les 200 premières
  promesses offertes, `accept()`, `acceptSuggested()`, et `receive()`, qui accorde les points une seule fois par
  `Points::grant()` sous `larp-economy.donation:<besoin>:<promesse>` et se rejoue après une coupure.
- `Event\CoinsMoved`, `Event\PledgeAccepted` et `Event\DonationReceived`, qui ne nomment que des identifiants.
- `Exception\LarpEconomyExceptionInterface`, `InvalidLarpEconomy`, `InsufficientCoins`, `CoinMovementConflict` et
  `DonationRefused` ; les refus de `tilttek/points` et de `phil/resource` enveloppés, `UnknownCurrency` laissée passer.
- Les cibles de fuzz `coin-system` et `pledge`, et le banc du plus grand appariement, d'un système lu et d'un montant
  découpé, de pièces frappées et payées, et d'une promesse relue.
- La documentation dans `doc/`, un fichier par sujet, indexée par le README.
- `CONTRIBUTING.md`, `SECURITY.md` et `CODE_OF_CONDUCT.md`.
