<!-- phil-dev source-sha256=c55eca3b47fb33803b91b0ff4caf7f5e7dc62fc61d857c3b043dc4e60ec51736 -->
# Badges contre des points, et badges des premiers membres

## Contre des points gagnés

Un badge peut s'ouvrir contre des points que le membre a gagnés, jamais achetés : un prix dans une monnaie de
l'application, ouvert par un geste du membre ou dès qu'il en a gagné assez.

```php
$catalog = Catalog::fromArray([
    'patron' => ['price' => ['amount' => 500], 'criterion' => ['manual' => true]],
    'veteran' => ['price' => ['amount' => 1000, 'unlock' => 'automatic', 'currency' => 'points'], 'criterion' => ['manual' => true]],
]);

$unlocks = new Unlocks($badges, $wallet);
$unlocks->unlock($member, 'patron');  // dépense 500 points et décerne le badge
$unlocks->sweep($member);             // décerne chaque badge automatique qu'atteignent les points gagnés
```

- **Par un geste** (`gesture`, par défaut) : `unlock()` dépense les points par le portefeuille, sous la clé
  `badge:<code>:<membre>`, puis décerne le badge à la main, avec la cause `points:<montant>`. Une reprise ne dépense
  rien deux fois ; un badge déjà détenu ne coûte rien de plus. Sans les points, `NotEarned` est levée et rien n'est
  décerné.
- **Automatiquement** (`automatic`) : `sweep()`, que l'application appelle quand le membre gagne des points, décerne
  chaque badge de ce genre dont les points gagnés atteignent le prix. Ces points ne sont pas dépensés : le badge marque
  un jalon.

Un badge à prix n'est pas répétable. L'application donne un `Contract\Wallet` : avec `tilttek/points`, `earned()` lit
`Points::earned()` sur les règles de gain qui comptent, et `spend()` appelle `Points::spend()` et répond faux sur
`InsufficientPoints`. Ni les transferts reçus d'autres membres ni les remboursements ne comptent comme gagnés.

Quand le badge a aussi une limite, la place est prise d'abord, et rendue si les points manquent. Un processus arrêté
entre les deux laisse le badge sans la dépense, jamais l'inverse.

## Pour les premiers membres

Une limite réserve un badge à ses premiers membres — les cent fondateurs d'un site, annoncés comme tels. Le site
choisit d'en avoir ou non : un badge n'a pas de limite sauf si le catalogue lui en donne une.

```php
'founder' => ['limit' => 100, 'criterion' => ['manual' => true]],
```

Les détenteurs se comptent par `Contract\Holders`, donné à `Badges` et à `BadgeProjection`. Une fois la limite
atteinte, une attribution à la main lève `LimitReached`, et l'activité ne décerne plus le badge à personne d'autre ; un
membre qui le détient le garde, et un badge répétable s'obtient de nouveau. Sans les détenteurs, la projection ne
décerne un badge limité à personne, et `Badges` le refuse par une `InvalidBadge`. Deux attributions faites au même
moment peuvent voir toutes deux une dernière place : une limite tient à une attribution ou deux près.
