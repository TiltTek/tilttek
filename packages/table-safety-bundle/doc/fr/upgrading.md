<!-- phil-dev source-sha256=eab3487270270e0f9fcd50090a41b5968c6aec8987f91fa5d7fba64d69488b49 -->
# Mettre à niveau

## Le contrôleur des signaux

Jusqu'à la 0.5.1, une installation ne reliait pas le contrôleur des signaux, et les alertes n'arrivaient qu'au
rechargement suivant. Mettez le paquet à jour avec Composer : Symfony Flex écrit le contrôleur dans
`assets/controllers.json`. Sans Flex, ajoutez l'entrée de [Le contrôleur](installation.md#le-contrôleur). Il n'y a aucune
migration.

Une application qui reliait elle-même le contrôleur retire son propre enregistrement, qui en ferait un second, et tout
chemin vers le dossier `assets` du bundle dans la configuration d'AssetMapper. Un gabarit à elle qui nomme
`tilttek--table-safety-bundle--signals` prend `tilttek--table-safety--signals`.

Vérifiez-le ensuite sur deux écrans : un signal levé sur l'un apparaît sur l'autre sans rechargement.

## De la 0.4 à la 0.5

Avant la 0.5, les tables que `doctrine:migrations:diff` créait sur MySQL et MariaDB prenaient la collation par défaut du
serveur, `utf8mb4_0900_ai_ci` sur MySQL 8, qui ignore la casse et les accents. Les identifiants et les codes prennent
maintenant `utf8mb4_bin` : `doctrine:migrations:diff` écrit la migration, `doctrine:migrations:migrate` l'exécute, et
chaque ligne est gardée. Elle a été essayée sur MySQL 8.4 et MariaDB 11.8. MySQL réécrit les tables et retient les
écritures pendant ce temps : choisissez un moment calme pour les grandes. Sur PostgreSQL et SQLite, qui comparent déjà
les octets, il n'y a rien à exécuter.

Sans l'ORM, amenez chaque table à ses nouvelles colonnes dans une migration de l'application :

```php
use Doctrine\DBAL\Schema\Schema;
use Tilttek\TableSafetyBundle\Infrastructure\Doctrine\TableSafetyTables;

$manager = $connection->createSchemaManager();
$tables = TableSafetyTables::configure(Schema::editor()->create(), platform: $connection->getDatabasePlatform())->getTables();

foreach ($tables as $table) {
    $name = $table->getObjectName()->getUnqualifiedName()->getValue();
    $current = $manager->introspectTableByUnquotedName($name);
    $manager->alterTable($manager->createComparator()->compareTables($current, $table));
}
```

**`utf8mb4_bin` ignore les espaces à la fin d'un texte.** Le bundle compare aussi les longueurs : de deux membres dont
les identifiants ne diffèrent que par ces espaces, aucun ne lit, ne remplace ni n'efface ce qui est à l'autre. Une table
garde un seul des deux sous une clé : écrire le second lève `InvalidAnswer`, et la ligne du premier reste telle quelle.
Si une table contient les deux sous une même clé, la migration s'arrête sur `Duplicate entry` sans perdre de ligne ;
renommez ou supprimez celle qui a les espaces, puis relancez-la. Cette requête les trouve ; posez-la à chaque table et
colonne qui nomme un membre :

```sql
SELECT participant FROM tilttek_table_safety_participation WHERE participant LIKE '% ';
```

**Ce que la collation avait déjà confondu reste à réparer.** Seuls les membres dont les identifiants diffèrent par la
casse ou les accents sont concernés, jamais les nombres ni les UUID écrits d'une seule façon. Cette requête les liste,
`app_user` et `id` étant la table et la colonne des comptes de l'application ; sur MariaDB, nommez plutôt la collation
par défaut du serveur :

```sql
SELECT GROUP_CONCAT(id) FROM app_user GROUP BY id COLLATE utf8mb4_0900_ai_ci HAVING COUNT(*) > 1;
```

Les deux personnes d'une paire partageaient une seule ligne à une table : les lignes et voiles, la liste, la séance
zéro, les étoiles et souhaits de la dernière à répondre remplaçaient ceux de l'autre, et un export ou un effacement
touchait les deux. La ligne reste sous l'identifiant qu'elle porte ; l'autre personne n'a plus de réponse. Demandez aux
deux de répondre de nouveau avant la prochaine séance, et de relire ce que la page leur montre.

## Les places des réponses

`tilttek_table_safety_feedback` gagne une colonne, `place`, et `tilttek_table_safety_participation` deux,
`agreement_place` et `pact_place` : le rang où chaque réponse est arrivée, que suivent les sommaires de
`tilttek/table-safety` 0.6. Un index unique sur chacune empêche deux réponses qui arrivent ensemble d'en partager une :
le bundle récrit la seconde, sauf dans une transaction de l'application, qui reçoit l'exception.

