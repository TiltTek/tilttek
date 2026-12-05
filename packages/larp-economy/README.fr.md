<!-- phil-dev source-sha256=e09b0fb656680542a602f0766fc7a51d97e21ef5649664e608d5c7e86af986f9 -->
# tilttek/larp-economy

**Tenir les pièces d'un GN dans un grand livre en partie double où chaque pièce se retrace, et récompenser en points de
personnage les objets que les joueurs apportent.**

tilttek/larp-economy est une bibliothèque PHP simple sur `tilttek/points`. Les pièces du jeu vivent dans une monnaie du
grand livre de `tilttek/points`, où chaque mouvement a une source et une destination : l'hôtel des monnaies les frappe,
elles passent d'un personnage à un marchand, à la banque ou au coffre d'une guilde, et ne quittent le jeu que par le
puits — une taxe, une amende. La campagne demande aussi des objets aux joueurs — six rubans, quarante bougies — et
accorde des points de personnage pour chaque unité reçue.

- **Une unité de base entière, affichée en pièces** : 1 à 10 pièces — or, argent, cuivre —, chacune multiple entier de
  la suivante, pour que chaque montant se lise d'une seule façon, au moins de pièces. Le système de pièces se lit de
  valeurs simples, et sa lecture passe au fuzzing.
- **Chaque pièce retracée** : frappée, payée et retirée sous une clé ; un appel rejoué ne déplace rien, une clé reprise
  pour un autre mouvement est un conflit nommé, et une bourse ne passe jamais sous zéro, vérifiée et écrite d'un seul
  pas.
- **Un audit** : ce qui a été frappé moins ce qui a été retiré est en circulation ; les bourses listées s'y comparent.
- **Des dons au compte exact** : un besoin demande une quantité exacte ; les promesses viennent en lots entiers — un
  sachet de quatre — ou divisibles ; l'apparieur trouve les promesses qui font exactement le reste, avec le moins de
  promesses, les plus anciennes d'abord.
- **Des points accordés une fois** : une promesse reçue accorde à son donateur les points de ses unités par
  `Points::grant()` sous une clé du besoin et de la promesse, et un appel rejoué après une coupure n'accorde rien de
  plus.
- **Jamais d'argent réel** : les pièces du jeu ne s'achètent, ne se vendent ni ne s'échangent contre de l'argent.
- **Sûr en worker** : valeurs immuables, services sans état, événements qui ne nomment que des identifiants.

## État

| Partie | État |
|---|---|
| `CoinSystem`, `Denomination`, `Coins` et leur forme en valeurs simples | Implémentés et testés, passés au fuzzing |
| `Holder` : personnages et détenteurs joués par le jeu | Implémenté et testé |
| `Economy` : frappe, paiement, retrait, solde, bourse, relevé, circulation, audit | Implémenté et testé |
| `Need`, `Pledge`, `PledgeState` et leurs formes stockées | Implémentés et testés, la promesse passée au fuzzing |
| `LotMatcher`, `LotMatch`, `Allocation` | Implémentés et testés contre une recherche exhaustive |
| `DonationDrive` : statut, acceptation, acceptation de la suggestion, réception | Implémenté et testé |
| Événements `CoinsMoved`, `PledgeAccepted`, `DonationReceived` | Implémentés et testés |
| Le bundle : configuration, tables, écrans, effacement | Prévu, dans `larp-economy-bundle` |

## Documentation

| Document | Ce qu'il couvre |
|---|---|
| [Installation](doc/fr/installation.md) | Prérequis, installation et câblage. |
| [Pièces](doc/fr/coins.md) | Le système de pièces, les bourses, la frappe, le paiement, le retrait, les relevés et l'audit. |
| [Dons](doc/fr/donations.md) | Besoins, promesses, appariements exacts, acceptation et réception, points accordés une fois. |
| [Points d'extension](doc/fr/extension-points.md) | Ce qu'une application peut remplacer ou ajouter, et ce qui est stable. |
| [Exceptions](doc/fr/exceptions.md) | Les exceptions et leurs messages. |
| [Tests](doc/fr/testing.md) | Les tests, les cibles de fuzzing et le banc d'essai. |
| [Référence](doc/fr/reference.md) | Chaque type public, avec son rôle. |

## Démarrage rapide

```sh
composer require tilttek/larp-economy
```

```php
use Tilttek\LarpEconomy\CoinSystem;
use Tilttek\LarpEconomy\Economy;
use Tilttek\LarpEconomy\Holder;

$system = CoinSystem::fromArray(['currency' => 'crowns', 'coins' => ['gold' => 100, 'silver' => 10, 'copper' => 1]]);
$economy = new Economy($ledger, $clock, $dispatcher, $system);   // the Ledger of tilttek/points

$aria = Holder::character($characterReference);
$merchant = Holder::npc('merchant');

$economy->mint($aria, 1237, 'game-12/start/aria');              // struck once, whatever the retries
$economy->pay($aria, $merchant, 30, 'game-12/sale/81f2');      // refused if the purse does not hold it
$economy->purse($aria)->toArray();                             // ['gold' => 12, 'silver' => 0, 'copper' => 7]
$economy->audit($aria, $merchant)->isBalanced();               // true: every coin is in a purse listed
```

## Prérequis

PHP 8.5 ou plus récent ; `tilttek/points` pour le grand livre et les points, `phil/resource` pour les personnages,
`psr/clock` et `psr/event-dispatcher`.

## Contribuer

Les contributions sont les bienvenues sur le monodépôt de PHIL : lisez le [guide de contribution](CONTRIBUTING.md) et
le [code de conduite](CODE_OF_CONDUCT.md), en anglais. Signalez une vulnérabilité en privé, comme l'explique la
[politique de sécurité](SECURITY.md), jamais dans un ticket public.

## Licence

MIT, © Philippe Gamache, doing business as Le Gnome Archiviste; a Tilttek project. Voir [LICENSE](LICENSE).
