<!-- phil-dev source-sha256=ae142d47eda81e4dfd610f293e6dd98e9711019f8ff559e57d8ac88c97a8d2ec -->
# Écrire un stockage

Une application qui garde ses échanges ailleurs qu'en mémoire ou dans les tables du bundle implémente les stockages.
Chaque contrat est aussi un cas de test dans les tests de la bibliothèque (`ReservationStoreTestCase`,
`TransferLogTestCase`, `OfferStoreTestCase`) que le test d'un stockage étend.

## `ReservationStore`

- `add()` écrit une réservation, `paying`, une fois par clé (false quand la clé existe déjà). Elle vérifie les unités
  des réservations en paiement, réservées et confirmées de la récompense selon le stock et la limite du membre **dans
  la même étape**, pour que deux membres n'obtiennent jamais la dernière unité : sous un verrou, ou en une seule
  instruction. Sous un verrou, le compte lit l'état courant, pas un instantané pris avant le verrou (une lecture
  qui verrouille sur MySQL en `REPEATABLE READ`).
- `transition()` fait passer une réservation d'un statut à un autre seulement tant qu'elle est dans le premier (un
  compare-et-écrit, comme `UPDATE … SET status = ? WHERE key = ? AND status = ?`) et dit si cet appel l'a fait :
  de `paying` à `reserved` une fois ses points payés, d'un statut ouvert à `confirmed`, `cancelled` ou `expired`, avec
  le moment de son règlement.
- `discard()` supprime une réservation encore en paiement ; `held()`, `due()` (les réservations en paiement ou
  réservées dont la durée de vie est passée), `ofMember()` et `eraseMember()` lisent et effacent.

## `TransferLog`

`record()` écrit un transfert une fois par clé ; `given()` additionne ce qu'un membre a donné dans une devise sur une
période ; `ofMember()`, `latest()` et `eraseMember()` lisent et effacent.

## `OfferStore`

- `open()` écrit une offre une fois par clé (false quand la clé existe déjà) et retient ses objets offerts **dans la
  même étape**, en refusant avec `Refusal::AlreadyHeld` un objet que retient une autre offre ouverte.
- `close()` fait sortir une offre de `open` seulement tant qu'elle est ouverte, libère ses objets et dit si cet appel
  l'a fait.
- `lockProposer()` empêche les offres d'un proposant de s'ouvrir côte à côte jusqu'à la fin de la transaction où il
  s'exécute : un second appel pour le même proposant attend cette fin. `Trades` l'appelle dans sa `Transaction`, puis
  compte les offres du proposant avec `made()` et ouvre la nouvelle, de sorte que le décompte contre lequel il vérifie
  l'allocation reste vrai jusqu'à l'écriture de l'offre. Un stockage dans une base de données met à jour une ligne par
  proposant (`SELECT … FOR UPDATE`, ou un `UPDATE` d'une ligne de verrou insérée d'abord quand elle manque) sur la
  connexion de la transaction ; un stockage gardé pour un seul processus ne fait rien.
- `holder()`, `made()`, `due()`, `ofMember()` et `eraseMember()` lisent et effacent.

## `Transaction` et `Inventory`

Une `Transaction` exécute les étapes d'une acceptation, d'une contre-offre, d'un transfert et d'une réservation réglée
avec son remboursement comme une seule unité ; avec une base de données, une de ses transactions, où le grand livre de
points et l'inventaire écrivent aussi. Un `Inventory` dit à qui appartient un objet et s'il peut changer de mains. Il
déplace ensemble les objets d'un échange accepté, en refusant avec `Refusal::NotOwned` un objet qui n'appartient plus à
celui qui le donne.
