# Upgrading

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
