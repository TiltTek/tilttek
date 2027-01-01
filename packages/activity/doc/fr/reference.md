<!-- phil-dev source-sha256=a36960425bb147bd97807f697071cb05aa1e16fe91a20b9f6cb1aa6503a7c3fd -->
# Référence

| Type | Rôle |
|---|---|
| `Journal` | L'entrée de l'activité des membres : enregistrer, annuler, trouver, lire, compter, effacer |
| `JournalObserver` | Averti de chaque nouvelle entrée |
| `Contract\ResumableObserver` | Un observateur qui garde un point de reprise, à qui une entrée enregistrée ou annulée de nouveau est remise |
| `Activity` | Un fait : membre, verbe, moment, objet, quantité, contexte, clé d'idempotence |
| `Verb`, `VerbPattern`, `Verbs` | Un verbe, un motif de verbes, les verbes déclarés et leurs règles |
| `VerbRule`, `Source` | Qui peut enregistrer un verbe, et les bornes de sa quantité |
| `Contract\OutOfPlay`, `OutOfPlayMembers` | Les membres qui ne prennent pas part au jeu |
| `IdempotencyKey` | Ce qui fait compter un geste une seule fois |
| `Context` | Quelques faits nommés sur un geste |
| `Entry`, `EntryKind` | Une ligne du journal, enregistrée ou annulée, à sa position |
| `Appended` | Une entrée, si cet appel l'a écrite, et si son membre est en jeu |
| `Filter` | Des activités par membre, verbes, objet et période |
| `Totals` | Un compte et une somme de quantités |
| `Erasure` | Ce que l'effacement d'un membre a supprimé et détaché |
| `Log\ActivityLog` | L'endroit où le journal est gardé |
| `Log\InMemoryActivityLog` | Le journal en mémoire |
| `Log\Reading` | Les bornes d'une lecture |
| `Projection\Projection` | Un lecteur qui tient son propre état |
| `Projection\ReplayedProjection` | Une projection avertie quand la relecture d'une reconstruction est finie |
| `Projection\Projector` | Rattrapage, reconstruction et retard d'une projection |
| `Projection\Checkpoints`, `InMemoryCheckpoints` | L'endroit où chaque projection s'est arrêtée |
| `Contract\ProjectionLock`, `Projection\NoProjectionLock` | Ce qui sépare deux exécutions d'une projection ; rien, par défaut |
| `Projection\Projections` | Les projections par nom |
| `Projection\LiveProjections` | L'observateur qui tient les projections à jour |
| `Exception\ActivityException` et ses six exceptions | [Exceptions](exceptions.md) |
