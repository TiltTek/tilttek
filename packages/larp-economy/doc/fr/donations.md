<!-- phil-dev source-sha256=cd40f2bf09113df63d69158e4a72a623553e7db64dfd72accac6a2f7adbe07b7 -->
# Dons

La campagne demande des objets aux joueurs — six rubans rouges pour une bannière, quarante bougies pour un rituel — et
accorde des points de personnage pour chaque unité reçue. L'application garde les besoins et les promesses ;
`DonationDrive` les lit, rend les nouvelles et accorde les points.

## Besoins et promesses

```php
$need = new Need('ribbons', 'Red ribbons for the banner', 6, 2);     // 6 units, 2 points each, default currency
$pledge = new Pledge('p-81f2', 'ribbons', $character, 4, 1, false, $clock->now());   // one bag of four
```

- Un besoin demande 1 à 10 000 unités et accorde 0 à 1 000 000 points par unité, dans une monnaie de `tilttek/points`,
  celle par défaut quand il n'en nomme aucune. `close()` cesse d'accepter des promesses ; les objets déjà acceptés sont
  encore reçus.
- Une promesse offre 1 à 1 000 lots de 1 à 10 000 unités, en lots entiers seulement, ou divisible quand n'importe quel
  nombre d'unités peut être pris. Elle est offerte, puis acceptée pour des unités, puis reçue ; avant sa réception, le
  joueur peut la retirer et l'équipe la décliner.
- Les identifiants comptent 1 à 64 lettres minuscules, chiffres, `_`, `.` ou `-`, sans deux-points.
- `toArray()` et `fromArray()` écrivent et lisent les deux ; le moment de l'offre d'une promesse est RFC 3339, relu au
  même texte, et la lecture de la promesse passe au fuzzing.

## Appariements exacts

`LotMatcher::match($quantity, ...$pledges)` trouve les promesses qui font exactement une quantité, en prenant des lots
entiers à chacune, ou n'importe quel nombre d'unités à une promesse divisible. Six rubans d'un sachet de quatre et de
deux sachets de trois sont les deux sachets de trois ; un sachet de trois retiré, six ne se font plus, même si sept
sont offerts.

Parmi les comptes exacts, il prend au moins de promesses, puis le plus possible à la plus ancienne, puis à la suivante ;
les promesses d'un même moment sont rangées par identifiant. Il lit 200 promesses et 10 000 unités au plus : le plus
grand appariement coûte une fraction de seconde et quelques mégaoctets.

## La collecte

```php
$status = $drive->status($need, $pledges);          // promised, received, remaining, isOpen(), suggestion
$accepted = $drive->acceptSuggested($need, $pledges);  // the pledges of the suggestion, accepted
$pledge = $drive->accept($need, $pledges, $pledge);    // as many units as fit, or the units given
$receipt = $drive->receive($need, $pledge);            // received, points granted once
```

- `status()` compte les unités des promesses acceptées et reçues ; tant que le besoin est ouvert, sa suggestion apparie
  ce qui reste parmi les 200 premières promesses offertes, les plus anciennes d'abord.
- `accept()` prend les unités données, ou autant qu'il en tient dans ce qui reste — en lots entiers sauf si la
  promesse est divisible —, et refuse un besoin fermé ou rempli, une promesse qui n'est plus offerte, ou des unités qui
  ne tiennent pas.
- `receive()` accorde au donateur les unités fois les points par unité par `Points::grant()`, depuis la source
  `larp-economy.donations`, sous la clé `larp-economy.donation:<besoin>:<promesse>`. Rejoué sur la promesse acceptée
  ou reçue après une coupure, il n'accorde rien de plus : le reçu le dit avec `new` à faux.
- `PledgeAccepted` est réparti pour chaque promesse acceptée ; `DonationReceived` à chaque appel de `receive()`, au
  moins une fois : un appel rejoué le répartit de nouveau alors que les points restent accordés une fois.