Une migration les ajoute et les remplit dans l'ordre que les sommaires avaient jusqu'ici, pour qu'aucun ne change : par
le moment de la première réponse, puis par participant. Deux réponses de la même seconde suivent la collation de la
base, et peuvent changer de place une fois. La première requête supprime les séances où personne n'a laissé d'étoile ni
de souhait, que les versions antérieures gardaient. Une ligne vide d'une autre séance reste, comme la place qu'elle est,
jusqu'à la fin de `feedback_retention`. Sur MySQL, le `NOT NULL` s'écrit `MODIFY place INT NOT NULL`.

```php
public function up(Schema $schema): void
{
    $this->addSql(<<<'SQL'
        DELETE FROM tilttek_table_safety_feedback WHERE (table_ref, session) IN (SELECT table_ref, session
            FROM (SELECT table_ref, session FROM tilttek_table_safety_feedback GROUP BY table_ref, session HAVING MAX(CASE WHEN feedback = '{"stars":[],"wishes":[]}' THEN 0 ELSE 1 END) = 0) empty_sessions)
        SQL);
    $this->addSql('ALTER TABLE tilttek_table_safety_feedback ADD place INT DEFAULT NULL');
    $this->addSql(<<<'SQL'
        UPDATE tilttek_table_safety_feedback SET place =
            (SELECT ranked.place
            FROM (SELECT table_ref, session, participant, ROW_NUMBER() OVER (PARTITION BY table_ref, session ORDER BY first_given_at, participant) AS place
                FROM tilttek_table_safety_feedback)
            ranked WHERE ranked.table_ref = tilttek_table_safety_feedback.table_ref AND ranked.session = tilttek_table_safety_feedback.session AND ranked.participant = tilttek_table_safety_feedback.participant)
        SQL);
    $this->addSql('ALTER TABLE tilttek_table_safety_feedback ALTER place SET NOT NULL');
    $this->addSql('CREATE UNIQUE INDEX tilttek_table_safety_feedback_place ON tilttek_table_safety_feedback (table_ref, session, place)');
    $this->addSql('ALTER TABLE tilttek_table_safety_participation ADD agreement_place INT DEFAULT NULL');
    $this->addSql('ALTER TABLE tilttek_table_safety_participation ADD pact_place INT DEFAULT NULL');
    $this->addSql(<<<'SQL'
        UPDATE tilttek_table_safety_participation SET agreement_place =
            (SELECT ranked.place
            FROM (SELECT table_ref, participant, ROW_NUMBER() OVER (PARTITION BY table_ref ORDER BY first_answered_at, participant) AS place
                FROM tilttek_table_safety_participation WHERE lines_and_veils <> '{}' OR consent <> '{}')
            ranked WHERE ranked.table_ref = tilttek_table_safety_participation.table_ref AND ranked.participant = tilttek_table_safety_participation.participant)
        SQL);
    $this->addSql(<<<'SQL'
        UPDATE tilttek_table_safety_participation SET pact_place =
            (SELECT ranked.place
            FROM (SELECT table_ref, participant, ROW_NUMBER() OVER (PARTITION BY table_ref ORDER BY first_answered_at, participant) AS place
                FROM tilttek_table_safety_participation WHERE session_zero <> '{}')
            ranked WHERE ranked.table_ref = tilttek_table_safety_participation.table_ref AND ranked.participant = tilttek_table_safety_participation.participant)
        SQL);
    $this->addSql('CREATE UNIQUE INDEX tilttek_table_safety_participation_agreement ON tilttek_table_safety_participation (table_ref, agreement_place)');
    $this->addSql('CREATE UNIQUE INDEX tilttek_table_safety_participation_pact ON tilttek_table_safety_participation (table_ref, pact_place)');
}
```

Une séance zéro enregistrée à partir de maintenant contient le texte des questions du meneur, dans la même colonne : une
version antérieure du bundle ne la lit plus.

## Les signaux nommés à qui la page le dit

Chaque formulaire de `_signal_buttons.html.twig` envoie `named` : `table`, `game-master`, ou vide, à qui la page a dit
que le nom serait montré. Une application qui remplace le gabarit, ou qui lève des signaux par son propre script,
l'envoie aussi : sans lui, chaque signal est anonyme. Le gabarit prend maintenant les réglages de la table, `settings`.

`GET /table-safety/{table}/signals` ne donne plus au meneur les signaux discrets sans `game-master=1`.
`_signals.html.twig` donne deux attributs de plus au contrôleur, `data-tilttek--table-safety--signals-poll-in-value` et
`-discreet-value`.

## Les questions qu'un formulaire nomme

`SessionZeroType` ajoute un champ caché, `_questions` : une application qui remplace `session_zero.html.twig` sans
`form_end()` l'affiche, sinon aucune séance zéro n'est enregistrée. Les questions écrites par le meneur gardent leur
clé, `own-1` et les autres, jusqu'à ce qu'elles soient reformulées. Dans les gabarits, `refused` vaut `invalid`,
`changed` ou rien.

## L'abonnement renouvelé par un envoi

