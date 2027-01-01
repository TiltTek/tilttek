<!-- phil-dev source-sha256=fa045c85f4a05839a989f95b1130e46bd72c17491bae78ff078b94617d4ea7c7 -->
# Journal des modifications

[English](CHANGELOG.md)

Tous les changements notables de `tilttek/activity-bundle` sont consignés dans ce fichier.

Les mises à jour suivent les principes de [Keep a CHANGELOG](https://keepachangelog.com/).

## Non publié

La prochaine version est la 0.3.1-alpha.

### Modifié

- Exige `tilttek/activity` 0.2, la version mineure qu'ouvre sa branche principale, et aucune plus ancienne.
- `tilttek:activity:status` dit « Positions behind », ce qu'elle mesure vraiment, et que les entrées au-dessus d'une
  position manquante ne comptent pas avant la fin de `gap_wait`. Un script qui lit le titre de la colonne doit suivre.
- `tilttek:activity:import-configuration` dit de quel côté un abonnement demande le consentement des membres.
- La documentation dit quoi faire des gestes encore en file quand un membre est effacé, et de celui qu'on renvoie et dont
  ce membre était l'objet, et d'effacer le journal avant ce qui en a été dérivé.

### Corrigé

- Deux rattrapages d'une projection au même moment, par deux requêtes, deux *workers* ou une commande, n'appliquent plus
  deux fois les mêmes entrées : `lock_factory` nomme la fabrique de verrous de Symfony qui les sépare, `lock.factory` par
  défaut. `symfony/lock` est maintenant exigé. Avec plusieurs serveurs, donnez-lui un magasin qu'ils partagent.
- L'envoi d'un webhook dont l'entrée a été effacée à la fin du journal n'est plus repris sans fin : le `max_retries` du
  transport s'applique, et chaque reprise attend `gap_wait`.
- `tilttek:activity:catch-up` continue après l'échec d'une projection, la nomme et se termine en erreur.
- Les commandes écrivent « 1 entry applied. » au singulier.

### Sécurité

- L'export d'un membre ne perd plus ses dernières entrées quand un autre membre a été effacé, ou une transaction
  annulée, quelques secondes avant.

## 0.3.0-alpha - 2026-12-29

**À la mise à niveau** : sur MySQL et MariaDB, exécutez la migration que le prochain `doctrine:migrations:diff` écrit,
qui amène les identifiants à `utf8mb4_bin` et garde chaque ligne. Voir [Mise à niveau depuis la
0.2](doc/fr/database.md#mise-à-niveau-depuis-la-02). Sur PostgreSQL, il n'y a rien à exécuter.

### Sécurité

- Sur MySQL et MariaDB, le journal d'`ann` n'est plus lu, exporté ou effacé avec celui d'`Ann` ou d'`ánn`, et un geste
  dont la clé ne diffère d'une autre que par la casse ou les accents est enregistré : les tables prenaient la collation
  par défaut du serveur, qui ignore la casse et les accents. `ActivityTables::configure()` prend la plateforme de la
  connexion, que l'écouteur de schéma donne.
- Sur MySQL et MariaDB, les gestes d'un membre ou d'un objet ne sont plus pris pour ceux d'un identifiant qui ne diffère
  que par des espaces finales, que ces bases ignorent : les longueurs sont comparées aussi.

## 0.2.5-alpha - 2026-12-18

### Modifié

- Accepte `phil/url` 0.3, la version mineure qu'ouvre sa branche principale, ainsi que 0.2.

### Sécurité

- Refuse `symfony/webhook` avant la 8.2.2 quand il est installé : le paquet s'en sert à l'exécution quand l'application
  l'a, et les versions de sécurité de Symfony du 2026-12-16 corrigent les avis sur les versions antérieures, qui ne sont
  plus acceptées. Les avis corrigés : `symfony/webhook` `CVE-2026-149651`.

## 0.2.4-alpha - 2026-12-16

### Modifié

- `ActivityWebhooks` met sur le bus un `Infrastructure\Webhook\DeliverActivityWebhook` — le nom de l'abonnement et
  la position de l'entrée — au lieu d'un `SendWebhookMessage` ; `DeliverActivityWebhookHandler` l'envoie par le
  `webhook.transport` du composant Webhook. Routez `DeliverActivityWebhook` vers le transport asynchrone à la place
  de `SendWebhookMessage`. `ActivityWebhookEvents` décide de ce qu'un abonnement peut apprendre ; `ActivityWebhooks`
  le reçoit à la place de l'accord et de la sorte des membres.
- Exige `phil/url` 0.2, la version mineure publiée le 2026-12-15, et aucune plus ancienne.

### Sécurité

- Une livraison en attente dans la file ne part plus après le retrait de l'accord de son membre : le gestionnaire relit
  l'entrée et redemande les accords, les membres hors jeu et les effacements juste avant l'envoi, et le message en
  file ne contient ni le membre ni le secret. Une entrée que le journal ne peut pas encore lire fait échouer le
  message, que Messenger réessaie (audit T-19).
- `tilttek:activity:import-configuration` refuse deux abonnements dont les noms donnent les mêmes variables
  d'environnement, comme `a-b` et `a_b`, au lieu de donner un YAML qui les envoie tous deux au même destinataire avec
  le même secret ; `ActivityConfiguration::toYaml()` lève une `InvalidArgumentException` (audit T-25).
- Un membre hors jeu n'est plus envoyé comme objet du geste d'un autre membre : l'objet est envoyé à null, comme pour
  un membre qui n'a pas donné son accord, quel que soit l'accord demandé par l'abonnement (audit T-78).

## 0.2.3-alpha - 2026-12-11

### Ajouté

- `rules` : ce que le journal croit de chaque verbe, par motif — `source`, `min`, `max`, `measure`, `max_step` —,
  vérifié à la compilation du conteneur.
- `out_of_play` et l'étiquette `tilttek_activity.out_of_play` : les membres qui ne gagnent rien et n'apparaissent dans
  aucun classement, donnés au `Journal` et au `Projector` par le service public `OutOfPlay`.
- `webhooks` : des abonnements avertis des gestes des verbes choisis, envoyés par
  `Infrastructure\Webhook\ActivityWebhooks` en `SendWebhookMessage` signés du composant Webhook de Symfony sur un bus
  Messenger, avec un corps d'identifiants qui suit Standard Webhooks ; l'accord de chaque membre demandé par
  `WebhookConsent`, que personne ne donne par défaut.
- `tilttek:activity:export-configuration` et `tilttek:activity:import-configuration` : les verbes, les règles et les
  abonnements portés d'un site d'essai au site en ligne en JSON ; l'import liste les différences, donne le YAML qui
  déclare la même chose, et échoue sur une différence avec `--check`.
- `DbalActivityLog::highestQuantity()`.
- `symfony/remote-event`, `symfony/webhook` et `symfony/yaml` dans les dépendances de développement, les deux derniers
  suggérés.

### Modifié

- Exige `tilttek/activity` 0.1.2.

## 0.2.2-alpha - 2026-12-08

### Modifié

- `DbalActivityLog` sans horloge mesure l'âge d'un trou sur l'horloge globale de Symfony, `Clock::get()`, et non plus
  sur celle du système. `symfony/clock` passe des dépendances de développement aux dépendances.

### Corrigé

- `tilttek:activity:rebuild --since` lit une date sans décalage en UTC, le fuseau du journal, et non plus dans celui de
  PHP : sous America/Toronto, `--since=2026-11-02` laissait de côté les entrées des cinq premières heures de ce jour.

## 0.2.1-alpha - 2026-11-24

### Modifié

- Requiert la dernière version mineure de chaque dépendance : `doctrine/orm` 3.8, `doctrine/dbal` 4.6,
  `doctrine/doctrine-bundle` 3.4.

## 0.2.0-alpha - 2026-11-14

### Modifié

- `DbalActivityLog` attend une position prise par une transaction pas encore validée : `read()` ne remet aucune entrée
  au-delà d'une position manquante, et `lastPosition()` est la position juste en dessous, jusqu'à ce que l'entrée
  au-dessus ait été écrite il y a `gap_wait`, pour qu'un rattrapage n'avance plus un point de reprise au-delà d'une
  entrée validée plus tard. Il prend une horloge et l'attente.
- `DbalActivityLog::append()` et `cancel()` lisent l'entrée déjà présente avant d'insérer : un geste enregistré de
  nouveau ne prend aucune position.
- `MessengerProjections` implémente `ResumableObserver` : une entrée enregistrée ou annulée de nouveau renvoie son
  message à chaque projection encore en retard sur elle, le projecteur donné, pour qu'un message perdu après l'écriture
  de l'entrée soit rattrapé par la requête répétée.
- Le bundle requiert `tilttek/activity` `^0.1.1@dev`, dont `MessengerProjections` implémente `ResumableObserver`.

### Ajouté

- L'option `gap_wait`, `PT10S` par défaut.

### Corrigé

- `ActivityPrivacy` implémente `Phil\PrivacyBundle\Application\Contract\PersonalDataExporter` et `PersonalDataEraser`,
  les interfaces qu'expose `phil/privacy-bundle`, et le bundle l'enregistre quand elles existent : l'exportation et
  l'effacement d'un membre l'atteignent maintenant.

## 0.1.0-alpha - 2026-11-11

### Ajouté

- `DbalActivityLog` : le journal sur Doctrine DBAL, chaque entrée écrite une seule fois par `ON CONFLICT DO NOTHING`,
  `INSERT IGNORE` ou `INSERT OR IGNORE` et relue, les filtres en SQL avec les préfixes de verbes comparés par
  `SUBSTRING`, des totaux sans les activités annulées, l'effacement en une seule transaction, les dates en UTC, les
  lignes illisibles refusées.
- `DbalCheckpoints` : le point de reprise de chaque projection, mis à jour ou inséré, une course d'insertion perdue mise
  à jour.
- `ActivityTables` : les tables `tilttek_activity_entry` — une position auto-incrémentée, un index unique sur la clé
  d'idempotence et le type, des index sur le membre, l'objet et le verbe avec le moment — et
  `tilttek_activity_checkpoint` ; `ActivitySchemaListener` les ajoute au schéma que l'ORM génère pour la connexion du
  journal.
- `TilttekActivityBundle`, alias `tilttek_activity` : le stockage (`doctrine` ou `memory`), la connexion DBAL, les
  verbes déclarés, vérifiés à la compilation du conteneur, la taille des lots, la façon dont les projections suivent le
  journal — `live` dans la requête par défaut, `messenger` ou `manual` —, le bus de leurs messages, la fenêtre dans
  laquelle doit tomber le moment d'un geste (`dates.past`, `dates.ahead`) et le type d'une référence de membre. Le
  journal et les points de reprise en mémoire sont étiquetés `kernel.reset`.
- Les services : `Journal` avec l'horloge de l'application, les verbes déclarés et les observateurs étiquetés
  `tilttek_activity.observer` ; `Projections` à partir des services étiquetés `tilttek_activity.projection` ;
  `Projector` ; `LiveProjections` ; projections et observateurs autoconfigurés par leurs interfaces.
- `MessengerProjections`, `CatchUpProjection` et `CatchUpProjectionHandler` : les projections tenues à jour hors de la
  requête, un message par projection et par entrée qui ne porte que le nom de la projection et la position de l'entrée,
  le journal comme boîte d'envoi et les points de reprise comme boîte de réception, pour qu'un message perdu soit
  rattrapé et qu'un message traité deux fois n'applique rien.
- Les commandes `tilttek:activity:catch-up`, `tilttek:activity:rebuild` (avec `--since`) et `tilttek:activity:status`,
  quand la Console est installée.
- `ActivityPrivacy` : l'exportation et l'effacement de l'activité d'un membre pour `phil/privacy-bundle`, quand il est
  installé.
- La documentation dans `doc/`, un fichier par sujet, indexée par le README.
- `CONTRIBUTING.md`, `SECURITY.md` et `CODE_OF_CONDUCT.md`.
