<!-- phil-dev source-sha256=c1d6f6f6193f0a91dd5cd2f047c80a59f91b76afc5ff44604c701b103fe509d5 -->
# Journal des modifications

[English](CHANGELOG.md)

Tous les changements notables de `tilttek/badges` sont consignés dans ce fichier.

Les mises à jour suivent les principes de [Keep a CHANGELOG](https://keepachangelog.com/).

## Non publié

La prochaine version est la 0.5.0-alpha.

### Sécurité

- Effacer un membre retire aussi son nom des décisions prises sur les demandes des autres : `ClaimStore::eraseMember()`
  écrit `erased:member` comme relecteur. Le magasin d'une application fait de même ; relancez-le pour les membres déjà
  effacés.
- `Gallery::alsoHeldBy()` ne nomme plus les membres qui montrent un badge caché, inconnu ici comme un brouillon, ni
  personne quand le site a fermé le catalogue.
- `BadgeSets::progress()`, `record()` et `overview()` ne donnent plus le code d'un badge caché que le membre n'a pas
  obtenu : `SECRET-1`, `SECRET-2`… tiennent la place de ces badges parmi ceux qui manquent et dans la définition de
  l'ensemble, et `BadgeSets::isSecret()` les reconnaît. `overview()` omet un ensemble dont tous les badges sont cachés et
  non obtenus. Voir [Badges cachés](doc/fr/sets.md#badges-cachés).
- `Badges::erase()` retire d'abord les consentements et le profil : un effacement interrompu laissait les applications
  autorisées lire les badges du membre jusqu'à la reprise.
- `Badges::readFor()` écarte les badges en brouillon : une application autorisée par un membre de l'équipe pouvait lire
  le code d'un badge pas encore publié.
- **Rupture :** `Claims::approve()` et `Claims::refuse()` lèvent `ClaimRefused` quand la personne qui décide est le
  candidat ou l'auteur de la nomination : une autre personne décide.
- Deux gestes au même moment ne remontrent plus un badge que le membre vient de cacher : `show()`, `hide()`, `feature()`
  et `entitle()` changent le profil en une étape. **Rupture** pour un magasin à vous : `ProfileStore` déclare
  `update()`.

### Ajouté

- `ScanCodes` donne un badge par un code que tout le monde lit à un événement : un code par badge, accepté entre les dates
  de sa `ScanWindow`, une fois par membre, sans rien stocker. Voir
  [Par un code à lire](doc/fr/awarding.md#par-un-code-à-lire).
- Un critère `distinct` compte les valeurs différentes d'une entrée de contexte parmi les activités qu'il accepte :
  lieux, jours, semaines. `Criterion\Distinct` et `Criterion\Marker`.

### Modifié

- **Rupture :** `ClaimStore` gagne `ofMember()`, pour un export.
- **Rupture :** `ProgressStore` gagne `ofMember()` ; `Badges::contributions()` et `Contribution::toArray()` sont
  nouvelles.
- **Rupture :** `Contribution` porte une `mark`, et le magasin la garde ; `ProgressStore` et `Criterion\Reading` gagnent
  `distinct()`.
- **Rupture :** `GrantStore` gagne `grants()`, les consentements avec leur date ; `Badges::grants()` les lit. Un
  consentement redonné garde sa première date en mémoire aussi.

### Corrigé

- `Claims::pending()` repart de la demande la plus ancienne quand celle qui sert de repère a été effacée : la file ne
  paraît plus finie.
- Une demande est approuvée avec son badge, ou pas du tout : quand la dernière place partait entre-temps ou que le
  processus s'arrêtait, la demande restait approuvée et le membre n'avait jamais le badge. **Rupture** pour un magasin à
  vous : `ClaimStore` déclare `decideWith()`.
- Un badge à la fois limité et ouvert contre des points prend la place du membre avant de dépenser : quand la dernière
  place partait entre-temps, les points étaient dépensés sans badge.
- Un badge retiré puis regagné se distingue de la première fois : `Award::occurrence()` nomme chaque attribution, et un
  observateur reconnaît un avis à elle. Par badge, membre et numéro, comme le disait le guide, il prenait la nouvelle
  attribution pour l'ancienne et ne faisait rien.
- Une reconstruction n'annonce que ce qu'elle a changé : un badge perdu puis regagné, ou un badge répétable dont une
  attribution avait été annulée, était annoncé retiré puis gagné à chaque reconstruction. `tilttek/activity` 0.2 est
  maintenant exigé.

## 0.4.2-alpha - 2026-12-29

### Modifié

- Exige `tilttek/sets` 0.4, la version mineure qui sort avec lui, et aucune plus ancienne.
- Les dépendances de développement nomment `phil/bench`, qui exécute les bancs d'essai.

## 0.4.1-alpha - 2026-12-22

### Modifié

- `Badges::overview()` lit les attributions du membre une seule fois, et non plus une fois par badge du catalogue.

## 0.4.0-alpha - 2026-12-15

### Ajouté

- Demandes et nominations (GP1, GP2, v1-125) : `Claims`, une file d'examen pour les deux. Un membre demande un badge
  `requestable` avec une justification et, au besoin, la référence d'un fichier ; un pair nomine un autre membre pour un
  badge `nominable` avec une note. Une personne approuve — le badge est alors décerné à la main, avec la cause
  `claim:<id>` — ou refuse en disant pourquoi ; jamais un compte de votes. Une demande en attente par membre et par
  badge, pas de nomination de soi-même, pas de nouvelle nomination après un refus, au plus 3 nominations en attente par
  membre et 20 par badge par défaut. `Claim`, `ClaimKind`, `ClaimStatus`, `Contract\ClaimStore`,
  `Store\InMemoryClaimStore` et son contrat en tests, `ClaimRefused`, `UnknownClaim`.
- Badges contre des points gagnés (v1-123) : le `price` d'un badge — un montant, une monnaie, `gesture` ou
  `automatic` —, lu par `Unlocks` par un `Contract\Wallet`. Par un geste, `unlock()` dépense les points une fois par
  badge et par membre et décerne le badge ; automatiquement, `sweep()` décerne chaque badge dont les points gagnés
  atteignent le prix, sans les dépenser. Un badge à prix n'est pas répétable.
- Badges des premiers membres (v1-124) : la `limit` d'un badge, au choix du site. Dès qu'autant de membres le
  détiennent, une attribution à la main lève `LimitReached` et l'activité ne le décerne plus à personne d'autre.
  `Badges` et `BadgeProjection` comptent par `Contract\Holders`, un nouvel argument facultatif ; `Badges::awardable()`
  dit si un badge peut être décerné maintenant.
- Le catalogue public (SX15, v1-122) : `Gallery::catalog()`, les badges publiés qui ne sont pas cachés, visible sans
  compte sauf si le site le ferme.
- Ils l'ont aussi (GP18) : `Gallery::alsoHeldBy()`, par page, les membres qui détiennent un badge et le montrent, lus
  par `Contract\Earners`, que `Store\InMemoryProfileStore` implémente.
- Comparer avec un ami (SX9, v1-121) : `Comparisons::compare()`, les badges que les deux montrent, que seul le membre
  montre, que seul l'ami montre ; les amis viennent de `Contract\Friends`.
- `Catalog::fromArray()` lit `limit`, `price`, `requestable` et `nominable`.

## 0.3.0-alpha - 2026-12-11

### Ajouté

- Les ensembles de badges sur `tilttek/sets`. Un badge nomme son ensemble, `set` ; le catalogue déclare chaque
  `BadgeSet` — sa version, s'il est additionnel, et les paliers et récompenses de `tilttek/sets` —, et
  `Catalog::definition()` en donne la définition : ses badges publiés, dans l'ordre du catalogue. `BadgeSets` définit
  les ensembles, lit et consigne la progression d'un membre et dit s'il a complété tous les ensembles qui ne sont pas
  additionnels. `SetRecorder`, un `AwardObserver`, consigne l'ensemble de chaque badge que la projection attribue. Une
  complétion est consignée une fois et reste quand l'ensemble grandit ; un ensemble changé sous la même version est
  refusé par `tilttek/sets`.
- Les badges archivés : `Badge::$archived`. Un badge archivé n'est plus attribué, ni par l'activité ni à la main, ni
  exigé par son ensemble ; ceux qui l'ont le gardent et peuvent encore le montrer, le mettre en vitrine et le porter ;
  les membres qui ne l'ont pas ne le voient plus dans leur aperçu. `Census::assertRemovable()` refuse un catalogue
  suivant qui omet un badge que quelqu'un détient : l'archiver plutôt.
- Les badges en brouillon : `Badge::$draft`, et `Contract\Team`, donné à `BadgeProjection` et à `Badges`. Un brouillon
  est obtenu, par l'activité ou à la main, et vu par les membres de l'équipe seulement ; pour les autres, c'est un badge
  que le catalogue n'a pas. Il n'est dans aucune vitrine, aucun ensemble ni aucune rareté. Sans équipe, personne
  n'obtient un brouillon.
- La rareté : `Census`, `Rarity` et `RarityScale`. La part des membres actifs sur la période — 30 jours par défaut —
  qui détiennent un badge, à une décimale, montrée à partir de 20 membres actifs et de 5 détenteurs, avec les libellés
  que le site déclare sous chaque part. L'application compte par `Contract\Holders` ; `Store\InMemoryHolders` compte
  en mémoire, à partir de `InMemoryAwardStore::holders()`.
- `Catalog::fromArray()` lit `set`, `archived` et `draft` pour chaque badge, et les ensembles en troisième argument.
  `Catalog::published()`, `sets()`, `set()` et `inSet()` ; `Badge::isPublished()` ; `Exception\UnknownBadgeSet`.
- `InvalidBadge::because()` prend l'exception qui l'a causée.

## 0.2.0-alpha - 2026-11-14

### Modifié

- Un avis de la projection ne peut plus se perdre quand l'observateur échoue. `AwardStore` garde l'avis que chaque
  attribution doit : une attribution gagnée par l'activité est gardée avec son avis dû jusqu'à `markDelivered()`,
  énumérée par `undelivered()` ; une attribution retirée par `withdraw()` quitte les attributions détenues mais reste,
  énumérée par `withdrawn()`, jusqu'à ce que l'observateur ait été averti et que `remove()` la supprime. Un stockage
  écrit pour 0.1 implémente ces quatre méthodes ; `of()` laisse de côté les attributions retirées, et `forgetDerived()`
  ne renvoie que les attributions détenues dont l'avis a été donné.
- `BadgeProjection` donne les avis dus à un membre avant d'évaluer son activité ou son annulation, pour que la requête
  répétée après un échec, ou le prochain rattrapage, avertisse de nouveau l'observateur, et qu'une reconstruction
  annonce une attribution dont le premier avis n'a jamais été donné. L'observateur est averti au moins une fois, et doit
  être idempotent.
- `AwardStore::withdraw()` est une seule étape atomique qui laisse toujours dû l'avis du retrait, et renvoie true, pour
  une attribution que le membre détient, même quand l'avis propre de l'attribution est encore dû : cet avis peut être en
  cours dans un autre processus. `markDelivered()` laisse dû l'avis d'un retrait. L'observateur peut donc être averti du
  retrait d'une attribution dont il n'a jamais été averti.
- `Badges::award()` ne renvoie plus une attribution que le stockage n'a pas gardée. Quand une attribution faite au même
  moment a pris le numéro, un badge qui n'est pas répétable renvoie l'attribution gardée, et un badge répétable prend le
  numéro suivant, au plus `Badges::AWARD_ATTEMPTS` fois.
- `Badges::share()` partage l'attribution du numéro le plus élevé, plutôt que celle dont l'activité est datée en
  dernier.

### Ajouté

- `BadgeProjection::deliver()` : chaque avis dû à un membre donné à l'observateur, pour reprendre après un échec.
- `AwardConflict`, levée quand d'autres attributions ont pris, à chaque tentative, le numéro d'un badge répétable
  attribué à la main.
- La remise des avis documentée : remise au moins une fois, observateurs idempotents et reprise.

## 0.1.0-alpha - 2026-11-11

### Ajouté

- `Badge` et `Tier` : le code, le nom et la description d'un badge — textes ou clés de traduction —, son image, son
  critère, et s'il est répétable, caché ou révocable ; la série et le rang qui lient les badges d'un palier.
- `Criterion`, `Leaf`, `Reading` et `Scope` : un critère comme un arbre dont les feuilles lisent l'activité par chemin ;
  les verbes par motif, les conditions de contexte et la période des activités que lit une feuille.
- `Count`, `Total`, `Streak`, `Measure`, `Manual` et `AtLeast` : un nombre d'activités et de premières fois, un total de
  leurs quantités, des jours d'affilée dans le fuseau horaire du catalogue, une valeur que l'application mesure par
  `Measures`, une attribution à la main, et une combinaison de tous les critères ou de certains.
- `CriterionReader` et `Catalog` : des critères et des badges à partir de valeurs simples, comme les tient une
  configuration, chaque code et chaque rang d'une série une seule fois, des chemins d'au plus 64 octets, les motifs de
  verbes que lisent les badges et les séries par rang.
- `Progress` : où en est un membre vers un badge, la valeur montrée au plus égale à la cible, et le nombre de fois où la
  cible est atteinte, une fois au plus à moins que le badge soit répétable.
- `Contribution`, `Award`, `Standing`, `Profile`, `Showcase` et `Erasure` : ce qu'une activité apporte à un critère, un
  badge détenu avec son numéro, son moment, sa cause et s'il a été attribué à la main, où en est un membre avec un
  badge, ce qu'il montre, ce que tout le monde peut voir, et ce que son effacement a retiré.
- `ProgressStore`, `AwardStore`, `ProfileStore` et `GrantStore`, avec leurs implémentations en mémoire : des
  contributions écrites une seule fois par badge, chemin et activité et retirées avec leur activité, des attributions
  une seule fois par numéro, des profils retirés quand ils sont vides, des consentements donnés et retirés ; ce
  qu'oublie une reconstruction, et l'effacement d'un membre. Les implémentations en mémoire se vident avec `reset()`,
  pour un processus de longue durée.
- `Evaluator` : la progression d'un membre lue à partir des contributions gardées et des mesures de l'application.
- `BadgeProjection` et `AwardObserver` : une projection de `tilttek/activity` qui apporte chaque activité aux feuilles
  qui l'acceptent, attribue un badge quand sa cible est atteinte et de nouveau pour un badge répétable, au plus
  `MAX_AWARDS_PER_ACTIVITY` attributions (10, ou la borne donnée) pour une activité, retire un badge révocable quand son
  activité est annulée, laisse tel quel un badge détenu à la main, et oublie les contributions et les attributions
  dérivées d'une période avant une reconstruction sans annoncer de nouveau les attributions gagnées de nouveau.
  `BadgeProjection::clearReplay()` oublie ce que la dernière réinitialisation a gardé pour la rejouer.
- `Badges` : les attributions, la progression et la vue d'ensemble qui laisse de côté les badges cachés non gagnés, les
  attributions à la main et leur retrait, les badges montrés, la vitrine d'une taille limitée, le titre, le partage par
  un `ShareChannel` à la demande du membre, les consentements des autres applications et leur lecture, et l'effacement
  d'un membre.
- `BadgesException`, implémentée par `InvalidBadge`, `UnknownBadge`, `NotEarned` et `AccessDenied`.
- La documentation dans `doc/`, un fichier par sujet, indexée par le README.
- `CONTRIBUTING.md`, `SECURITY.md` et `CODE_OF_CONDUCT.md`.
