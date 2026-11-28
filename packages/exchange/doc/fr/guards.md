<!-- phil-dev source-sha256=742f1d2228d380615bc39ef9f9018cb0502c4cc96abf4088c137835b400d8d83 -->
# Gardes

Ce que les membres se donnent (transferts de points, échanges d'objets) passe par des `Guards`, une pour chacun :

| Garde | Règle | Refus |
|---|---|---|
| Échange avec soi-même | Un membre n'échange jamais avec lui-même ; toujours active. | `Refusal::SelfExchange` |
| Nouveaux comptes | Les deux membres ont adhéré au moins le délai avant maintenant. | `Refusal::NewMember` |
| Allocation | Ce qu'un membre donne sur une période reste dans la limite : des points pour les transferts, des offres pour les échanges. | `Refusal::AllowanceReached` |

```php
use Tilttek\Exchange\Allowance;
use Tilttek\Exchange\Guards;
use Tilttek\Points\Rule\Period;

$transferGuards = new Guards(new Allowance(500, Period::Week), 'P7D', 'America/Toronto', $memberSince);
$tradeGuards = new Guards(new Allowance(10, Period::Day), timezone: 'America/Toronto');
```

Les périodes sont celles des plafonds de gains de `tilttek/points` : un jour civil, une semaine ISO à partir du lundi,
un mois ou une année civils, ou depuis toujours, comptés dans le fuseau horaire des gardes. Les dates d'adhésion
viennent du `MemberSince` de l'application. Un membre qu'elle ne connaît pas est refusé tant qu'un délai est réglé, et
`NoMemberSince` ne connaît personne.

L'allocation est vérifiée selon ce que contiennent les stockages avant l'écriture de l'échange, pour refuser tôt, puis
de nouveau dans la transaction qui l'écrit, sous un verrou du membre : un transfert compte de nouveau une fois que le
registre détient le verrou de celui qui donne, et une offre une fois que l'`OfferStore` a verrouillé les offres du
proposant (`lockProposer()`). Deux échanges du même membre au même instant s'y exécutent l'un après l'autre, et le
second est refusé quand le premier a atteint l'allocation. Le verrou tient là où la transaction tient : le
`DbalTransaction` du bundle, sur une seule connexion, ou un seul processus avec `ImmediateTransaction` et les
stockages en mémoire. Le solde de points, lui, ne devient jamais négatif.
