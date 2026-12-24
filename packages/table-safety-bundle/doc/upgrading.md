# Upgrading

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
