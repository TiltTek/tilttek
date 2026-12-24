<!-- phil-dev source-sha256=4287ac8a4a08460e22eab27d308ca4f145b835bfa6715d2e233623bc3a8bc45a -->
# Effacement

```php
$erasure = $points->erase($member);
$erasure->deleted;   // movements between the member and the ledger's own accounts
$erasure->detached;  // transfers with other members and payouts from their holds, kept
```

Effacer un membre supprime chaque mouvement entre le compte du membre et les comptes propres au registre : gains,
attributions, dépenses, expirations. Un transfert entre le membre et un autre membre est gardé, avec `erased:member`
écrit à la place du membre effacé : les points de l'autre membre ne changent pas.

Un versement que le membre a reçu de la [retenue](spending.md#retenues) d'une autre personne est gardé de la même
façon, sans sa cause : la retenue a versé ces points, et supprimer le versement les lui rendrait. Tout ce qui est entre
le membre et ses propres retenues est supprimé : les retenues, ce qui en a été libéré et ce qu'elles lui ont versé à
lui-même.

Les clés des mouvements restent telles que l'application les a construites. Construisez-les à partir d'identifiants
qui ne disent rien du membre (un numéro de commande, un numéro de partie) plutôt qu'à partir d'un nom ou d'une adresse
de courriel.

## Retenues abîmées avant la 0.4.2

Avant la 0.4.2, effacer un membre supprimait les versements qu'il avait reçus de retenues. Les points versés revenaient
dans la retenue, et `release()` a pu les rendre au payeur depuis. Le registre ne peut pas distinguer une telle retenue
d'une retenue qui n'a jamais versé, et ne répare rien de lui-même : contrôlez chaque retenue qui a payé un membre effacé
depuis, avec ce que l'application a elle-même noté du défi ou de la prime.

1. Lisez ce qui reste de la retenue par `heldUnder()`, et comparez-le au montant retenu moins les versements que
   l'application a notés. Ce qui reste au-delà est le versement manquant.
2. Si la retenue n'est pas libérée, réécrivez le versement manquant vers une référence qui ne représente personne, avant
   toute libération :

   ```php
   $nobody = ResourceReference::of('system', 'erased-payouts');
   $points->payOut('bounty:3', $nobody, 20, 'repair:bounty:3');
   ```

3. Si la retenue a été libérée, le payeur a aussi reçu les points manquants. `revoke()` les reprend, même sous zéro : le
   faire ou non est la décision de l'application.

## Le journal d'activité

Le journal d'activité est effacé par `tilttek/activity` ; les points qui en sont tirés sont effacés ici. Une
application Symfony obtient les deux par les modules de leurs bundles pour `phil/privacy-bundle`.
