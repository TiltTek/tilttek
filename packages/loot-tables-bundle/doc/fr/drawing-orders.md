<!-- phil-dev source-sha256=d10d4647e49588eb57be363a335016753c910e1cf12cd7b8c051e724bdbdcfd2 -->
# Tirer les commandes

## Les tireurs des options

Un catalogue du noyau du commerce déclare les options de chaque produit ; une option tirée après le paiement nomme son
tireur. Le bundle tire deux genres d'options :

| Tireur | Sur | Tire |
|---|---|---|
| `loot-box:<key>` | une option de tirage : `OptionDefinition::draw('loot', 'Loot', Drawers::box('starter'))` | la boîte de cette clé dans le catalogue ; le produit déclare ses tables par elle |
| `loot-text` | une option de texte tirée parmi ses entrées : `OptionDefinition::text(…, drawer: Drawers::TEXT)` | une des entrées de l'option, avec un dé d'autant de faces |

Une boîte que le catalogue ne contient pas n'est pas prise en charge : le noyau du commerce refuse alors les tirages de
la commande avec son `DrawRefused` plutôt que de ne rien tirer.

## Engagé au moment de la commande

Quand le workflow de commande du noyau du commerce prend sa transition `place`, `CommitOnPlace` écoute
`workflow.phil_commerce_order.completed.place` et appelle `LootCommitments::commit()` : les engagements existent avant
qu'on demande à l'acheteur de payer, sans que l'application ait rien à appeler.

```php
$lifecycle->place($order, $clock->now()); // the draws of the order are committed here
```

- Un tirage par unité de chaque option qui reste à tirer ici : un germe de 32 octets tiré par `SecureSeeds` de
  `Random\Engine\Secure`, le générateur cryptographique du système d'exploitation, gardé secret, et son engagement
  envers la boîte, `PendingDraw::commitmentTo()` : il lie le germe et chaque table, entrée, nom, image et emplacement de
  la boîte telle qu'elle est au moment de la commande. Son identifiant est dérivé de la commande, de la ligne, de
  l'option et de l'unité.
- Un texte garde les entrées de son option telles qu'elles sont à ce moment, pour qu'une liste modifiée plus tard ne
  change pas ce qui a été engagé. Une option de texte dont un dé ne peut pas tirer les entrées (moins de deux) est
  refusée avec `LootDrawRefused`, et la transition avec elle.
- L'appeler de nouveau n'engage rien de plus : chaque unité garde son premier engagement, et les tirages sont
  retournés de nouveau.
- Avec le stockage Doctrine, chaque engagement est écrit dès qu'il est enregistré, avec tout ce que contient aussi le
  gestionnaire d'entités.

Avec `commit_on_place: false`, l'écouteur n'est pas enregistré, et l'application appelle elle-même
`LootCommitments::commit($order)`, une fois la commande passée et avant que l'acheteur ne paie :

```php
foreach ($commitments->commit($order) as $draw) {
    $draw->shownCommitment();   // shown to the buyer, on the order page and in the confirmation
}
```

## Le germe du serveur seul

Un tirage se lance à partir du germe du serveur seul, et rien n'est demandé au navigateur de l'acheteur. Les lancers
vérifiables de `tilttek/dice` prennent un germe client ; le bundle leur donne l'identifiant du tirage, qui est public et
fixé avant que le germe ne soit tiré, pour que quiconque détient la preuve relance les dés avec les mêmes entrées.

Le germe du serveur, engagé avant que la commande ne soit payée, suffit : l'engagement est montré avant le paiement,
donc le germe qu'il couvre, et avec lui chaque face que donneront les dés, est fixé avant que la boutique ne soit payée,
et le changer ensuite brise la preuve. Demander à l'acheteur un germe bien à lui ajouterait une étape sur sa page, un
script qui doit s'exécuter dans son navigateur et une valeur à garder pour chaque unité ; le bundle se passe de cette
dépendance au navigateur.

Ce que la preuve montre, c'est que le tirage a été fixé avant le paiement et non changé après. Elle ne montre pas que la
boutique n'aurait pas pu tirer plusieurs germes avant de s'engager sur l'un d'eux : le bundle en tire exactement un par
unité, du générateur cryptographique, quand la commande est passée.

## Tiré une fois la commande payée

Une fois les paiements de la commande `Paid`, l'application appelle `OptionDraws::draw()` du noyau du commerce, qui
interroge `LootOptionDrawer` pour chaque unité :

