<!-- phil-dev source-sha256=d27a3d8722581e5813436c37fcbf99403ff3de970f8521d757c4dd1f8247934f -->
# Journal des modifications

[English](CHANGELOG.md)

Tous les changements notables de `tilttek/advent-calendar-bundle` sont consignés dans ce fichier.

Les mises à jour suivent les principes de [Keep a CHANGELOG](https://keepachangelog.com/).

## Non publié

La prochaine version est la 0.4.0-alpha.

### Modifié

- **Rupture :** `CalendarType` travaille sur un `CalendarData`, et non plus sur le `CalendarRecord` : un formulaire
  refusé changeait l'enregistrement, que tout `flush()` suivant de la requête gardait. Créez le formulaire avec
  `CalendarData::of($record)`, puis appelez `applyTo($record)`, ou `toRecord()` pour un nouveau calendrier.

### Corrigé

- La documentation installe les recettes du kit une à la fois, depuis l'adresse du kit PHIL UX, et dit que
  `symfony/http-client` est nécessaire : sa commande en nommait plusieurs et un kit que le Toolkit ne connaît pas, ce que
  `ux:install` refuse.
- Avec JavaScript, le refus d'ouvrir une case est annoncé dans la langue de la page, avec le jour où elle s'ouvre ou
  s'est fermée : il était en anglais, avec l'identifiant du calendrier. Un script à vous qui lisait le texte de `error`
  lit plutôt `state`. `symfony/translation-contracts` et `tilttek/advent-calendar` 0.3.1 sont maintenant exigés.

## 0.3.0-alpha - 2026-12-29

**À la mise à niveau** : sur MySQL et MariaDB, exécutez la migration que le prochain `doctrine:migrations:diff` écrit,
qui amène les identifiants et les codes à `utf8mb4_bin` et garde chaque ligne. Elle s'arrête si une table contient deux
identifiants qui ne diffèrent que par des espaces finales. Voir [Mise à niveau depuis la
0.2](doc/fr/database.md#mise-à-niveau-depuis-la-02). Sur PostgreSQL, il n'y a rien à exécuter.

### Modifié

- Les dépendances de développement prennent `symfony/dom-crawler`, avec lequel les essais fonctionnels lisent les pages.
- Les dépendances de développement prennent `phil/ux-kit-bundle` 0.11, la version mineure qui sort avec lui, et aucune
  plus ancienne.
- Les dépendances de développement acceptent `phil/privacy-bundle` 0.7, la version mineure qu'ouvre sa branche
  principale, ainsi que 0.6.

### Sécurité

- Sur MySQL et MariaDB, une case ouverte par `ann` ne l'est plus pour `Ann` ou `ánn`, qui ne pouvait pas l'ouvrir, et
  les ouvertures de l'un ne sont plus exportées ou effacées avec celles de l'autre : les tables prenaient la collation
  par défaut du serveur, qui ignore la casse et les accents. `AdventCalendarTables::configure()` prend la plateforme de
  la connexion, que l'écouteur de schéma donne.
- Sur MySQL et MariaDB, les cases ouvertes de `ann` ne sont plus lus, comptés, exportés ni effacés comme ceux d'un
  membre dont l'identifiant ne diffère que par des espaces finales, que ces bases ignorent : les longueurs sont
  comparées aussi. Une ligne dont la clé est déjà celle de l'autre est refusée avec `InvalidCalendar`, et la sienne
  reste telle quelle.

## 0.2.0-alpha - 2026-12-22

### Modifié

- L'alerte d'une ouverture refusée prend la variante `danger` du nouvel `Alert` de `phil/ux-kit-bundle`, qui remplace
  `destructive`.
- Les dépendances de développement prennent `phil/ux-kit-bundle` 0.10, la version mineure qui sort avec lui, et aucune
  plus ancienne.
- La page d'un calendrier a un budget de requêtes dans les tests : une seule, quel que soit le nombre de cases. Les
  exigences de développement prennent `phil/dev-tools` 0.9, qui les compte.

### Sécurité

- Exige `twig/twig` 3.32.1 : la version de sécurité de Twig du 2026-12-21 corrige les avis sur les versions antérieures,
  qui ne sont plus acceptées. Les avis corrigés : `CVE-2026-156287` (élevé), `CVE-2026-156288`, `CVE-2026-156285` et
  `CVE-2026-156286`.
- La colonne `surprise` de `tilttek_advent_calendar_opening`, facultative, garde ce que chaque case contenait à son
  ouverture : un calendrier reprogrammé ne révèle rien avant sa date. Générez la migration par
  `doctrine:migrations:diff`. L'export du membre la contient. Exige `tilttek/advent-calendar` 0.3.

## 0.1.4-alpha - 2026-12-18

### Modifié

- Les dépendances de développement prennent `phil/ux-kit-bundle`, le nouveau nom de `phil/ux-kit`, que les suggestions
  nomment aussi.

### Corrigé

- Chaque réponse à une ouverture porte `Vary: Accept`, puisque le contrôleur choisit entre HTML et JSON d'après cet
  en-tête : un cache partagé ne sert plus l'un à une requête qui demandait l'autre. La redirection après une ouverture
  sans script est aussi privée et jamais stockée.

## 0.1.3-alpha - 2026-12-16

### Modifié

- Les dépendances de développement exigent Symfony UX 3.9 (`symfony/ux-twig-component`), pour son durcissement des
  requêtes auxquelles les composants répondent.
- Les prérequis de développement acceptent `phil/privacy-bundle` 0.4, la version mineure de sa branche principale et
  aucune plus ancienne, pour que le paquet s'installe seul à côté de ce bundle.
- Les dépendances de développement prennent `phil/ux-kit` 0.9, la version mineure publiée le 2026-12-11, et aucune plus
  ancienne.

### Sécurité

- Exige `symfony/form`, `symfony/http-foundation`, `symfony/http-kernel` et `symfony/routing` en 8.2.2 : les versions de
  sécurité de Symfony du 2026-12-16 corrigent les avis sur les versions antérieures, qui ne sont plus acceptées. Les
  avis corrigés : `symfony/form` `CVE-2026-151734` et `CVE-2026-149616` ; `symfony/http-foundation` `CVE-2026-149603`
  (élevé), `CVE-2026-149628` (élevé), `CVE-2026-151726` (élevé), `CVE-2026-149601`, `CVE-2026-149602`,
  `CVE-2026-149622`, `CVE-2026-151222` et `CVE-2026-150267` ; `symfony/http-kernel` `CVE-2026-149617` (élevé),
  `CVE-2026-149618`, `CVE-2026-149623`, `CVE-2026-149630`, `CVE-2026-149636`, `CVE-2026-149646`, `CVE-2026-150097` et
  `CVE-2026-151743` ; `symfony/routing` `CVE-2026-149619`, `CVE-2026-149620` et `CVE-2026-149621`.

## 0.1.2-alpha - 2026-11-25

### Modifié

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
  `doctrine/doctrine-bundle` 3.4, `twig/twig` 3.31, `symfony/ux-twig-component` 3.8, `symfony/service-contracts` 3.8.

## 0.1.0-alpha - 2026-11-20

### Ajouté

- La configuration : le stockage, la connexion, le gestionnaire d'entités, le résolveur de membre, la mise en page, le
  sous-dossier du kit, la célébration, les calendriers et le type de la référence d'un membre pour
  `phil/privacy-bundle`.
- `MemberResolver`, `NoMember` et `Members` : le membre courant sous forme de référence stable, jamais d'adresse
  courriel.
- `CalendarCatalogue`, `ConfiguredCalendars` et `Calendars` : les calendriers de la configuration, vérifiés à la
  construction du conteneur, avant ceux de la base de données.
- `CalendarRecord`, `DoctrineCalendarCatalogue` et les formulaires `CalendarType` et `SurpriseType` : les calendriers
  qu'un site modifie par l'ORM, chacun vérifié par la bibliothèque quand il est soumis et quand il est lu.
- `DbalOpeningStore` et sa table, ajoutée au schéma que l'ORM génère par `OpeningsSchemaListener`, avec une clé primaire
  qui fait qu'une ouverture n'arrive qu'une fois et une colonne `delivered` qui garde dû le `BoxOpened` d'une ouverture
  jusqu'à ce qu'il ait été distribué sans exception ; `InMemoryOpenings` pour les tests. Le bundle requiert
  `tilttek/advent-calendar` `^0.2@dev`, dont l'`OpeningStore` garde la remise de chaque ouverture.
- L'écran d'un calendrier et l'ouverture d'une case, faits des recettes `Card`, `Badge`, `Button` et `Alert` du kit, qui
  fonctionnent sans JavaScript, en anglais et en français ; une ouverture refusée répond 409 avec sa raison.
- `Celebrations` et `CelebrationListener` : la première ouverture qu'annonce `BoxOpened`, célébrée par la `Celebration`
  du kit.
- Le contrôleur Stimulus `tilttek--advent-calendar--boxes`, qui ouvre une case en arrière-plan, y déplace le focus et
  l'annonce.
- Les commandes `tilttek:advent-calendar:list`, `tilttek:advent-calendar:show` et `tilttek:advent-calendar:check`.
- `AdventCalendarPrivacy` : l'exportation et l'effacement d'un membre pour `phil/privacy-bundle`.
- La fonction Twig `advent_calendar_kit()`.
- La recette Symfony Flex, dans `recipe/`.
- La documentation dans `doc/`, un fichier par sujet, indexée par le README.
- `CONTRIBUTING.md`, `SECURITY.md` et `CODE_OF_CONDUCT.md`.