`/table-safety/{table}/subscription` prend un `POST` avec le jeton CSRF `tilttek_table_safety_subscription`, que
`_signals.html.twig` donne au contrôleur. Une page restée ouverte pendant le déploiement demande avec l'ancien `GET`,
reçoit 405 et dit qu'elle est hors ligne : rechargez-la. Une application qui remplace `_signals.html.twig` ajoute
l'attribut `data-tilttek--table-safety--signals-renew-token-value`.

`symfony/rate-limiter` est maintenant exigé, si bien que la cadence des signaux s'applique toujours, et
`cadence.answers` passe de 1 à 2 : écrivez `answers: 1` pour garder une seule réponse à chaque point d'étape.

## Les réponses qui nomment leur point d'étape

`tilttek_table_safety_signal` gagne une colonne, `check_in`, et un index sur elle : le point d'étape auquel une réponse
répond, par lequel `tilttek/table-safety` 0.5 compte, dans la base. Les formulaires des écrans l'envoient. Une réponse
gardée avant n'en a pas et ne compte plus : seul le dernier point d'étape d'une table est compté, et en demander un
nouveau après la mise à niveau ne laisse rien derrière.

```php
public function up(Schema $schema): void
{
    $this->addSql('ALTER TABLE tilttek_table_safety_signal ADD check_in VARCHAR(32) DEFAULT NULL');
    $this->addSql('CREATE INDEX tilttek_table_safety_signal_check_in ON tilttek_table_safety_signal (check_in, kind)');
}
```

## Les séances d'une table

Les étoiles et les souhaits ne sont gardés que pour une séance à laquelle le `TableSessions` de l'application dit que le
participant a pris part ; nommez-le dans `table_sessions`, sinon `/table-safety/{table}/feedback/{session}` répond 404
pour chaque séance (voir [Installation](installation.md#les-séances-dune-table)).
`tilttek:table-safety:purge-feedback` supprime les étoiles et les souhaits plus vieux que `feedback_retention`, 180
jours par défaut : lancez-la avec la purge des signaux.

## Les abonnements renouvelés à chaque période

Les sujets d'une table finissent désormais par le numéro de leur période (voir [Temps réel](real-time.md#les-sujets)),
et le jeton d'un abonnement expire avec elle. Une application qui s'abonne elle-même aux sujets, plutôt que par les
écrans, les prend de `SignalTopics::readBy()`, qui prend désormais le moment, et les renouvelle avant
`SignalTopics::expiresAt()`. Le contrôleur Stimulus du bundle renouvelle l'abonnement de ses écrans.

## Le moment des premières étoiles et des premiers souhaits

`tilttek_table_safety_feedback` gagne une colonne, `first_given_at` : le moment où un participant a donné des étoiles
ou des souhaits pour la première fois pour une séance, que `tilttek/table-safety` 0.4 garde quand il les change ou les
retire. Le sommaire prend les participants dans son ordre, pour que changer ses étoiles et ses souhaits ne fasse plus
passer une personne d'un groupe à un autre.

Une migration l'ajoute à une table existante et la remplit à partir de `given_at`, le meilleur moment connu pour les
étoiles et souhaits déjà donnés, comme pour `first_answered_at` plus bas :

```php
public function up(Schema $schema): void
{
    $this->addSql('ALTER TABLE tilttek_table_safety_feedback ADD first_given_at TIMESTAMP(0) WITHOUT TIME ZONE DEFAULT NULL');
    $this->addSql('UPDATE tilttek_table_safety_feedback SET first_given_at = given_at');
    $this->addSql('ALTER TABLE tilttek_table_safety_feedback ALTER first_given_at SET NOT NULL');
}
```

## Le moment de la première réponse

`tilttek_table_safety_participation` gagne une colonne, `first_answered_at` : le moment de la première réponse d'un
participant à la table, que `tilttek/table-safety` 0.3 garde quand il change ses réponses. Les sommaires montrés aux
gens prennent les participations dans son ordre, pour que changer ses réponses ne fasse plus passer une personne d'un
groupe de réponses à un autre.

L'écouteur du schéma ajoute la colonne au schéma que l'ORM génère. Une migration l'ajoute à une table existante, la
remplit depuis `updated_at`, le meilleur moment connu pour les réponses déjà données, puis la rend obligatoire :

```sh
bin/console doctrine:migrations:diff
```

```php
// In the generated migration, the column is added nullable, filled, then made required.
public function up(Schema $schema): void
{
    $this->addSql('ALTER TABLE tilttek_table_safety_participation ADD first_answered_at TIMESTAMP(0) WITHOUT TIME ZONE DEFAULT NULL');
    $this->addSql('UPDATE tilttek_table_safety_participation SET first_answered_at = updated_at');
    $this->addSql('ALTER TABLE tilttek_table_safety_participation ALTER first_answered_at SET NOT NULL');
}
```

Ces instructions sont celles de PostgreSQL ; la migration que Doctrine génère pour une autre plateforme donne son propre
type et sa propre syntaxe pour la première et la dernière.
