<!-- phil-dev source-sha256=a87aaccde6ce7638f665e50a84718c537fe1cc75d93d2befffcc88cae3ea267a -->
# Journal des modifications

[English](CHANGELOG.md)

Tous les changements notables de `tilttek/points` sont consignés dans ce fichier.

Les mises à jour suivent les principes de [Keep a CHANGELOG](https://keepachangelog.com/).

## Non publié

La prochaine version est la 0.4.4-alpha.

### Modifié

- La documentation dit quoi faire d'un prix dont le gagnant a changé après une correction : le dire à l'organisateur, et
  ne le révoquer qu'une fois sa décision prise.
- Accepte `tilttek/activity` 0.2, la version mineure qu'ouvre sa branche principale, ainsi que 0.1.

## 0.4.3-alpha - 2026-12-29

### Corrigé

- Les points qu'une retenue libérée rend à un crédit expiré en partie expirent à leur tour. La deuxième expiration du
  crédit était écrite sous la clé de la première : elle était refusée par `MovementConflict`, ou par `LedgerContention`
  quand les deux montants étaient égaux, et chaque dépense, transfert ou retenue du membre était refusé avec elle. Sa clé
  est maintenant `#expire-<position>:<empreinte>` ; `Movement::$reverses` nomme le crédit, comme avant. Les comptes déjà
  bloqués sont libérés par leur prochaine expiration.
- `Points::expireAll()` s'arrêtait au premier membre dont l'expiration échouait. Elle passe tous les membres, puis lève
  de nouveau le premier échec.

## 0.4.2-alpha - 2026-12-26

### Corrigé

- Effacer un membre payé depuis une retenue par `Points::payOut()` garde le versement, comme un transfert :
  `erased:member` est écrit à la place du membre, et la cause est retirée. Le versement était supprimé : les points
  versés revenaient dans la retenue, et `release()` pouvait les rendre au payeur. Les versements déjà supprimés ne sont
  pas réécrits : voir [le contrôle des retenues](doc/fr/erasure.md#retenues-abîmées-avant-la-042).

### Modifié

- `Ledger::eraseMember()` garde les versements que le membre a reçus de la retenue d'une autre personne, et supprime
  toujours tout ce qui est entre le membre et ses propres retenues : un registre de l'application suit le
  `LedgerTestCase` partagé, qui a un test pour chacun.

## 0.4.1-alpha - 2026-12-16

### Sécurité

- Une règle de gain plafonnée ne donne rien pour une activité que le journal a écrite plus de cinq minutes après la
  fin de la période où elle est datée : un client qui a reculé son geste à un jour dont il n'avait pas usé le plafond
  ne récolte plus ce plafond. La période reste celle du moment déclaré ; la marge est le nouveau dernier argument de
  `PointsProjection`, `$lateness`, et une déduction prend toujours ses points (audit T-60).

## 0.4.0-alpha - 2026-12-15

### Ajouté

- Ce qu'un membre a gagné : `Points::earned()` additionne les points que le membre a gagnés des sources nommées —
  règles de gain, attributions à la main qui comptent —, nets des annulations et des retenues, dépensés ou non ; les
  transferts, les remboursements et les remises à zéro ne comptent jamais. C'est ce que lit `tilttek/badges` pour un
  badge ouvert par des points gagnés.
- Avis d'expiration (GP3) : `Points::expiring()` retourne un `ExpiryNotice` (les crédits du membre qui ont encore des
  points et dont la durée de vie finit dans une période, leur montant exact et la première date), et
  `Points::expiryNotices()` ceux de chaque membre, la tâche qu'un planificateur lance avant l'expiration.
- Règles de retrait (GP24) : une `EarningRule` déclarée avec `deducts: true` (`deducts` dans `Rules::fromArray()`)
  retire ses points pour un geste que le site nomme, par un mouvement dérivé `#deduct:<rule>:<activity key>` du nouveau
  genre `Deducted`, plafonné comme un gain, écrit tel quel sous zéro et renversé par l'annulation de l'activité.
- Remises à zéro (GP22) : `Points::reset()` ramène le solde disponible à zéro par un mouvement décidé du nouveau genre
  `Reset`, vers le compte d'émission `reset` ou depuis lui, l'historique et les retenues gardés.

### Modifié

- `MovementKind::derived()` comprend `Deducted` : un registre de l'application l'oublie avant une reconstruction,
  comme les autres genres dérivés.

## 0.3.0-alpha - 2026-12-11

### Ajouté

- Les retenues, d'après les transferts en deux temps de TigerBeetle : `Points::hold()` met des points de côté sous une
  clé, hors du solde disponible et toujours dans le total ; `capture()` dépense ce qui reste de la retenue pour une
  récompense, `payOut()` en verse une part à un membre, `release()` rend le reste. Chaque règlement est un mouvement
  propre — les genres `Held`, `Captured` et `Released`, le type de compte `Hold` — et le mouvement de la retenue n'est
  jamais réécrit.
- `Points::held()` et `Points::total()`, à côté de `balance()`, le solde disponible ; `Points::heldUnder()`, ce qui
  reste d'une retenue.
- Les points libérés reviennent dans les lots d'où la retenue les avait pris, du plus récent au plus ancien, et gardent
  leur durée de vie : `Lots` retient ce que chaque retenue ouverte a pris, `LotsCheckpoint` le garde sous `holds`, et
  l'expiration oublie les retenues capturées en entier.

### Modifié

- `Ledger` gagne `held()`, les points qu'un compte retient ; un registre de l'application l'implémente.
- L'alias de la branche `main` est `0.3.x-dev`, la version mineure qu'ouvrent ces changements, pour que les paquets qui
  exigent la 0.3 s'installent à côté de la branche principale.

## 0.2.0-alpha - 2026-11-14

### Ajouté

- `LotsCheckpoint` : les lots d'un compte dans une monnaie à une position — les lots qui ont encore des points et la
  dette —, avec ses valeurs simples pour un grand livre qui le stocke en JSON ; `Lots::resume()`, `Lots::checkpoint()`
  et `Lots::balance()`.
- `LedgerContention` : levée quand le compte a changé pendant chaque tentative d'expirer ses crédits.

### Modifié

- `Ledger` reçoit `appendAfter()`, qui ajoute un mouvement seulement si le compte débité n'a aucune écriture après une
  position, en une seule étape où un ajout couvert du même compte ne peut pas se glisser, et `keptLots()` et
  `keepLots()`, qui gardent un point de reprise des lots d'un compte ; `forgetDerived()` et `eraseMember()` suppriment
  les points de reprise. Un grand livre de l'application implémente les trois méthodes.
- `Points::expire()` part du point de reprise que le grand livre a gardé et ne lit que les écritures faites après lui,
  au lieu de tout l'historique du compte, puis garde un nouveau point de reprise ; il relit tout l'historique quand le
  point de reprise ne correspond plus au solde.

### Corrigé

- Une dépense ou un transfert qui se glissait entre la lecture des lots par l'expiration et son écriture pouvait laisser
  un solde sous zéro : chaque expiration n'est maintenant écrite que si le compte n'a aucune écriture plus récente, et
  relue sinon.

## 0.1.0-alpha - 2026-11-11

### Ajouté

- `AccountType` et `Account` : les comptes des membres nommés par leur référence `phil/resource`, les comptes d'émission
  nommés par une règle ou une source, les comptes d'échange nommés par ce que paient les points, le compte d'expiration
  et le compte qui représente un membre effacé ; écrits sous la forme `type:name` et relus.
- `Currency` et `Currencies` : des monnaies nommées par l'application, chacune avec la durée de vie de ses crédits sous
  forme de durée ISO 8601 ou sans, la première étant celle par défaut ; `Currencies::fromArray()` à partir d'une
  configuration.
- `MovementKey` et `MovementKind` : la clé qui fait qu'un mouvement n'est écrit qu'une fois, les clés de l'application
  tenues à part des clés préfixées par `#` que dérive la bibliothèque, et les types de mouvement, dont trois dérivés de
  l'activité et recalculés par une reconstruction.
- `Movement`, `LedgerEntry`, `Recorded` et `Erasure` : des points qui passent d'un compte débité à un compte crédité, de
  1 à 10^15, avec le moment où ils comptent, l'activité qui les a causés et le mouvement qu'ils annulent ; l'écriture à
  sa position, ses valeurs simples pour une exportation, et ce qu'ont renvoyé l'écriture et l'effacement.
- `Lot` et `Lots` : ce qui reste de chaque crédit, les débits pris dans le lot qu'ils nomment, puis dans les lots
  vivants les plus anciens, puis dans les autres, et la dette que les crédits suivants paient d'abord.
- `Period`, `Cap`, `EarningRule` et `Rules` : des points par unité de la quantité d'une activité ou par activité, dans
  une monnaie, pour des verbes par motif et des conditions de contexte, plafonnés par membre sur un jour, une semaine
  ISO, un mois, une année ou depuis toujours, comptés dans le fuseau horaire des règles ; `Rules::fromArray()` à partir
  d'une configuration.
- `Ledger`, `InMemoryLedger` et `Reading` : un mouvement écrit une seule fois par clé et sa clé refusée pour un autre
  mouvement, un paiement écrit seulement quand le solde le couvre, les soldes, le net entre deux comptes sur une
  période, des relevés dans l'ordre, les membres crédités avant une date limite, les mouvements dérivés oubliés avant
  une reconstruction, et l'effacement d'un membre qui garde les transferts avec les autres membres.
  `InMemoryLedger::reset()` vide le grand livre, pour un processus de longue durée.
- `Points` : soldes et historiques par monnaie, octrois et révocations depuis une source, dépenses pour un échange,
  remboursements, transferts entre membres, les crédits dus expirés avant qu'un paiement soit vérifié, l'expiration d'un
  membre ou de tous les membres, et l'effacement d'un membre.
- `PointsProjection` : une projection de `tilttek/activity` qui transforme chaque activité enregistrée en points que
  donnent ses règles, une seule fois par règle et par activité, les annule quand l'activité est annulée, et oublie les
  mouvements dérivés d'une période avant une reconstruction.
- `PointsException`, implémentée par `InvalidPoints`, `MovementConflict`, `InsufficientPoints`, `UnknownCurrency` et
  `UnknownMovement`.
- La documentation dans `doc/`, un fichier par sujet, indexée par le README.
- `CONTRIBUTING.md`, `SECURITY.md` et `CODE_OF_CONDUCT.md`.
