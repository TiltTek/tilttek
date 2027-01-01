<!-- phil-dev source-sha256=1fa8f622ccdf813d58810332e76573fd25205282a8c48902a9df1a890946a072 -->
# Dépenser et donner

Chaque opération prend la clé que lui donne l'application ; le même appel fait deux fois ne déplace les points qu'une
fois.

## Attributions et révocations

```php
$points->grant($member, 100, 'contest:2026-spring:44', source: 'contest:2026-spring');
$points->revoke($member, 20, 'fix:2026-11-07:44');
```

Une attribution émet des points à partir du compte d'émission d'une source (`manual` par défaut) ; une révocation les y
renvoie. Une révocation est une correction, pas un échange : elle est écrite telle quelle, même quand le solde passe
sous zéro.

### Un prix dont le gagnant a changé

Un tournoi corrigé après la remise de ses prix a un nouveau podium, et l'attribution du nouveau gagnant ne reprend rien
à l'ancien : les deux ont le prix. Nommez le podium dans la clé, dites à l'organisateur qui a perdu sa place, et ne
révoquez qu'une fois sa décision prise :

```php
$points->grant($winner, 100, 'prize:'.$event->key().':1', source: 'cup');            // le même podium ne le donne qu'une fois
$points->revoke($formerWinner, 100, 'prize-taken-back:'.$correction, source: 'cup');  // la décision de l'organisateur
```

Des points déjà dépensés laissent l'ancien gagnant en dette, comme toute révocation. Pour l'éviter, retenez le prix par
`hold()`, ou ne l'attribuez qu'une fois le résultat définitif.

## Remises à zéro

```php
$points->reset($member, 'reset:2026-12-11:44');            // the default currency
$points->reset($member, 'reset:2026-12-11:45', 'stars');
```

Une remise à zéro ramène le solde disponible à zéro, à la demande du membre (un nouveau départ, une saison
personnelle), sans rien effacer : un mouvement du genre `Reset` rend ce qui reste au compte d'émission `reset`, ou en
efface une dette. Les crédits dus expirent d'abord ; les points retenus restent dans leur retenue, et reviennent quand
elle est libérée. La même clé retourne la même écriture ; la remise à zéro d'un solde déjà nul n'écrit rien et retourne
null. Une reconstruction garde la remise à zéro telle qu'elle a été écrite, comme tout mouvement que l'application
décide.

## Dépenses et remboursements

```php
$points->spend($member, 300, 'order:2026-0193:redeem', 'order:2026-0193');
$points->refund('order:2026-0193:redeem');
```

Une dépense déplace des points vers un compte de récompense nommé par ce qu'ils paient. **Elle ne rend jamais un solde
négatif** : les crédits du membre qui doivent expirer expirent d'abord, puis le solde est vérifié et le mouvement écrit
en une seule étape, où aucun autre processus ne peut s'intercaler. Un solde qui ne couvre pas le montant lève
`InsufficientPoints`.

Un remboursement rend les points d'une dépense, une seule fois, sous forme d'un nouveau crédit dont la durée de vie
commence au remboursement.

## Retenues

```php
$points->hold($member, 50, 'challenge:12:prize');           // disponible 120 → 70, retenu 50, total 120
$points->payOut('challenge:12:prize', $winner, 30, 'challenge:12:prize:winner');
$points->release('challenge:12:prize');                     // les 20 restants reviennent au membre
// ou, pour une récompense livrée :
$points->capture('reservation:7', 'reward:12');
```

Une retenue met des points de côté — une réservation qui attend sa livraison, un prix ou une prime en séquestre —
jusqu'à son règlement. Elle est vérifiée comme une dépense, et les points quittent le **solde disponible**,
`balance()`, sur lequel chaque dépense, transfert et retenue est vérifié ; ils restent dans le **solde total**,
`total()`, et `held()` les compte.

La retenue se règle par des mouvements ultérieurs, sans jamais réécrire le premier :

- `capture()` dépense ce qui en reste vers un compte de récompense ;
- `payOut()` en verse une part à un membre, sous une clé propre, refusée par `InsufficientPoints` au-delà du reste ;
- `release()` rend le reste au membre, dans les lots d'où il venait : les points libérés gardent la durée de vie de
  leurs crédits, et une retenue ne les renouvelle jamais.

`heldUnder()` lit ce qui reste d'une retenue. Capturer ou libérer de nouveau rend la même écriture, et null une fois
qu'il ne reste rien. Une clé qui ne nomme aucune retenue lève `UnknownMovement`. Une retenue n'a pas d'échéance
propre : l'application la libère quand sa réservation ou son défi prend fin.

## Transferts

```php
$points->transfer($giver, $receiver, 10, 'gift:2026-11-07:44:12');
```

Un transfert d'un membre à un autre, quand l'application le permet, est vérifié comme une dépense. La bibliothèque ne
décide pas qui peut donner à qui, ni combien : l'application le décide, avant de l'appeler.

## Devises

Chaque opération prend le code d'une devise, celle par défaut quand aucune n'est nommée ; un code inconnu lève
`UnknownCurrency`. Les points d'une devise ne deviennent jamais des points d'une autre.
