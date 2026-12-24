<!-- phil-dev source-sha256=47be7e42b10007619bd440e567f666b8d67ed2d8e594303194f18e68077f696f -->
# Écrire un stockage

`TableSafety` garde ses données par quatre contrats, sous `Tilttek\TableSafety\Contract`. La bibliothèque fournit un
stockage en mémoire de chacun, pour les tests ; `tilttek/table-safety-bundle` fournit un stockage Doctrine DBAL de
chacun.

| Contrat | Garde | Stockage en mémoire |
|---|---|---|
| `TableStore` | les `TableSettings` de chaque table | `InMemoryTableStore` |
| `ParticipationStore` | la `Participation` de chaque participant à chaque table | `InMemoryParticipationStore` |
| `SignalStore` | les `Signal` de chaque table | `InMemorySignalStore` |
| `FeedbackStore` | le `Feedback` de chaque participant pour chaque séance | `InMemoryFeedbackStore` |

Ce que fait chaque implémentation :

- `save()` remplace l'enregistrement de la même table et du même participant — et de la même séance, pour les étoiles et
  les souhaits.
- Un `ParticipationStore` garde `Participation::$firstAnsweredAt` et `$updatedAt` tels qu'on les lui donne et les rend
  tous deux : les sommaires montrés aux gens prennent les participations dans l'ordre de leur première réponse.
- `ofTable()` et `ofSession()` listent les enregistrements dans un ordre qui ne dit pas qui a répondu en premier, comme
  l'ordre des références des participants.
- Un `FeedbackStore` garde `Feedback::$firstGivenAt` et `$givenAt` tels qu'on les lui donne et les rend tous deux : le
  sommaire prend les participants dans l'ordre de leurs premières étoiles ou premiers souhaits.
- `SignalStore::recent()` liste les signaux dans l'ordre où ils ont été levés, les derniers dans la limite, ou ceux qui
  ont été levés strictement après un moment ; deux signaux de la même seconde gardent leur ordre. Avec un auditoire, il
  écarte les signaux de l'autre avant la limite, dans sa requête, pour qu'ils ne chassent jamais un de ceux de
  l'auditoire.
- `SignalStore::unacknowledged()` liste les alertes de la table — les genres de `SignalKind::alerts()` — pas encore
  vues, la plus ancienne d'abord, à partir d'un décalage et dans une limite ; `countUnacknowledged()` les compte toutes.
- `SignalStore::lastCheckIn()` donne le dernier point d'étape de la table seul, ou null pour une table qui n'en a pas ;
  deux points d'étape de la même seconde gardent leur ordre. `countAnswers()` compte les réponses de la table qui
  nomment un point d'étape, `Signal::$checkIn`, par genre, dans le stockage — un stockage SQL par `GROUP BY` — sans
  les lire.
- Un `FeedbackStore` retire dans `purge()` les étoiles et les souhaits donnés pour la dernière fois avant un moment, et
  dans `eraseParticipant()` ceux d'un participant, et retourne leur nombre. Il garde `Feedback::vacated()` à la place de
  chacun tant que la séance en contient qui n'est pas une place vide, pour que les groupes du sommaire ne se resserrent
  jamais ; sinon, il supprime la séance. Une place déjà vide n'est pas retirée de nouveau.
- `SignalStore::acknowledge()` marque un signal une seule fois et le retourne, ou retourne null.
- `eraseParticipant()` et `forgetParticipant()` retournent le nombre d'enregistrements qu'elles ont changés, et ne
  changent rien la deuxième fois.
- Un signal anonyme est stocké sans auteur.

Les tests de la bibliothèque tiennent ces comportements dans `tests/Unit/Store/StoresTestCase.php` : un stockage qui les
réussit réussit ceux de `TableSafety`.
