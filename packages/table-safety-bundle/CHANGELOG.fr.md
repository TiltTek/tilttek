<!-- phil-dev source-sha256=8ab49efa98de5500e1c4801cdc452596a283b569c41bc39c5c456fa3be92f40b -->
# Journal des modifications

[English](CHANGELOG.md)

Tous les changements notables de `tilttek/table-safety-bundle` sont consignés dans ce fichier.

Les mises à jour suivent les principes de [Keep a CHANGELOG](https://keepachangelog.com/).

## Non publié

La prochaine version est la 0.5.1-alpha.

### Corrigé

- Après une installation, le contrôleur Stimulus des signaux n'était jamais chargé : chaque nouveau signal attendait que
  la page soit rechargée. Symfony Flex active maintenant le contrôleur, grâce au mot-clé `symfony-ux` ;
  StimulusBundle lui donne le nom que les pages emploient, `tilttek--table-safety--signals`, au lieu de
  `tilttek--table-safety-bundle--signals` ; et le bundle ajoute son dossier `assets/src` à AssetMapper. Voir
  [Le contrôleur des signaux](doc/fr/upgrading.md#le-contrôleur-des-signaux).
- La documentation installe les recettes du kit une à la fois, depuis l'adresse du kit PHIL UX, et dit que
  `symfony/http-client` est nécessaire : sa commande en nommait plusieurs et un kit que le Toolkit ne connaît pas, ce que
  `ux:install` refuse.

## 0.5.0-alpha - 2026-12-29

**À la mise à niveau** : sur MySQL et MariaDB, exécutez la migration que le prochain `doctrine:migrations:diff` écrit,
qui amène les identifiants et les codes à `utf8mb4_bin` et garde chaque ligne. Elle s'arrête si une table contient deux
identifiants qui ne diffèrent que par des espaces finales. Voir [De la 0.4 à la
0.5](doc/fr/upgrading.md#de-la-04-à-la-05). Sur PostgreSQL, il n'y a rien à exécuter.

### Sécurité

- Sur MySQL et MariaDB, les lignes et voiles, la séance zéro et les étoiles et souhaits d'`ann` ne sont plus lus,
  remplacés, exportés ou effacés comme ceux d'`Ann` ou d'`ánn` : les tables prenaient la collation par défaut du
  serveur, qui ignore la casse et les accents. `TableSafetyTables::configure()` prend la plateforme de la connexion, que
  l'écouteur de schéma donne.
- Sur MySQL et MariaDB, les lignes et voiles, la session zéro, les étoiles et souhaits et la place à la table de `ann`
  ne sont plus lus, comptés, exportés ni effacés comme ceux d'un membre dont l'identifiant ne diffère que par des
  espaces finales, que ces bases ignorent : les longueurs sont comparées aussi. Une ligne dont la clé est déjà celle de
  l'autre est refusée avec `InvalidAnswer`, que les formulaires montrent comme une erreur, et la sienne reste telle
  quelle.

## 0.4.0-alpha - 2026-12-26

Les réponses gagnent une place dans la base, ce qui demande une migration ; le renouvellement d'un abonnement est un
`POST` avec un jeton CSRF ; et `symfony/rate-limiter` est exigé : voir `doc/fr/upgrading.md`.

### Sécurité

- Purger les plus anciens étoiles et souhaits d'une séance, ou effacer un participant, resserrait les groupes du
  sommaire et montrait les étoiles et souhaits anonymes du participant qui attendait un groupe. Leur place est
  maintenant gardée, sans la référence ni le texte, jusqu'à la purge de la séance entière ; le rapport d'effacement dit
  `redacted`.
- Les réponses sont prises dans l'ordre où le stockage les a reçues, dans les colonnes `place`, `agreement_place` et
  `pact_place` : deux réponses de la même seconde, ou un participant qui avait répondu à la séance zéro bien avant ses
  lignes et voiles, pouvaient changer un sommaire déjà montré par les réponses d'une seule personne, et dire de qui
  elles venaient.
- Les boutons des signaux disent si le nom de qui en lève un est montré, et à qui, et envoient ce qu'ils ont dit : un
  signal levé depuis une page qui le disait anonyme le reste quand le meneur a depuis choisi des signaux nominatifs.
- L'écran de la table ne reçoit plus du fil les signaux discrets quand le meneur l'ouvre : `GET
  /table-safety/{table}/signals` ne les donne qu'avec `game-master=1`, que l'écran du meneur envoie.
- L'adresse où un participant revient après un signal ne contient plus son genre, comme `raised=not-okay`, qui restait
  dans l'historique du navigateur et le journal du serveur.
- Exige `symfony/rate-limiter` : sans lui, la cadence des signaux et les réponses à un point d'étape n'avaient aucune
  limite, et rien ne le disait.
- `/table-safety/{table}/subscription`, qui pose le témoin d'autorisation du hub, prend un `POST` avec un jeton CSRF
  plutôt qu'un `GET`.
- Exige `tilttek/table-safety` 0.6.0-alpha, sa dernière version de sécurité ; les versions antérieures ne sont plus
  acceptées.

### Modifié

- `cadence.answers` vaut 2 par défaut plutôt que 1 : un participant peut se raviser une fois. Les deux réponses
  comptent, puisqu'une réponse anonyme ne peut pas être remplacée.
- Les pages des alertes se suivent par la dernière alerte montrée, `?waiting=<identifiant>`, plutôt que par numéro.
- L'écran du meneur lit le fil toutes les 30 secondes en plus du hub, puisqu'un autre écran du même navigateur peut lui
  retirer ses signaux discrets (`doc/fr/real-time.md`).
- Les dépendances de développement prennent `phil/ux-kit-bundle` 0.11, la version mineure qui sort avec lui, et aucune
  plus ancienne.
- Les dépendances de développement acceptent `phil/privacy-bundle` 0.7, la version mineure qu'ouvre sa branche
  principale, ainsi que 0.6.

### Corrigé

- Après un changement des questions de la séance zéro par le meneur de jeu, un participant qui avait répondu à une
  question retirée ne pouvait plus rien enregistrer : chaque essai recevait 422. Le formulaire est maintenant rempli
  avec les réponses que les questions prennent encore.
- Une question écrite par le meneur a une clé faite de ses mots plutôt que de son rang : une nouvelle question ne prend
  plus les réponses données à celle qu'elle remplace. Une question écrite par l'application garde ses options quand les
  réglages sont enregistrés.
- Une séance zéro envoyée depuis une page ouverte avant que le meneur change les questions n'est plus enregistrée sous
  les nouvelles : elle est montrée de nouveau, avec la raison.
- L'export dit à quelle question du meneur chaque réponse a été donnée.
- Reformuler ou retirer un thème ne fait plus perdre les lignes, voiles et niveaux qui lui étaient donnés à la réponse
  suivante : ils sont montrés en dernier, à garder ou à retirer. Deux longs thèmes au même début ne prennent plus la
  même clé.
- Une page des alertes n'en saute plus quand d'autres sont vues entre-temps dans une autre fenêtre.
- Les signaux reçus ensemble sont annoncés ensemble aux lecteurs d'écran, plutôt que le dernier seul, et un écran quitté
  ne continue plus de renouveler son abonnement.
- Une séance zéro refusée par la bibliothèque le dit dans la langue de la page, plutôt qu'avec le texte anglais de
  l'exception.

## 0.3.1-alpha - 2026-12-22

### Modifié

- Les écrans suivent les nouveaux `Button` et `Alert` de `phil/ux-kit-bundle` : les signaux `x-card`, `open-door` et
  `not-okay` et l'alerte d'un point d'étape qui demande de l'attention sont en `danger`, qui remplace `destructive` ; la
  confirmation d'un formulaire enregistré et le refus d'une réponse, rendus avec la page, n'ont plus de rôle live.
- Les dépendances de développement prennent `phil/ux-kit-bundle` 0.10, la version mineure qui sort avec lui, et aucune
  plus ancienne.
- La page de la personne qui mène le jeu a un budget de requêtes dans les tests : treize, quel que soit le nombre
  d'alertes. Les exigences de développement prennent `phil/dev-tools` 0.9, qui les compte.

### Sécurité

- Exige `twig/twig` 3.32.1 : la version de sécurité de Twig du 2026-12-21 corrige les avis sur les versions antérieures,
  qui ne sont plus acceptées. Les avis corrigés : `CVE-2026-156287` (élevé), `CVE-2026-156288`, `CVE-2026-156285` et
  `CVE-2026-156286`.
- Exige `phil/content-warnings-bundle` 0.2.3-alpha, son dernier correctif de sécurité ; les versions antérieures ne sont
  plus acceptées.

## 0.3.0-alpha - 2026-12-18

Elle exige la prochaine version mineure de `tilttek/table-safety`,
`tilttek_table_safety_signal` gagne une colonne, et les étoiles et les souhaits ont besoin du `TableSessions` de
l'application.

### Sécurité

- Une réponse à un point d'étape envoie le point d'étape que montrait sa page, gardé dans la nouvelle colonne
  `check_in`, et ne compte que pour lui : la réponse d'un écran resté ouvert pendant que le meneur redemandait est
  refusée — la page dit pourquoi, un script reçoit 409 — et ne compte plus pour le nouveau point d'étape. Le décompte
  ne prend plus les réponses levées après le point d'étape à la seconde près, ce qui comptait celles du point d'étape
  précédent dans la même seconde (audit T-57, T-87).
- Les écrans savent si un point d'étape est ouvert sans lire ses réponses, et l'écran du meneur les compte dans la base,
  par le nouvel index sur `check_in` et `kind` : les réponses qui s'accumulent ne pèsent plus sur chaque écran de la
  table (audit T-15, T-20).
- Un participant donne une réponse à un point d'étape, `cadence.answers`, comptée pendant un jour sous le point d'étape
  et le participant, avec `symfony/rate-limiter` installé ; une réponse de plus est refusée, pour qu'une personne ne
  puisse faire pencher le décompte (audit T-15, T-20).
- Les étoiles et les souhaits ne sont gardés que pour une séance à laquelle le nouveau `TableSessions` de l'application
  dit que le participant a pris part, nommé dans `table_sessions` ; sans lui, chaque séance est inconnue et répond 404.
  La commande `tilttek:table-safety:purge-feedback` supprime les étoiles et les souhaits plus vieux que
  `feedback_retention`, 180 jours par défaut (audit T-26).
- Exige `phil/content-warnings-bundle` 0.2.2-alpha, son dernier correctif de sécurité ; les versions antérieures ne sont
  plus acceptées.
- Exige `tilttek/table-safety` 0.5.0-alpha, son dernier correctif de sécurité ; les versions antérieures ne sont plus
  acceptées.

### Ajouté

- `TableSessions` et `NoTableSessions` ; les options `table_sessions`, `cadence.answers` et `feedback_retention` ; la
  commande `tilttek:table-safety:purge-feedback`.

### Modifié

- `/table-safety/{table}/feedback/{session}` répond 404 pour une séance que le `TableSessions` de l'application ne
  confirme pas, et pour chaque séance sans lui.
- Une réponse à un point d'étape sans l'identifiant du dernier point d'étape de la table, `check_in`, est refusée.
- Les dépendances de développement prennent `phil/paged-media` 0.2, la version mineure publiée le 2026-12-16, et aucune
  plus ancienne.
- Les dépendances de développement prennent `phil/ux-kit-bundle`, le nouveau nom de `phil/ux-kit`, que les suggestions
  nomment aussi.

### Corrigé

- Lever un signal et en marquer un comme vu répondent avec `Vary: Accept`, puisque chacun choisit entre une
  redirection et du JSON d'après cet en-tête : un cache partagé ne sert plus l'une à une requête qui demandait l'autre.
  Leurs redirections sont aussi privées et jamais stockées.

## 0.2.0-alpha - 2026-12-16

Les sujets Mercure changent de nom à chaque période,
`tilttek_table_safety_feedback` gagne une colonne, et le bundle exige `tilttek/table-safety` 0.4.

### Sécurité

- Les sujets d'une table finissent par le numéro de leur période, longue de `mercure.subscription_lifetime` secondes,
  300 par défaut ; un signal va à ceux de la période où il est diffusé, et le jeton d'un abonnement expire avec sa
  période. Le contrôleur Stimulus renouvelle l'abonnement par `GET /table-safety/{table}/subscription`, qui vérifie de
  nouveau le rôle du lecteur : un meneur de jeu qui a perdu son rôle, ou un participant qui n'est plus à la table, cesse
  d'en recevoir les signaux en une durée au plus, quoi que fasse le hub d'une connexion déjà ouverte (audit T-14).
- L'écran du meneur de jeu liste les alertes pas encore vues, la plus ancienne d'abord, par pages de 50, quel que soit
  le nombre de signaux qui les ont suivies ; et un participant qui lève plus de signaux que `cadence` ne le permet, 10
  en 60 secondes par défaut, reçoit 429, avec `symfony/rate-limiter` installé (audit T-38).
- `DbalSignalStore::recent()` écarte dans sa requête les signaux de l'autre auditoire, avant la limite : les signaux
  discrets ne chassent plus ceux de la table de l'écran et du fil d'un participant (audit T-70, T-71).
- `DbalFeedbackStore` garde le moment des premières étoiles et des premiers souhaits de chaque participant,
  `first_given_at`, pour que le sommaire d'une séance garde la place de chacun quand il change ou retire ses réponses
  (audit T-40) ; sa migration est dans [Mettre à niveau](doc/fr/upgrading.md).
- Exige `symfony/form`, `symfony/http-foundation`, `symfony/http-kernel` et `symfony/routing` en 8.2.2 : les versions de
  sécurité de Symfony du 2026-12-16 corrigent les avis sur les versions antérieures, qui ne sont plus acceptées. Les
  avis corrigés : `symfony/form` `CVE-2026-151734` et `CVE-2026-149616` ; `symfony/http-foundation` `CVE-2026-149603`
  (élevé), `CVE-2026-149628` (élevé), `CVE-2026-151726` (élevé), `CVE-2026-149601`, `CVE-2026-149602`,
  `CVE-2026-149622`, `CVE-2026-151222` et `CVE-2026-150267` ; `symfony/http-kernel` `CVE-2026-149617` (élevé),
  `CVE-2026-149618`, `CVE-2026-149623`, `CVE-2026-149630`, `CVE-2026-149636`, `CVE-2026-149646`, `CVE-2026-150097` et
  `CVE-2026-151743` ; `symfony/routing` `CVE-2026-149619`, `CVE-2026-149620` et `CVE-2026-149621`.
- Exige `phil/content-warnings-bundle` 0.2.1-alpha, sa dernière version de sécurité ; les versions antérieures ne sont
  plus acceptées.
- Exige `tilttek/table-safety` 0.4.0-alpha, sa dernière version de sécurité ; les versions antérieures ne sont plus
  acceptées.

### Ajouté

- La route `tilttek_table_safety_subscription`, les options `mercure.subscription_lifetime` et `cadence`, et
  `symfony/rate-limiter` parmi les paquets suggérés.
- `SignalTopics::expiresAt()`, `SignalSubscriptions::renewIn()`, et les valeurs `renew-url` et `renew-in` du contrôleur
  Stimulus.

### Modifié

- `SignalTopics::topic()` et `SignalTopics::readBy()` prennent le moment de la période ; `MercureSignalObserver` et
  `SignalSubscriptions` prennent une horloge.
- `Views::live()` donne l'URL du renouvellement et le nombre de secondes que dure l'abonnement.

- Les dépendances de développement exigent Symfony UX 3.9 (`symfony/ux-twig-component`), pour son durcissement des
  requêtes auxquelles les composants répondent.
- Les prérequis de développement acceptent `phil/privacy-bundle` 0.4, la version mineure de sa branche principale et
  aucune plus ancienne, pour que le paquet s'installe seul à côté de ce bundle.
- Les dépendances de développement prennent `phil/ux-kit` 0.9, la version mineure publiée le 2026-12-11, et aucune plus
  ancienne.

## 0.1.2-alpha - 2026-11-25

### Modifié

- Le rapport de `TableSafetyPrivacy` désigne `tilttek_table_safety_signal` comme caviardée plutôt que pseudonymisée :
  l'effacement vide l'auteur d'un signal nommé et n'écrit aucun pseudonyme, et le signal reste jusqu'à la purge, sa
  table et son moment pouvant désigner le participant. La raison de chaque choix est dans
  [Vie privée](doc/fr/privacy.md).
- Les prérequis de développement acceptent `phil/privacy-bundle` 0.3 et `phil/ux-kit` 0.6, les versions publiées le
  2026-11-24, et aucune version antérieure, pour que le paquet s'installe seul à côté des versions publiées.

### Sécurité

- `twig/twig` 3.31.1 ou plus récent requis, pour les correctifs de sécurité de cette version : son bac à sable vérifie
  la politique à plus d'endroits, et un gabarit ne peut plus remplacer le contenu d'un `Markup`.

## 0.1.1-alpha - 2026-11-24

### Modifié

- Les prérequis de développement acceptent `phil/privacy-bundle` 0.2, sa dernière version mineure publiée, et aucune
  version antérieure, pour que le paquet s'installe seul à côté de la version publiée de ce bundle.
- Requiert la dernière version mineure de chaque dépendance : `doctrine/orm` 3.8, `doctrine/dbal` 4.6,
  `doctrine/doctrine-bundle` 3.4, `twig/twig` 3.31, `symfony/ux-twig-component` 3.8, `symfony/translation-contracts`
  3.8.

## 0.1.0-alpha - 2026-11-20

### Ajouté

- La configuration : le stockage, la connexion, l'accès, la mise en page, les valeurs par défaut d'une table, le hub
  Mercure, la conservation des signaux, le seuil des étoiles et des souhaits, le sous-dossier du kit et le type de la
  référence d'un participant.
- `TableAccess` et `NoTableAccess` : qui participe à une table et qui la mène, selon l'application.
- Les stockages sur Doctrine DBAL et les quatre tables, ajoutées au schéma que l'ORM génère par
  `TableSafetySchemaListener` ; les participations gardent le moment de la première réponse, `first_answered_at`, dont
  `doc/upgrading.md` décrit la migration.
- Les formulaires `ThemeAnswersType`, `SessionZeroType`, `StarsAndWishesType`, `SafetyToolsType` et `TableSettingsType`.
- Les écrans de la table, des réponses, de la séance zéro, des étoiles et des souhaits et du meneur de jeu, faits des
  recettes `Card`, `Badge`, `Button` et `Alert` du kit, qui fonctionnent sans JavaScript, en anglais et en français. Ce
  que la table a convenu est la liste protectrice pour le meneur de jeu, dès la première réponse et sans auteurs, et le
  résumé par groupes entiers du seuil des réponses pour les joueurs ; la séance zéro envoie un besoin de sécurité vers
  les limites et les voiles et vers la liste de consentement.
- Les routes des signaux : la levée, le fil et le marquage comme vu.
- `MercureSignalObserver` et `SignalSubscriptions` : les signaux poussés vers les sujets privés de leur table, avec des
  identifiants seulement ; un hub qui échoue, par URL ou intégré au serveur, est journalisé.
- Le contrôleur Stimulus `tilttek--table-safety--signals`, qui envoie les signaux en arrière-plan et annonce chaque
  nouveau signal.
- Les cartes imprimables d'une table — la carte X, la fiche des limites et des voiles et celle de la liste de
  consentement —, vierges, sous forme de page sans JavaScript et, avec `phil/paged-media`, en PDF par `SafetyCardsPdf`.
- La commande `tilttek:table-safety:purge-signals`.
- `TableSafetyPrivacy` : l'exportation et l'effacement d'un participant pour `phil/privacy-bundle`.
- Les fonctions Twig `table_safety_kit()` et `table_safety_tools()`.
- La recette Symfony Flex, dans `recipe/`.
- La documentation dans `doc/`, un fichier par sujet, indexée par le README.
- `CONTRIBUTING.md`, `SECURITY.md` et `CODE_OF_CONDUCT.md`.
