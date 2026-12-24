<!-- phil-dev source-sha256=140accca7e4e2f8bcbd1ecab65332980f803b27b40bfe87465ef59e6f06c80c0 -->
# Vie privée

Quand `phil/privacy-bundle` est installé, le bundle enregistre `PointsPrivacy` comme exportateur et comme effaceur,
module `tilttek_points`. Une personne concernée `44` représente le membre `member:44`, ou le type que nomme
`privacy.member_kind`.

- **L'exportation** énumère chaque mouvement du compte du membre, dans chaque devise, en valeurs simples : position,
  clé, genre, devise, débit, crédit, montant, le moment où il compte, quand il a été écrit, sa cause et le mouvement
  qu'il défait. Elle est lue `batch_size` mouvements à la fois.
- **L'effacement** supprime les mouvements entre le membre et les comptes propres au registre, écrit `erased:member` à
  la place du membre dans les transferts avec d'autres membres (dont les points ne changent pas), et supprime les
  lignes de verrou du membre. Un versement que le membre a reçu de la retenue d'une autre personne est gardé comme un
  transfert, sans sa cause. Le rapport indique `tilttek_points_movement` comme supprimée et ses colonnes `debit`,
  `credit` et `cause` comme caviardées.

L'activité du membre est exportée et effacée par le module propre à `tilttek/activity-bundle`. Construisez les clés des
mouvements à partir d'identifiants qui ne disent rien du membre : elles restent dans les transferts des autres membres.

## Retenues abîmées avant la 0.3.2

Avant la 0.3.2, effacer un membre supprimait les versements qu'il avait reçus de retenues, dont les points revenaient
dans la retenue. Le bundle ne les répare pas : le registre seul ne peut pas dire quelles retenues ont versé. Cette
requête énumère chaque retenue avec ce qui en a été réglé, par un versement ou une capture, et ce qui a été libéré :

```sql
SELECT h.movement_key, h.currency, h.debit AS payer, h.amount AS held,
       COALESCE(SUM(CASE WHEN m.kind = 'captured' THEN m.amount ELSE 0 END), 0) AS settled,
       COALESCE(SUM(CASE WHEN m.kind = 'released' THEN m.amount ELSE 0 END), 0) AS released
FROM tilttek_points_movement h
LEFT JOIN tilttek_points_movement m ON m.debit = h.credit AND m.currency = h.currency
WHERE h.kind = 'held'
GROUP BY h.movement_key, h.currency, h.debit, h.amount
ORDER BY h.movement_key;
```

Comparez `settled` à ce que l'application a noté pour chaque défi ou chaque prime : un montant plus bas est un versement
supprimé. Les étapes pour corriger la retenue sont dans la
[page sur l'effacement de `tilttek/points`](https://github.com/tilttek/points/blob/main/doc/fr/erasure.md).
