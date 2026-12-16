<!-- phil-dev source-sha256=691113f205b5ac96d0c6b46161d7431bed0fbb49d955095eb7b2b5d9db81c09c -->
# Gagner des points

## Règles de gain

Une `EarningRule` donne des points pour les activités qu'elle lit :

```php
use Tilttek\Points\Rule\Cap;
use Tilttek\Points\Rule\EarningRule;
use Tilttek\Points\Rule\Period;

new EarningRule('games', ['game.played'], 10, cap: new Cap(50, Period::Week));
new EarningRule('orders', ['order.paid'], 1);                                    // one point per unit of quantity
new EarningRule('first-order', ['order.paid'], 100, cap: new Cap(100, Period::Ever), perQuantity: false);
new EarningRule('campaigns', ['game.*'], 2, 'stars', context: ['system' => 'dnd5e']);
```

- **Les verbes** sont des motifs de `tilttek/activity` : `game.played`, `game.*`, `*`. Une règle en lit au moins un.
- **Les points** vont de 1 à 1 000 000, multipliés par la quantité de l'activité, sauf si `perQuantity` est faux.
- **La devise** est celle par défaut quand aucune n'est nommée ; `PointsProjection` refuse une règle dans une devise
  qu'elle ne connaît pas.
- **Le plafond** limite ce que la règle donne à un membre sur une période : un jour, une semaine ISO à partir du lundi,
  un mois ou une année civile (comptés dans le fuseau horaire des `Rules`), ou pour toujours. Une activité qui
  dépasserait le plafond rapporte ce qui reste, et plus rien une fois le plafond atteint. Une période passée reste
  close : une activité que le journal a écrite plus de cinq minutes après la fin de la période où elle est datée ne
  rapporte rien du plafond, pour qu'un client ne puisse pas reculer son geste à un jour dont il n'a pas usé le
  plafond. Le `$lateness` de `PointsProjection` règle cette marge ; un retrait n'y est pas soumis.
- **Les conditions de contexte** doivent toutes se trouver dans le contexte de l'activité, avec la même valeur et le
  même type.

### Règles de retrait

Une règle déclarée avec `deducts: true` retire ses points au lieu de les donner, pour un geste que le site nomme : un
message retiré par la modération, un signalement retenu :

```php
new EarningRule('removed', ['post.removed'], 5, deducts: true, cap: new Cap(20, Period::Week));
```

Le mouvement `#deduct:<rule>:<activity key>`, du genre `Deducted`, va du membre au compte d'émission de la règle. Son
plafond borne ce que la règle retire sur la période. Comme une annulation, un retrait est écrit tel quel, même quand le
solde passe sous zéro : les points gagnés ensuite paient d'abord la dette, et une dépense, un transfert ou une retenue
est refusé tant que le solde ne la couvre pas. L'annulation de l'activité rend les points, et une reconstruction
recalcule les retraits avec les autres mouvements dérivés.

`Rules` contient les règles d'une application, par nom unique, et le fuseau horaire de leurs périodes ;
`Rules::fromArray()` les construit à partir d'une configuration :

```php
Rules::fromArray([
    'games' => ['verbs' => ['game.played'], 'points' => 10, 'cap' => ['amount' => 50, 'period' => 'week']],
    'orders' => ['verbs' => ['order.paid'], 'points' => 1, 'currency' => 'stars', 'per_quantity' => true, 'context' => ['online' => true]],
    'removed' => ['verbs' => ['post.removed'], 'points' => 5, 'deducts' => true],
], 'America/Toronto');
```

## La projection

`PointsProjection` est une projection de `tilttek/activity` : le `Projector` lui remet les entrées du journal que lisent
ses règles, et elle écrit les mouvements.

- **Une activité enregistrée** rapporte, pour chaque règle qui la récompense, un mouvement
  `#earn:<rule>:<activity key>` du compte d'émission de la règle vers le membre, daté au moment de l'activité. Une
  entrée remise deux fois ne rapporte qu'une fois.
- **Une activité annulée** renverse chaque gain qu'elle a causé par un mouvement `#reverse:<earning key>`, daté lui
  aussi au moment de l'activité, pour que le renversement libère le plafond de la période où l'activité a compté.

```php
$projector = new Projector($activityLog, $checkpoints);
$projector->catchUp($projection);            // by a scheduled task
new LiveProjections($projector, new Projections([$projection]));   // or as each entry is written
```

## Ce qu'un membre a gagné

`Points::earned($member, ['quest', 'comment'])` additionne ce que le membre a gagné de ces sources — les noms des
règles de gain, ou des attributions à la main qui comptent —, net de ce qui a été annulé ou retenu, dépensé ou non. Un
transfert reçu d'un autre membre, un remboursement et une remise à zéro ne comptent jamais : c'est le jalon que lit un
badge ouvert par des points gagnés, jamais des points achetés.

## Quand une règle change

Le journal d'activité n'est jamais réécrit ; les points qui en sont tirés sont recalculés à partir de lui :

```php
$projector->rebuild($projection, new DateTimeImmutable('2026-11-01'));
```

La projection oublie d'abord les mouvements dérivés (gagnés, renversés, expirés) dont le moment est à la date ou après
(tous, sans date), puis le journal de cette période est rejoué selon les nouvelles règles. Les mouvements décidés sont
gardés : une dépense faite avec des points qu'une règle ne donne plus reste, et le solde peut alors passer sous zéro,
comme après une annulation. L'expiration est recalculée par le prochain `expire()`.