- l'unité est révélée à partir de son germe engagé par les lancers vérifiables de `tilttek/dice`, une seule fois ;
  redemandée, elle donne le même tirage, sans lancer ;
- la boîte d'où elle est révélée doit être celle dont l'engagement a été montré : le `box_commitment` de la preuve est
  comparé à celui qui est gardé, et une boîte changée depuis la commande (une entrée renommée, échangée ou ajoutée, une
  table remplacée) n'est pas tirée, pour qu'on ne tire jamais à l'acheteur une boîte qu'on ne lui a pas montrée : un
  nouvel engagement est offert, comme le décrit la section suivante ;
- la ligne de commande garde, pour une boîte, son `DrawText` (`3-6: Gold ring, Bare head`), et pour un texte, le texte
  lui-même ;
- le tirage garde ses faces et sa preuve, qui publie le germe une seule fois, pour que n'importe qui puisse relancer le
  tirage, comme l'expliquent [les résultats](results.md).

Une unité jamais engagée est refusée avec `LootDrawRefused`, pour qu'aucun tirage ne se fasse sans un engagement montré
d'abord. Avec `require_commitment: false`, elle est engagée et révélée d'un coup : toujours vérifiable, mais son
engagement n'a jamais été montré avant le paiement.

Personne ne voit un tirage avant le paiement : le germe reste dans le stockage jusqu'à ce que la commande soit payée, et
les dés ne sont lancés qu'alors.

## Une boîte changée avant le tirage

Quand la boîte d'une unité a changé entre la commande et le paiement, `LootOptionDrawer` offre à l'acheteur un nouvel
engagement, le garde, et refuse le tirage avec `LootDrawRefused`, l'unité restant à tirer :

- le nouvel engagement vient d'un nouveau germe, jamais du premier : la boutique connaissait le premier germe quand la
  boîte a changé, et aurait pu changer la boîte pour qu'elle lui convienne ;
- il lie ce germe à la boîte telle qu'elle est, `PendingDraw::commitmentTo()`, et le composant
  `TilttekLootTables:Commitments` le montre à côté du premier, avec un badge qui demande la réponse de l'acheteur ;
- tant que l'acheteur n'a pas répondu, chaque tirage de la commande est refusé avec `LootDrawRefused::awaitsAnswer()`,
  et l'offre est gardée.

La page qui montre la commande recueille la réponse (elle décide qui peut la donner) et appelle `LootReengagements` :

```php
$reengagements->awaiting($order->number);           // the draws whose new commitment awaits an answer
$reengagements->accept($drawId);                    // drawn under the new commitment, at the next draw
$refund = $reengagements->refuse($drawId, $userId); // never drawn; the unit's share refunded
```

- **Accepté**, l'unité est tirée du nouveau germe dans la boîte telle qu'elle est la prochaine fois que le noyau du
  commerce tire la commande ; sa preuve donne le nouvel engagement, celui que le composant montre dès lors, et le
  premier reste montré comme l'engagement de la commande.
- **Refusé**, l'unité n'est jamais tirée : la ligne de commande garde `LootDraw::REFUSED`, et `Refunds::grant()` du
  noyau du commerce accorde la part de l'unité (le sous-total de sa ligne et ses propres ajustements, options,
  promotions et taxes ajoutées, partagés entre ses unités) à partir d'un paiement terminé de la commande auquel il en
  reste assez. Un frais sur toute la commande, comme la livraison, n'est pas partagé. L'application valide le
  remboursement et le refus ensemble. Le remboursement est alors seulement accordé, et aucun argent n'est parti : quand
  `Refunds::isSingleStep()` est vrai, appelez `SingleStepRefunds::finish($refund->id, $userId, $now)` après cette
  validation, hors de toute transaction ; sinon, il est exécuté plus tard, comme tout remboursement.

De deux réponses données en même temps (un double clic, deux onglets), seule la première enregistrée compte : l'autre
lance `LootDrawRefused::changedMeanwhile()`. Donnez la réponse dans `EntityManagerInterface::wrapInTransaction()`, qu'un
remboursement exige : celui du second refus est alors annulé avec lui.

Une boîte changée de nouveau après qu'un nouvel engagement a été accepté, et avant le tirage, est offerte encore une
fois. Les tirages engagés avant la 0.2.0-alpha, qu'aucun engagement envers une boîte ne lie, sont tirés de la boîte
telle qu'elle est, comme avant.
