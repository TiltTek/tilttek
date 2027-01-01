<!-- phil-dev source-sha256=7c80e1e2bcc0b3b1f822b618cad8f79d9ae53cb3cdc047346d5e0438eb6979f2 -->
# Journal des modifications

[English](CHANGELOG.md)

Tous les changements notables de `tilttek/dice-tower-bundle` sont consignés dans ce fichier.

Les mises à jour suivent les principes de [Keep a CHANGELOG](https://keepachangelog.com/).

## Non publié

La prochaine version est la 0.5.0-alpha.

**À la mise à niveau** : un gabarit ou un code qui lit les dés d'une entrée trouve les sommes d'un groupe à part. Voir
[De 0.4 à 0.5](doc/fr/upgrading.md#de-04-à-05).

### Sécurité

- `TableDepartures` nomme les événements de l'application qui retirent un accès, et le bundle renouvelle le sujet des
  tables visées : une personne retirée d'une table ne garde plus ses jets en direct parce qu'un appel à `renew()` a été
  oublié.

### Ajouté

- `TowerEntry` donne `droppedAt`, et sa charge utile `dropped_at` : quand le jet est tombé dans la tour, parfois bien
  après avoir été lancé.
- Les valeurs `stopped`, `group` et `partial` du contrôleur, et leurs mots dans les catalogues.
- `dice_tower()` prend `texts`, les mots des listes à traduire dans un jet en direct.

### Modifié

- `TowerView` ne donne plus les sommes d'un groupe parmi les `dice` : `groups` contient chaque expression avec sa somme
  et ses dés, et `loose` les dés lancés hors des groupes.
- Les dépendances de développement nomment `symfony/event-dispatcher-contracts`, dont se sert un essai.

### Corrigé

- Sans dé personnalisé, les jets en direct s'affichent de nouveau : la page donnait au contrôleur une liste vide là où
  il lit un objet, et aucun nouveau jet n'était montré.
- Un dé personnalisé dont les faces ont des nombres pour identifiants montre la face tombée : la tour montrait le
  libellé d'une autre face, ou sa seule valeur.
- Les dés d'un groupe sont montrés avec leur somme, et ceux d'un groupe écarté sont dits non comptés : sommes et faces
  étaient listées ensemble.
- Un jet de nombreuses additions garde ses dés, et un jet de plus de 500 dés dit que certains ne sont pas listés : le
  total était juste, le détail coupé sans un mot.
- La tour dit quand ses jets en direct sont arrêtés pour de bon, accès refusé ou route des entrées manquées absente, au
  lieu de promettre les jets manqués.
- Un hub qui refuse la connexion, son témoin expiré, est rejoint avec un témoin neuf : les jets en direct s'arrêtaient
  sans un mot.
- Un jet qui donne un texte le dit dans la langue de la page dès qu'il tombe : la clé de traduction, `gem.ruby`, restait
  affichée jusqu'au rechargement.

## 0.4.0-alpha - 2026-12-29

**À la mise à niveau** : sur MySQL et MariaDB, exécutez la migration que le prochain `doctrine:migrations:diff` écrit,
qui amène les identifiants à `utf8mb4_bin` et garde chaque ligne. Elle s'arrête si une table contient deux identifiants
qui ne diffèrent que par des espaces finales. Voir [De 0.3 à 0.4](doc/fr/upgrading.md#de-03-à-04). Sur PostgreSQL, il
n'y a rien à exécuter.

### Sécurité

- Sur MySQL et MariaDB, les jets déposés à la table `ann` ne sont plus montrés à `Ann` ou à `ánn`, ni effacés avec ceux
  d'un lanceur dont l'identifiant diffère par la casse ou les accents : `BinaryKeysListener` donne à la table et au
  lanceur la collation `utf8mb4_bin`, au lieu de celle du serveur par défaut, qui ignore la casse et les accents.
- Sur MySQL et MariaDB, les jets d'une table ou d'un lanceur ne sont plus pris pour ceux d'un identifiant qui ne diffère
  que par des espaces finales, que ces bases ignorent : les longueurs sont comparées aussi.
- Exige `tilttek/dice-bundle` 0.5.0-alpha, sa dernière version de sécurité ; les versions antérieures ne sont plus
  acceptées.

## 0.3.0-alpha - 2026-12-26

### Ajouté

- `DiceTower::after()` donne une `TowerPage` : les entrées qui suivent une position, et si d'autres les suivent. La
  réponse de la route des entrées manquées le dit aussi, par `more`.

### Modifié

- Les dépendances de développement prennent `phil/ux-kit-bundle` 0.11, la version mineure qui sort avec lui, et aucune
  plus ancienne.

### Sécurité

- Exige `tilttek/dice` 0.4.0-alpha et `tilttek/dice-bundle` 0.4.0-alpha, leurs dernières versions de sécurité ; les
  versions antérieures ne sont plus acceptées.

### Corrigé

- Une lecture des entrées manquées qui échoue est reprise, et les entrées en direct l'attendent : la première arrivée
  était montrée, et celles qui manquaient avant elle n'étaient plus jamais demandées.
- Une absence plus longue que `history` est lue page après page : seule la première l'était, et une entrée arrivée en
  direct pendant ce temps cachait le reste pour de bon.
- Un sujet renouvelé pendant la lecture des entrées manquées est suivi : le spectateur restait hors ligne jusqu'au
  rechargement de la page.
- Un renouvellement dont l'avis s'est perdu est trouvé au retour de la connexion, par l'adresse que donne la route : la
  page revenait à l'ancien sujet et ne recevait plus rien, sans le dire.
- Une tour retirée de la page n'ouvre aucune connexion quand une réponse arrive en retard, et une tour remise sur la
  page n'échoue plus sur la lecture de son premier passage.
- La ligne d'état dit la connexion perdue jusqu'à ce que les entrées manquées soient lues : elle était vidée avant, même
  quand la lecture échouait ensuite.
- Les jets effacés du journal ne prennent aucune place parmi les entrées lues, celles qui suivent une position ou les
  dernières : une page qui en était pleine revenait vide, même si d'autres entrées suivaient.
- `TowerDrop` garde `droppedAt()` en UTC et la donne en UTC : avec un fuseau de PHP autre que l'UTC, cette date revenait
  décalée, ou fausse d'une heure la nuit où l'on recule l'heure. La colonne ne change pas ; une application dont
  l'horloge ne donne pas l'UTC convertit une fois les dépôts déjà gardés ; voir
  [Mise à niveau](doc/fr/upgrading.md#depuis-la-021).

## 0.2.1-alpha - 2026-12-22

### Modifié

- Les dépendances de développement prennent `phil/ux-kit-bundle` 0.10, la version mineure qui sort avec lui, et aucune
  plus ancienne.

### Sécurité

- Refuse `twig/twig` avant la 3.32.1 quand il est installé : la version de sécurité de Twig du 2026-12-21 corrige les
  avis sur les versions antérieures, qui ne sont plus acceptées. Les avis corrigés : `CVE-2026-156287` (élevé),
  `CVE-2026-156288`, `CVE-2026-156285` et `CVE-2026-156286`.
- Exige `tilttek/dice-bundle` 0.3.1-alpha, son dernier correctif de sécurité ; les versions antérieures ne sont plus
  acceptées.

## 0.2.0-alpha - 2026-12-18

### Modifié

- Le paquet s'appelle désormais `tilttek/dice-tower-bundle`, comme le disent sa classe `TilttekDiceTowerBundle` et
  son type `symfony-bundle` : son espace de noms est `Tilttek\DiceTowerBundle\`, ses ressources
  `@tilttek/dice-tower-bundle` et son contrôleur Stimulus `tilttek--dice-tower-bundle--tower`, dont les jets sont
  émis en `tilttek--dice-tower-bundle--tower:drop`. `tilttek/dice-tower` ne sort plus ; il n'y a pas d'alias.
- Les dépendances de développement prennent `phil/ux-kit-bundle`, le nouveau nom de `phil/ux-kit`, que les suggestions
  nomment aussi.
- `TowerDropRepository` a `generation()` et `renew()`, `TowerPublisher` a `renewed()`, `TowerTopics` prend le journal
  des tours et donne un sujet à une génération, et `TowerDrop::drop()` prend la position, après la table. La réponse de
  la route des entrées manquées porte `hub`, l'adresse à laquelle s'abonner.
- Les dépendances de développement prennent `phil/ux-kit` 0.9, la version mineure publiée le 2026-12-11, et aucune plus
  ancienne.

### Sécurité

- Refuse `symfony/routing` avant la 8.2.2 quand il est installé : le paquet s'en sert à l'exécution quand l'application
  l'a, et les versions de sécurité de Symfony du 2026-12-16 corrigent les avis sur les versions antérieures, qui ne sont
  plus acceptées. Les avis corrigés : `symfony/routing` `CVE-2026-149619`, `CVE-2026-149620` et `CVE-2026-149621`.
- Les positions d'une tour sont comptées par table, à partir de 1, par un curseur que chaque table garde dans la
  nouvelle table `tilttek_dice_tower_cursor` et que le stockage avance dans une transaction : jusqu'ici, elles étaient
  tirées d'une seule séquence pour toutes les tours, si bien que les trous entre les entrées d'une table disaient à
  ses spectateurs combien les autres tables lançaient. `TowerDrop` a pour clé sa table et sa position, et la position
  d'un dépôt effacé n'est jamais redonnée. Les dépôts déjà gardés sont renumérotés par la migration de
  `doc/upgrading.md` (T-95).
- `DiceTower::renew($table)` fait passer une table à la génération suivante de son sujet, pour qu'une application
  l'appelle quand un spectateur perd l'accès : jusqu'ici, l'abonnement et le témoin d'autorisation donnés à un ancien
  spectateur continuaient de recevoir chaque jet de la table. L'ancien sujet en est averti une fois,
  `{"renewed": true}` ; la route des entrées manquées donne à un spectateur autorisé l'adresse du nouveau sujet et son
  autorisation, et le contrôleur de la surcouche s'y abonne de nouveau (T-33).
- Exige `symfony/http-foundation` et `symfony/http-kernel` en 8.2.2 : les versions de sécurité de Symfony du 2026-12-16
  corrigent les avis sur les versions antérieures, qui ne sont plus acceptées. Les avis corrigés :
  `symfony/http-foundation` `CVE-2026-149603` (élevé), `CVE-2026-149628` (élevé), `CVE-2026-151726` (élevé),
  `CVE-2026-149601`, `CVE-2026-149602`, `CVE-2026-149622`, `CVE-2026-151222` et `CVE-2026-150267` ;
  `symfony/http-kernel` `CVE-2026-149617` (élevé), `CVE-2026-149618`, `CVE-2026-149623`, `CVE-2026-149630`,
  `CVE-2026-149636`, `CVE-2026-149646`, `CVE-2026-150097` et `CVE-2026-151743`.

## 0.1.4-alpha - 2026-12-11

### Sécurité

- Exige Symfony UX 3.9 (`symfony/stimulus-bundle`, `symfony/ux-twig-component`), pour son durcissement des requêtes
  auxquelles les composants répondent ; les versions antérieures ne sont plus acceptées.

## 0.1.3-alpha - 2026-12-01

### Sécurité

- Exige `tilttek/dice-bundle` 0.2.4-alpha, qui refuse un `twig/twig` antérieur à 3.31.1, dont le bac à sable vérifie la
  politique en plus d'endroits ; les versions antérieures ne sont plus acceptées.

## 0.1.2-alpha - 2026-11-25

### Modifié

- Les prérequis de développement acceptent `phil/ux-kit` 0.6, la version publiée le 2026-11-24, et aucune version
  antérieure, pour que le paquet s'installe seul à côté de la version publiée du kit.

### Sécurité

- `twig/twig` antérieur à 3.31.1 refusé, pour les correctifs de sécurité de cette version : son bac à sable vérifie la
  politique à plus d'endroits, et un gabarit ne peut plus remplacer le contenu d'un `Markup`.

## 0.1.1-alpha - 2026-11-24

### Modifié

- Requiert la dernière version mineure de chaque dépendance : `doctrine/orm` 3.8, `doctrine/dbal` 4.6, `twig/twig` 3.31,
  `symfony/ux-twig-component` 3.8, `symfony/stimulus-bundle` 3.8.
- `tilttek/dice` 0.3 requis : 0.2 n'est plus accepté.

## 0.1.0-alpha - 2026-11-20

### Ajouté

- `TilttekDiceTowerBundle` et sa configuration : l'historique qu'une personne qui regarde lit d'un coup, le préfixe des
  sujets, le service qui dit qui peut regarder une table, le hub Mercure et son nom, le bus de messages des relais, le
  stockage et le gestionnaire d'entités du journal, le sous-dossier des recettes du kit UX ; `TilttekDiceBundle` requis,
  dont le journal contient les lancers.
- Le journal des tours : `TowerDrop`, mappé pour Doctrine dans `tilttek_dice_tower_drop`, sa position donnée par la base
  de données ; `TowerDropRepository`, dans Doctrine ou en mémoire, vidé entre deux requêtes d'un processus de longue
  durée.
- `DiceTower` : une expression lancée dans le journal et jetée dans la tour d'une table, ou un lancer du journal jeté
  par son identifiant ; les dernières entrées d'une table, ou celles qui suivent une position, autant que l'historique,
  un lancer effacé du journal laissé de côté ; les jets d'une personne qui lance effacés.
- `TowerEntry` et `RollSummary` : une entrée telle que tout le monde à la table la voit, avec des identifiants et le
  résumé borné de son résultat seulement — l'expression, le total et la sortie de chaque instruction, et chaque jeu de
  dés avec son dé personnalisé et la valeur, la face de chaque dé et s'il a compté.
- Le sujet privé de chaque table, `TowerTopics` ; `MercureTowerPublisher`, qui y pousse chaque entrée et journalise un
  hub qu'il ne peut pas joindre ; `TowerSubscriptions`, qui donne à une personne autorisée seulement le sujet de la
  table, dans le témoin d'autorisation, et l'URL à laquelle s'abonner.
- `TowerEntriesController` et sa route, `GET /dice-tower/{table}/entries?after=`, pour les personnes autorisées
  seulement, jamais mise en cache.
- Les ports `TableAccess`, `TowerPublisher` et `TowerRelay` ; `NoTableAccess`, qui ne laisse personne regarder, et
  `NoTowerPublisher` ; `TowerRelays`, qui remet chaque entrée à chaque relais, tout de suite ou par un bus de messages
  sous forme d'un `RelayDrop` de la table et de la position, relu dans le journal par `RelayDropHandler`.
- Twig : `dice_tower()`, `dice_tower_topic()` et `dice_tower_kit()` ; la superposition, une carte du kit UX avec les
  dernières entrées sous forme de journal, chaque face par son libellé et chaque dé qui n'a pas compté dit en mots ;
  traductions en anglais et en français.
- Le contrôleur Stimulus de la superposition : chaque nouvelle entrée ajoutée une seule fois et dans l'ordre, les
  entrées manquées lues dans le journal à l'ouverture de l'abonnement, les entrées en direct retenues entre-temps, et
  chaque entrée distribuée sous forme de `tilttek--dice-tower--tower:drop`.
- La recette Flex dans `recipe/0.1` : le bundle, `config/packages/tilttek_dice_tower.yaml` et la route des entrées
  manquées.
- La documentation : installation, configuration, la tour en PHP, la superposition, points d'extension, tests et
  référence.
- Les fichiers de la communauté : guide de contribution, code de conduite, politique de sécurité et licence MIT.
