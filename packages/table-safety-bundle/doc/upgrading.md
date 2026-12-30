# Upgrading

## The controller of the signals

Until 0.5.1, an installation did not connect the controller of the signals, and the alerts came at the next reload only.
Update the package with Composer: Symfony Flex writes the controller in `assets/controllers.json`. Without Flex, add the
entry of [The controller](installation.md#the-controller). There is no migration.

An application that connected the controller itself removes its own registration, which would be a second one, and any
path to the `assets` directory of the bundle in the configuration of AssetMapper. A template of its own that names
`tilttek--table-safety-bundle--signals` takes `tilttek--table-safety--signals`.

Then check it on two screens: a signal raised on one appears on the other without a reload.

## From 0.4 to 0.5

Until 0.5, the tables that `doctrine:migrations:diff` created on MySQL and MariaDB took the default collation of the
server, `utf8mb4_0900_ai_ci` on MySQL 8, which ignores case and accents. The identifiers and the codes now take
`utf8mb4_bin`: `doctrine:migrations:diff` writes the migration, `doctrine:migrations:migrate` runs it, and every row is
kept. It was tried on MySQL 8.4 and MariaDB 11.8. MySQL rewrites the tables and holds the writes meanwhile: choose a
quiet moment for large ones. On PostgreSQL and SQLite, which already compare the bytes, there is nothing to run.

Without the ORM, bring each table to its new columns in a migration of the application:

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

**`utf8mb4_bin` ignores the spaces that end a text.** The bundle compares the lengths too: of two members whose
identifiers differ by these spaces only, neither reads, replaces nor erases what is the other's. A table keeps one of
the two under a key: writing the second throws `InvalidAnswer`, and the row of the first stays as it is. If a table
holds both under one key, the migration stops on `Duplicate entry` without losing a row; rename or delete the one with
the spaces, then run it again. This query finds them; ask it of each table and column that names a member:

```sql
SELECT participant FROM tilttek_table_safety_participation WHERE participant LIKE '% ';
```

**What the collation had already confused stays to be repaired.** Only members whose identifiers differ by case or
accents are concerned, never numbers or UUIDs written one way. This query lists them, `app_user` and `id` being the
table and the column of the application's accounts; on MariaDB, name the default collation of the server instead:

```sql
SELECT GROUP_CONCAT(id) FROM app_user GROUP BY id COLLATE utf8mb4_0900_ai_ci HAVING COUNT(*) > 1;
```

The two of a pair shared one row at a table: the lines and veils, the checklist, the session zero, the stars and wishes
of the last one who answered replaced the other's, and an export or an erasure reached both. The row stays under the
identifier it holds; the other has no answer any more. Ask both to answer again before the next session, and to read
what the page shows them.

## The places of the answers

`tilttek_table_safety_feedback` gains a column, `place`, and `tilttek_table_safety_participation` two, `agreement_place`
and `pact_place`: the rank in which each answer arrived, which the summaries of `tilttek/table-safety` 0.6 follow. A
unique index on each keeps two answers that arrive together from sharing one: the bundle writes the second one again,
except inside a transaction of the application, which receives the exception.

A migration adds them and fills them in the order the summaries had so far, so that none changes: by the moment of the
first answer, then by participant. Two answers of the same second follow the collation of the database, and may change
places once. The first query deletes the sessions where nobody left any star or wish, which earlier versions kept. An
empty row of another session stays, as the place it is, until `feedback_retention` is over. On MySQL, the `NOT NULL` is
written `MODIFY place INT NOT NULL`.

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

A session zero saved from now on holds the wording of the game master's questions, in the same column: an earlier
version of the bundle no longer reads it.

## The signals named to whom the page says

Each form of `_signal_buttons.html.twig` sends `named`: `table`, `game-master`, or empty, whom the page said the name
would be shown to. An application that overrides the template, or raises signals from a script of its own, sends it too:
without it, every signal is anonymous. The template now takes the table's `settings`.

`GET /table-safety/{table}/signals` no longer gives the game master the discreet signals without `game-master=1`.
`_signals.html.twig` hands two more attributes to the controller, `data-tilttek--table-safety--signals-poll-in-value`
and `-discreet-value`.

## The questions a form names

`SessionZeroType` adds a hidden field, `_questions`: an application that overrides `session_zero.html.twig` without
`form_end()` renders it, or no session zero is saved. The questions the game master wrote keep their keys, `own-1` and
the others, until they are reworded. In the templates, `refused` is `invalid`, `changed` or empty.

## The subscription renewed by a post

`/table-safety/{table}/subscription` takes a `POST` with the CSRF token `tilttek_table_safety_subscription`, which
`_signals.html.twig` hands to the controller. A page left open during the deployment asks with the old `GET`, is
answered 405 and says that it is offline: reload it. An application that overrides `_signals.html.twig` adds the
attribute `data-tilttek--table-safety--signals-renew-token-value`.

`symfony/rate-limiter` is now required, so the cadence of the signals always applies, and `cadence.answers` goes from 1
to 2: write `answers: 1` to keep a single answer to each check-in.

## The answers that name their check-in

`tilttek_table_safety_signal` gains a column, `check_in`, and an index on it: the check-in an answer answers, which
`tilttek/table-safety` 0.5 counts by, in the database. The forms of the screens send it. An answer kept before has
none and no longer counts: only the last check-in of a table is counted, and asking for a new one after the upgrade
leaves nothing behind.

```php
public function up(Schema $schema): void
{
    $this->addSql('ALTER TABLE tilttek_table_safety_signal ADD check_in VARCHAR(32) DEFAULT NULL');
    $this->addSql('CREATE INDEX tilttek_table_safety_signal_check_in ON tilttek_table_safety_signal (check_in, kind)');
}
```

## The sessions of a table

The stars and wishes are kept only for a session the application's `TableSessions` says the participant took part in;
name it in `table_sessions`, or `/table-safety/{table}/feedback/{session}` answers 404 for every session (see
[Installation](installation.md#the-sessions-of-a-table)). `tilttek:table-safety:purge-feedback` deletes the stars and
wishes older than `feedback_retention`, 180 days by default: run it with the purge of the signals.

## The subscriptions renewed at each period

The topics of a table now end with the number of their period (see [Real time](real-time.md#the-topics)), and the
token of a subscription expires with it. An application that subscribes to the topics itself, rather than through the
screens, takes them from `SignalTopics::readBy()`, which now takes the moment, and renews them before
`SignalTopics::expiresAt()`. The Stimulus controller of the bundle renews the subscription of its screens.

## The moment of the first stars and wishes

`tilttek_table_safety_feedback` gains a column, `first_given_at`: the moment a participant first gave stars or wishes
for a session, which `tilttek/table-safety` 0.4 keeps when they change or take them back. The summary takes the
participants in its order, so that changing one's stars and wishes no longer moves a person from one group to another.

A migration adds it to an existing table and fills it from `given_at`, the best moment known for the stars and wishes
already given, as for `first_answered_at` below:

```php
public function up(Schema $schema): void
{
    $this->addSql('ALTER TABLE tilttek_table_safety_feedback ADD first_given_at TIMESTAMP(0) WITHOUT TIME ZONE DEFAULT NULL');
    $this->addSql('UPDATE tilttek_table_safety_feedback SET first_given_at = given_at');
    $this->addSql('ALTER TABLE tilttek_table_safety_feedback ALTER first_given_at SET NOT NULL');
}
```

## The moment of the first answer

`tilttek_table_safety_participation` gains a column, `first_answered_at`: the moment of a participant's first answer
at the table, which `tilttek/table-safety` 0.3 keeps when they change their answers. The summaries shown to people
take the participations in its order, so that changing one's answers no longer moves a person from one group of
answers to another.

The schema listener adds the column to the schema the ORM generates. A migration adds it to an existing table, fills
it from `updated_at`, the best moment known for the answers already given, then makes it required:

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

The statements above are those of PostgreSQL; the migration Doctrine generates for another platform gives its own
type and syntax for the first and the last.
