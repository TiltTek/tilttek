<!-- phil-dev source-sha256=df777ba7d0d44c0fb6c36f2644e62faaadb3241734c4a52f07fa549096280393 -->
# Référence

Chaque type public du paquet, avec son rôle.

| Type | Rôle |
|---|---|
| `CoinSystem` | Les pièces d'un jeu sur une unité de base : découpage, valeur, valeurs simples. |
| `Denomination` | Une pièce : un code et sa valeur en unités de base. |
| `Coins` | Une poignée de pièces, comptées par code. |
| `Holder` | Qui détient une bourse : un personnage ou un détenteur joué par le jeu. |
| `Economy` | Frappe, paiement, retrait, solde, bourse, relevé, circulation, audit. |
| `CoinMovement` | Un mouvement de pièces écrit, ou trouvé sous sa clé. |
| `CoinMove` | Une ligne du relevé d'une bourse. |
| `Circulation` | Ce qui a été frappé, ce qui a été retiré, ce qui reste. |
| `Audit` | Les bourses listées comparées à la circulation. |
| `Donation\Need` | Un objet demandé : une quantité exacte et des points par unité. |
| `Donation\Pledge` | Ce qu'un joueur offre pour un besoin, en lots. |
| `Donation\PledgeState` | Offerte, acceptée, reçue, retirée, déclinée. |
| `Donation\LotMatcher` | Trouve les promesses qui font exactement une quantité. |
| `Donation\LotMatch` | Les promesses d'un appariement et ce qui est pris à chacune. |
| `Donation\Allocation` | Les unités qu'un appariement prend à une promesse. |
| `Donation\DonationDrive` | Statut, acceptation, acceptation de la suggestion, réception. |
| `Donation\NeedStatus` | Promis, reçu, reste, ouvert, suggestion. |
| `Donation\Receipt` | Une promesse reçue et les points accordés. |
| `Event\CoinsMoved` | Des pièces ont été frappées, payées ou retirées. |
| `Event\PledgeAccepted` | Une promesse a été acceptée pour un besoin. |
| `Event\DonationReceived` | Les objets d'une promesse ont été reçus. |
| `Exception\LarpEconomyExceptionInterface` | Chaque exception de la bibliothèque. |
| `Exception\InvalidLarpEconomy` | Une valeur hors de sa forme ou de ses bornes. |
| `Exception\InsufficientCoins` | Une bourse trop petite. |
| `Exception\CoinMovementConflict` | Une clé écrite pour un autre mouvement. |
| `Exception\DonationRefused` | Un pas de la collecte non permis. |
