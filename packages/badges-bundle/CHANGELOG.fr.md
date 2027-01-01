<!-- phil-dev source-sha256=d6b833be164914d54299bbd50b891e0df3771d7e61192b4b2d173ca39cb5c42f -->
# Journal des modifications

[English](CHANGELOG.md)

Tous les changements notables de `tilttek/badges-bundle` sont consignés dans ce fichier.

Les mises à jour suivent les principes de [Keep a CHANGELOG](https://keepachangelog.com/).

## Non publié

La prochaine version est la 0.5.0-alpha.

**À la mise à niveau** : exécutez la migration que le prochain `doctrine:migrations:diff` écrit, qui ajoute une colonne
à `tilttek_badges_contribution` et garde chaque ligne : voir [Mise à niveau depuis la
0.4](doc/fr/database.md#mise-à-niveau-depuis-la-04). Enregistrez le service que demande un badge avec `limit`, `price`,
`requestable` ou `nominable`, ou retirez le réglage, avant de déployer : sans lui, le conteneur ne se compile plus. Voir
[Configuration](doc/fr/configuration.md#badges). Si le code d'un badge de la configuration contient un trait d'union, ses
attributions étaient gardées sous le code avec un trait de soulignement : renommez-le dans la colonne `badge` de
`tilttek_badges_award` et de `tilttek_badges_contribution`, et dans les listes de `tilttek_badges_profile`, ou écrivez le
trait de soulignement dans la configuration.

### Sécurité

- Refuse `tilttek/activity-bundle` avant la 0.3.1-alpha quand il est installé, dont l'export d'un membre pouvait perdre
  ses dernières entrées ; les versions antérieures ne sont plus acceptées.
- Les demandes et les nominations d'un membre partent avec son compte : quand l'application enregistre un
  `Tilttek\Badges\Contract\ClaimStore`, l'export les énumère, sans nommer personne d'autre, et l'effacement les
  supprime et retire le nom du membre des décisions qu'il a prises.
- L'export d'un membre énumère les contributions de son activité aux badges, y compris ceux qu'il n'a pas encore
  obtenus, avec le code d'un badge caché : l'effacement les supprimait et l'export ne les montrait pas.
- Le profil est verrouillé pendant qu'un membre change ce qu'il montre : un badge caché dans un onglet ne revient plus
  par un autre.

### Ajouté

- Le critère `distinct` de `tilttek/badges` 0.5, dont la colonne `mark` garde les marques.
- Des badges remis par code QR à un événement : un code par badge, accepté entre les dates de son réglage `scan`, une fois
  par membre. Un visiteur crée son compte et reçoit le badge dont il a lu le code. Les codes qui ne donnent rien ont tous
  la même réponse, et sont limités. Désactivé au départ, sous `scan_codes`. Voir
  [Des badges remis par code QR](doc/fr/scan-codes.md).

### Modifié

- Exige `tilttek/badges` 0.5, la version mineure qu'ouvre sa branche principale, et aucune plus ancienne.
- Les dépendances de développement acceptent `tilttek/activity` 0.2, la version mineure qu'ouvre sa branche
  principale, ainsi que 0.1.

### Corrigé

- Le code d'un badge avec un trait d'union, `met-2027`, est gardé tel que l'écrit la configuration : il devenait
  `met_2027`.
- Les réglages `limit`, `price`, `requestable` et `nominable` d'un badge sont refusés à la compilation du conteneur quand
  il manque le service qu'ils demandent : ils étaient acceptés sans effet, et un badge avec `limit` n'allait à personne.
  `Team` et `Holders` arrivent maintenant aux badges quand l'application les enregistre.
- Dans la vue d'ensemble, chaque barre de progression porte le nom de son badge pour un lecteur d'écran, et un badge
  obtenu le dit en mots, en anglais et en français, et non plus seulement par une classe ou « ×2 ».
- L'export d'un membre dit quand il a autorisé chaque application, sous `grants`.

## 0.4.0-alpha - 2026-12-29

**À la mise à niveau** : sur MySQL et MariaDB, exécutez la migration que le prochain `doctrine:migrations:diff` écrit,
qui amène les identifiants et les codes à `utf8mb4_bin` et garde chaque ligne. Elle s'arrête si une table contient deux
identifiants qui ne diffèrent que par des espaces finales. Voir [Mise à niveau depuis la
0.3](doc/fr/database.md#mise-à-niveau-depuis-la-03). Sur PostgreSQL, il n'y a rien à exécuter.

### Sécurité

- Refuse `tilttek/activity-bundle` avant la 0.3.0-alpha quand il est installé, où MySQL et MariaDB prenaient pour un
  seul deux membres dont les identifiants diffèrent par la casse ou les accents ; les versions antérieures ne sont plus
  acceptées.
- Sur MySQL et MariaDB, les badges, le profil et les consentements d'`ann` ne sont plus lus, remplacés, exportés ou
  effacés comme ceux d'`Ann` ou d'`ánn`, dont une application autorisée par `ann` pouvait lire les badges : les tables
  prenaient la collation par défaut du serveur, qui ignore la casse et les accents. `BadgesTables::configure()` prend la
  plateforme de la connexion, que l'écouteur de schéma donne.
- Sur MySQL et MariaDB, les badges, la progression, le profil et les consentements de `ann` ne sont plus lus, comptés,
  exportés ni effacés comme ceux d'un membre dont l'identifiant ne diffère que par des espaces finales, que ces bases
  ignorent : les longueurs sont comparées aussi. Une ligne dont la clé est déjà celle de l'autre est refusée avec
  `IdentifierTaken`, et la sienne reste telle quelle. Une projection le journalise comme une erreur, saute l'attribution
  et continue pour les autres ; corrigez l'un des deux identifiants, puis reconstruisez-la. Toute autre erreur l'arrête
  encore.

## 0.3.4-alpha - 2026-12-26

### Modifié

- Les dépendances de développement nomment `phil/bench`, qui exécute les bancs d'essai.

### Sécurité

- Refuse `phil/open-badges-bundle` avant la 0.2 et `phil/open-badges` avant la 0.7 quand ils sont installés : les
  versions antérieures pouvaient montrer comme valide un badge révoqué ou modifié, quand un document sécurisé par une
  preuve Data Integrity avait des clés qui disent autre chose que ce que son émetteur a signé.

## 0.3.3-alpha - 2026-12-22

### Modifié

- Exige `tilttek/badges` 0.4, la version mineure publiée le 2026-12-15, et aucune plus ancienne.
- L'aperçu des badges d'un membre a un budget de requêtes dans les tests : une pour les attributions, puis une par
  critère qui lit l'activité. Les exigences de développement prennent `phil/dev-tools` 0.9, qui les compte.

### Sécurité

- Refuse `twig/twig` avant la 3.32.1 quand il est installé : la version de sécurité de Twig du 2026-12-21 corrige les
  avis sur les versions antérieures, qui ne sont plus acceptées. Les avis corrigés : `CVE-2026-156287` (élevé),
  `CVE-2026-156288`, `CVE-2026-156285` et `CVE-2026-156286`.

## 0.3.2-alpha - 2026-11-25

### Sécurité

- `twig/twig` antérieur à 3.31.1 refusé, pour les correctifs de sécurité de cette version : son bac à sable vérifie la
  politique à plus d'endroits, et un gabarit ne peut plus remplacer le contenu d'un `Markup`.

## 0.3.1-alpha - 2026-11-24

### Modifié

- Requiert la dernière version mineure de chaque dépendance : `doctrine/orm` 3.8, `doctrine/dbal` 4.6,
  `doctrine/doctrine-bundle` 3.4, `twig/twig` 3.31, `symfony/translation-contracts` 3.8.

## 0.3.0-alpha - 2026-11-15

Le retour de `BadgeCredentials::issue()` change.

### Modifié

- `BadgeCredentials::issue()` renvoie le `Phil\OpenBadgesBundle\Application\SecuredCredential` de
  `phil/open-badges-bundle` : son contenu, un JSON Web Token compact ou le JSON du document avec sa preuve, son type de
  média et son nom de fichier. `BadgeCredentials::mediaType()` est retirée : le type de média est celui de
  l'attestation.

### Corrigé

- `BadgeCredentials::issue()` émet l'attribution du badge qui porte le numéro le plus élevé, plutôt que la dernière
  attribution par moment : deux attributions d'un badge répétable qui partagent un moment, ou un badge attribué à la
  main avec un moment antérieur à une attribution de l'activité, donnent maintenant l'attestation de la dernière
  attribution que le membre a gagnée.

## 0.2.0-alpha - 2026-11-14

### Modifié

- `DbalAwardStore` implémente les avis d'`AwardStore` : la colonne `notice` de `tilttek_badges_award` contient `awarded`
  pour une attribution dont l'événement est encore dû et `revoked` pour une attribution retirée dont l'événement est
  encore dû. Une table existante reçoit la colonne par la prochaine migration de l'application.
- `DbalAwardStore::withdraw()` marque l'attribution comme retirée en une seule instruction conditionnelle, que son
  propre événement ait été distribué ou non : une attribution retirée pendant qu'un autre processus distribue son
  `BadgeAwarded` laisse toujours un `BadgeRevoked` dû, plutôt que d'être supprimée sans événement à distribuer.
- `BadgeAwarded` et `BadgeRevoked` sont distribués au moins une fois : un écouteur qui a échoué est rappelé quand
  l'entrée est remise de nouveau à la projection, avant la prochaine activité du membre, ou par
  `BadgeProjection::deliver()`. Les écouteurs doivent être idempotents.
- Le bundle requiert `tilttek/badges` `^0.2@dev`, dont `DbalAwardStore` implémente les avis d'`AwardStore`.

### Corrigé

- `BadgesPrivacy` implémente `Phil\PrivacyBundle\Application\Contract\PersonalDataExporter` et `PersonalDataEraser`, les
  interfaces qu'expose `phil/privacy-bundle`, et le bundle l'enregistre quand elles existent : l'exportation et
  l'effacement d'un membre l'atteignent maintenant.

## 0.1.0-alpha - 2026-11-11

### Ajouté

- `DbalProgressStore`, `DbalAwardStore`, `DbalProfileStore` et `DbalGrantStore`, et `Rows` : les quatre stockages de
  `tilttek/badges` sur Doctrine DBAL, chaque ligne insérée une seule fois par une instruction qui n'écrit rien quand
  elle est déjà là — `ON CONFLICT DO NOTHING`, `INSERT IGNORE`, `INSERT OR IGNORE` —, les dates en UTC.
- `BadgesTables` et `BadgesSchemaListener` : les tables `tilttek_badges_contribution`, `tilttek_badges_award`,
  `tilttek_badges_profile` et `tilttek_badges_grant`, ajoutées au schéma que l'ORM génère pour leur connexion.
- `DispatchingObserver`, `BadgeAwarded` et `BadgeRevoked` : les événements distribués quand l'activité fait gagner un
  badge ou qu'une annulation en retire un.
- `BadgeCredentials` : la dernière attribution du badge d'un membre émise comme attestation Open Badges 3.0 de
  `phil/open-badges`, sa réalisation identifiée par l'URL configurée et traduite dans la langue du membre, sécurisée —
  comme JSON Web Token ou avec une preuve Data Integrity — par l'émetteur que configure `phil/open-badges-bundle`, et le
  type de média de ce qu'elle renvoie.
- `TilttekBadgesBundle` et sa configuration `tilttek_badges` : le stockage, Doctrine ou mémoire, la connexion, le fuseau
  horaire des séries et des périodes, les badges et leurs critères — vérifiés à la compilation du conteneur —, le nom de
  la projection, la taille d'une vitrine, la borne des attributions qu'apporte une activité, le domaine de traduction
  des textes des badges, l'URL de réalisation des attestations Open Badges — refusée quand `phil/open-badges-bundle`
  n'est pas enregistré —, et le type de membre que représente une personne concernée. Les stockages en mémoire sont
  étiquetés `kernel.reset`. La projection oublie sa reprise quand le noyau se réinitialise.
- `BadgesServices` : les stockages, le catalogue, l'évaluateur avec les `Measures` de l'application quand elle les
  définit, `Badges`, et la projection étiquetée `tilttek_activity.projection`.
- `BadgesExtension` et les gabarits `@TilttekBadges/showcase.html.twig` et `@TilttekBadges/overview.html.twig` : les
  fonctions Twig `tilttek_badges_showcase`, `tilttek_badges_overview` et `tilttek_badges_domain`, le titre, la vitrine
  et les badges montrés, et la progression vers chaque badge, traduits dans le domaine configuré.
- `AwardCommand`, `RevokeCommand` et `ListCommand` : `tilttek:badges:award`, `tilttek:badges:revoke` et
  `tilttek:badges:list`.
- `BadgesPrivacy` : le module `tilttek_badges` de `phil/privacy-bundle`, qui exporte les attributions, le profil et les
  consentements d'un membre, et les efface avec les contributions de son activité.
- La documentation dans `doc/`, un fichier par sujet, indexée par le README.
- `CONTRIBUTING.md`, `SECURITY.md` et `CODE_OF_CONDUCT.md`.
