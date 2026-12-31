<!-- phil-dev source-sha256=18cb4cc3a9aff1aee9e5d8e5873ac4109042d48b9a915c6bfe7c45d1adba29fd -->
# Journal des modifications

[English](CHANGELOG.md)

Tous les changements notables de `tilttek/loot-tables-bundle` sont consignés dans ce fichier.

Les mises à jour suivent les principes de [Keep a CHANGELOG](https://keepachangelog.com/).

## Non publié

La prochaine version est la 0.4.1-alpha.

### Modifié

- Accepte `phil/commerce-bundle` 0.9, la version mineure qu'ouvre sa branche principale, ainsi que 0.8.

### Corrigé

- La documentation installe les recettes du kit une à la fois, depuis l'adresse du kit PHIL UX, et dit que
  `symfony/http-client` est nécessaire : sa commande en nommait plusieurs, ce que `ux:install` refuse, et aucun kit.

## 0.4.0-alpha - 2026-12-29

**À la mise à niveau** : sur MySQL et MariaDB, listez les lignes que l'ancienne collation avait confondues, puis
exécutez la migration qu'écrit le prochain `doctrine:migrations:diff` ; chaque ligne est gardée. Sur
toutes les plateformes, cette migration ajoute une colonne, que le nouveau code lit. Voir [Passer à la
0.4.0-alpha](doc/fr/installation.md#passer-à-la-040-alpha).

### Modifié

- **Rupture avec `phil_commerce.refunds.single_step`** : le remboursement qu'accorde `LootReengagements::refuse()` ne
  part plus seul, car `phil/commerce-bundle` 0.8 accorde seulement. Appelez `SingleStepRefunds::finish()` une fois le
  refus validé.

### Sécurité

- **Migration.** Deux refus du même nouvel engagement envoyés en même temps n'accordent plus deux remboursements, et une
  unité acceptée et refusée en même temps n'est plus à la fois tirée et remboursée : `tilttek_loot_draw` prend une
  colonne `version`, et la réponse enregistrée en second lance `LootDrawRefused::changedMeanwhile()`, qui annule son
  remboursement.
- **Migration.** Sur MySQL et MariaDB, les tirages de la commande `A-1` ne sont plus donnés pour `a-1`, sur la page de
  l'acheteur, dans les résultats et sur la fiche de production : `BinaryKeysListener` donne à `order_number`, `line`,
  `option_code` et `drawer` la collation `utf8mb4_bin`. Les unités de deux lignes dont les clés diffèrent par la casse
  ne se mêlent plus, et le dépôt distingue deux numéros qui diffèrent par une espace finale.
- Demande `phil/commerce-bundle` 0.8, et n'accepte plus les versions antérieures, où MySQL et MariaDB prenaient l'une
  pour l'autre deux commandes dont les numéros diffèrent par la casse. Exécutez sa migration sur MySQL et MariaDB.

## 0.3.2-alpha - 2026-12-26

### Modifié

- Les dépendances de développement prennent `phil/ux-kit-bundle` 0.11, la version mineure qui sort avec lui, et aucune
  plus ancienne.
- Accepte `phil/commerce-bundle` 0.7, la version mineure qu'ouvre sa branche principale, ainsi que 0.6.

### Sécurité

- Exige `tilttek/loot-tables` 0.5.1-alpha, sa dernière version de sécurité ; les versions antérieures ne sont plus
  acceptées.
- Les dépendances de développement prennent `tilttek/dice` 0.4.0-alpha, sa dernière version de sécurité, et aucune plus
  ancienne.

### Corrigé

- `LootDraw` garde `createdAt()`, `revealedAt()`, `offeredAt()` et `answeredAt()` en UTC et les donne en UTC : avec un
  fuseau de PHP autre que l'UTC, ces dates revenaient décalées, ou fausses d'une heure la nuit où l'on recule l'heure.
  Les colonnes ne changent pas ; une application dont l'horloge ne donne pas l'UTC convertit une fois les tirages déjà
  gardés, comme le décrit [l'installation](doc/fr/installation.md#mettre-à-jour-depuis-la-031-alpha).

## 0.3.1-alpha - 2026-12-22

### Modifié

- Les dépendances de développement prennent `phil/ux-kit-bundle` 0.10, la version mineure qui sort avec lui, et aucune
  plus ancienne.

### Sécurité

- Refuse `twig/twig` avant la 3.32.1 quand il est installé : la version de sécurité de Twig du 2026-12-21 corrige les
  avis sur les versions antérieures, qui ne sont plus acceptées. Les avis corrigés : `CVE-2026-156287` (élevé),
  `CVE-2026-156288`, `CVE-2026-156285` et `CVE-2026-156286`.

## 0.3.0-alpha - 2026-12-18

Six colonnes s'ajoutent à la table des tirages.

### Ajouté

- `LootReengagements` (service public) : la réponse de l'acheteur à un nouvel engagement, `awaiting()`, `accept()` et
  `refuse()`. Un refus accorde, par `Refunds::grant()` de `phil/commerce-bundle`, le remboursement de la part de
  l'unité dans sa ligne (son sous-total et ses propres ajustements, partagés entre ses unités), à partir d'un paiement
  terminé de la commande.
- `LootDraw::offer()`, `accept()`, `refuse()`, `isBoundTo()`, `awaitsAnswer()`, `isRefused()`, `answer()`,
  `answeredAt()`, `offeredCommitment()`, `offeredAt()` et `firstCommitment()` ; l'énumération `ReengagementAnswer` ;
  `LootDraw::REFUSED`, ce que garde la ligne de commande d'une unité remboursée.
- Le composant `TilttekLootTables:Odds`, pour la page du produit : avant l'achat de 1 à 100 boîtes, chaque table de la
  boîte avec sa source et sa licence, la chance de chaque objet, et la chance que le même objet revienne sur les boîtes
  achetées (le problème des anniversaires), par `BoxOdds` de `tilttek/loot-tables` 0.5.
- `tables.*.provenance` dans la configuration : la `licence`, la `source`, et l'`url` et la `version` d'une table,
  vérifiées à la compilation du conteneur.
- Le composant `TilttekLootTables:Commitments` montre le nouvel engagement offert et demande la réponse de l'acheteur,
  puis le premier engagement à côté de celui qui a été accepté, ou l'unité remboursée.

### Modifié

- `LootDraw` garde un nouvel engagement dans six nouvelles colonnes qui acceptent `null`, `offered_seed`,
  `offered_commitment`, `offered_box_commitment`, `offered_at`, `answer` et `answered_at` : la migration de
  l'application les ajoute, comme le décrit [l'installation](doc/fr/installation.md#passer-à-la-030-alpha).
- Une fois un nouvel engagement accepté, `LootDraw::commitment()`, `boxCommitment()`, `shownCommitment()`, `pending()`
  et `revealedSeed()` donnent ceux du nouveau germe ; `firstCommitment()` garde celui montré au moment de la commande.
- `LootOptionDrawer` prend `SecureSeeds` en dernier argument, pour les germes des nouveaux engagements.
- Exige `tilttek/loot-tables` 0.5, pour les chances et la provenance des tables.
- Exige `phil/money` 0.2, dans lequel se compte la part d'une unité, au lieu de seulement pour le développement.
- Les dépendances de développement prennent `phil/paged-media` 0.2, la version mineure publiée le 2026-12-16, et aucune
  plus ancienne.
- Les dépendances de développement prennent `phil/ux-kit-bundle`, le nouveau nom de `phil/ux-kit`, que les suggestions
  nomment aussi.
- Exige `phil/commerce-bundle` 0.6, la version mineure qui sort avec lui, et aucune plus ancienne.

### Sécurité

- Une boîte changée entre la commande et le paiement est offerte de nouveau au lieu de rester à tirer :
  `LootOptionDrawer` tire un nouveau germe (jamais le premier, que la boutique connaissait quand la boîte a changé),
  l'engage envers la boîte telle qu'elle est, le montre à l'acheteur et refuse le tirage jusqu'à sa réponse. Accepté,
  l'unité est tirée sous le nouvel engagement et sa preuve se vérifie par rapport à lui ; refusé, l'unité n'est jamais
  tirée et sa part est remboursée. Avant, l'unité restait à tirer, sans rien à faire pour l'acheteur ni rien de
  remboursé.
- Refuse `symfony/form` avant la 8.2.2 quand il est installé : le paquet s'en sert à l'exécution quand l'application
  l'a, et les versions de sécurité de Symfony du 2026-12-16 corrigent les avis sur les versions antérieures, qui ne sont
  plus acceptées. Les avis corrigés : `symfony/form` `CVE-2026-151734` et `CVE-2026-149616`.

## 0.2.2-alpha - 2026-12-16

### Modifié

- Les dépendances de développement prennent `phil/money` 0.2, la version mineure publiée le 2026-12-15, et aucune plus
  ancienne.
- Les dépendances de développement prennent `phil/ux-kit` 0.9, la version mineure publiée le 2026-12-11, et aucune plus
  ancienne.

### Sécurité

- Exige `symfony/workflow` en 8.2.2 : les versions de sécurité de Symfony du 2026-12-16 corrigent les avis sur les
  versions antérieures, qui ne sont plus acceptées. Les avis corrigés : `symfony/workflow` `CVE-2026-151742`.
- Exige `phil/commerce-bundle` 0.5.8-alpha, sa dernière version de sécurité ; les versions antérieures ne sont plus
  acceptées.

## 0.2.1-alpha - 2026-12-11

### Sécurité

- Exige Symfony UX 3.9 (`symfony/ux-twig-component`), pour son durcissement des requêtes auxquelles les composants
  répondent ; les versions antérieures ne sont plus acceptées.

## 0.2.0-alpha - 2026-12-08

### Modifié

- `LootDraw` garde l'engagement envers la boîte dans une nouvelle colonne qui accepte `null`, `box_commitment` : la
  migration de l'application l'ajoute, comme le décrit [l'installation](doc/fr/installation.md#passer-à-la-020-alpha).
  Les tirages engagés avant gardent `null`, sont toujours révélés, et se vérifient par rapport à l'engagement de leur
  germe.
- `LootDraw::commit()` prend la boîte après le tirage en attente ; `LootDraw::boxCommitment()` et
  `LootDraw::shownCommitment()`, la valeur à montrer à l'acheteur, sont nouvelles. `LootDraw::commitment()` reste
  l'engagement du germe seul.

### Sécurité

- L'acheteur voit, avant le paiement, l'engagement envers la boîte, `PendingDraw::commitmentTo()` de
  `tilttek/loot-tables`, au lieu de l'engagement du germe seul : il lie le germe et la boîte telle qu'elle est au
  moment de la commande. Un tirage n'est révélé qu'à partir de cette boîte (une boîte changée entre la commande et le
  paiement est refusée avec `LootDrawRefused`, l'unité restant à tirer), et `LootResults::verify()`, la page de
  l'acheteur, la feuille de production et la commande qui refait un tirage comparent le `box_commitment` de la preuve
  à celui qui a été montré. Avant, une boîte changée avant la révélation était tirée telle qu'elle était, et rien de ce
  qu'on avait montré à l'acheteur ne le lui disait.
- Exige `tilttek/loot-tables` 0.4, dont la preuve lie les récompenses et la version de la boîte : la preuve d'un tirage
  garde l'empreinte de la boîte, l'engagement envers elle et ce que chaque table a donné, et un tirage ne se vérifie que
  contre la boîte telle qu'elle a été tirée. Avant, une boîte changée après le tirage — une entrée renommée ou échangée,
  avec les mêmes dés — se vérifiait encore sur la page de l'acheteur, sur la feuille de production et dans la commande
  qui refait un tirage. Une preuve gardée par une version antérieure ne se vérifie plus.
- Exige `phil/commerce-bundle` 0.5.5-alpha, dont le webhook de paiement refuse un corps annoncé trop long avant de le
  lire, et dont les messages ne copient plus l'adresse d'un client ; les versions antérieures ne sont plus acceptées.

## 0.1.3-alpha - 2026-12-01

### Sécurité

- Exige `phil/commerce-bundle` 0.5.4-alpha, qui borne le corps d'un webhook de paiement lu avant que la passerelle le
  vérifie, et n'accepte plus les versions vulnérables de ses propres dépendances ; les versions antérieures ne sont plus
  acceptées.

## 0.1.2-alpha - 2026-11-25

### Modifié

- Les prérequis de développement acceptent `phil/ux-kit` 0.6, la version publiée le 2026-11-24, et aucune version
  antérieure, pour que le paquet s'installe seul à côté de la version publiée du kit.

### Sécurité

- `twig/twig` antérieur à 3.31.1 refusé, pour les correctifs de sécurité de cette version : son bac à sable vérifie la
  politique à plus d'endroits, et un gabarit ne peut plus remplacer le contenu d'un `Markup`.

## 0.1.1-alpha - 2026-11-24

### Modifié

- Requiert la dernière version mineure de chaque dépendance : `doctrine/orm` 3.8, `doctrine/dbal` 4.6,
  `doctrine/doctrine-bundle` 3.4, `twig/twig` 3.31, `symfony/ux-twig-component` 3.8, `symfony/service-contracts` 3.8,
  `symfony/translation-contracts` 3.8.

### Corrigé

- Il requiert `phil/commerce-bundle` 0.5, la version publiée le même jour ; son prérequis de 0.2 ou 0.3 l'empêchait de
  s'installer à côté des versions publiées.

## 0.1.0-alpha - 2026-11-20

### Ajouté

- `TilttekLootTablesBundle` et sa configuration : les tables et les boîtes, lues dans un `LootCatalog` et vérifiées à la
  compilation du conteneur ; si un tirage doit être engagé avant le paiement ; si les tirages sont engagés quand la
  commande est passée ; où les tirages sont gardés ; où sont les recettes du kit UX.
- `Drawers` : les tireurs qu'une option nomme pour être tirés ici, `loot-box:<key>` pour une boîte du catalogue et
  `loot-text` pour un texte tiré parmi les entrées de son option, et la boîte que chacun tire.
- `SecureSeeds` : les germes des tirages, 32 octets tirés de `Random\Engine\Secure`, le seul moteur qu'il accepte.
- `LootCommitments` : un tirage engagé par unité de chaque option tirée ici quand la commande est passée, son germe
  gardé secret et son engagement montré, les entrées d'un texte gardées telles qu'elles étaient ; engager de nouveau
  garde le premier.
- `CommitOnPlace` : l'écouteur du workflow de commande du noyau du commerce qui engage les tirages dès que la commande
  est passée, désactivé par `commit_on_place: false`.
- `LootOptionDrawer` : le tireur d'options du commerce qui révèle chaque unité une seule fois après le paiement, à
  partir du seul germe du serveur avec l'identifiant du tirage comme germe du client, la ligne de commande gardant le
  texte du tirage d'une boîte ou le texte tiré ; une unité jamais engagée est refusée à moins que `require_commitment`
  soit désactivé.
- `PhysicalDice` : les dés physiques de chaque unité entrés à une caisse comme codes de boutique, enregistrés sur la
  ligne de commande et gardés comme tirages de dés physiques ; la boîte et le nombre d'unités que demande un formulaire.
- `LootResults` : les tirages d'une commande et le tirage d'un identifiant, le résultat de chacun avec ses entrées, son
  code de boutique, sa vérification contre l'engagement montré, et le tirage relancé à partir du germe qu'il a révélé.
- `LootPrint`, `PrintedDraw` et `PrintState` : ce qui est imprimé de chaque tirage d'une commande, lu dans
  `LootResults` — ses entrées avec leurs images et leurs emplacements, le texte tiré, le code de boutique, et où il en
  est.
- `ReplayDrawCommand`, `tilttek:loot-tables:replay` : un tirage révélé relancé à partir de son germe, vérifié contre ce
  qui a été gardé et contre son engagement.
- `PhysicalDiceType`, le formulaire des dés physiques, un champ par unité, chaque code lu contre la boîte avant que rien
  ne soit entré, et le composant `TilttekLootTables:PhysicalDice` qui l'affiche sur la page de la caisse.
- Le composant Twig `TilttekLootTables:Commitments` : les tirages d'une commande sur la page de l'acheteur sans
  JavaScript, chacun une `Card` du kit UX avec un `Badge` qui dit où il en est, son engagement et, une fois révélé, son
  germe, ses entrées et son code de boutique ; `KitComponents` et `KitSubdirectoryPass` nomment les recettes d'après le
  sous-dossier du Toolkit ; traductions en anglais et en français.
- `LootSheetPdf` : la fiche de production des tirages d'une commande en PDF, écrite à partir de `LootPrint`, par
  `phil/paged-media` quand il est installé.
- `LootDraw` et `LootDrawRepository` : les tirages dans la table Doctrine `tilttek_loot_draw`, leurs germes publiés une
  fois révélés, ou en mémoire pour les tests, réinitialisés avec le noyau ; `LootDrawRefused`.
- La recette Flex : le bundle enregistré et sa configuration copiée.
- La documentation : installation, configuration, tirage des commandes, dés physiques, résultats, écrans, fiche de
  production, exceptions, points d'extension, tests et référence.
- Les fichiers de la communauté : guide de contribution, code de conduite, politique de sécurité et licence MIT.
