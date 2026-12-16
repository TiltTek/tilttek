# Upgrading

## The revision of the games

`tilttek_escape_room_game` gains a column, `revision`: 0 when a game starts, one more at each write. A move writes the
game back only at the revision it read it, and a result is written only while its game is at the revision it copies;
see [Games](games.md). The schema listener adds the column to the schema the ORM generates, with the default 0, which
the games already kept take:

```sh
bin/console doctrine:migrations:diff
```

```php
// PostgreSQL; the migration Doctrine generates for another platform gives its own type.
public function up(Schema $schema): void
{
    $this->addSql('ALTER TABLE tilttek_escape_room_game ADD revision BIGINT DEFAULT 0 NOT NULL');
}
```

An application's own `GameStore` replaces `save()` by `create()` and `update()`, returns a `GameRecord` from `find()`,
and moves the revision on in `eraseTeam()`; its `ResultStore` drops `consent()` and takes the revision in `record()`.
See [Extension points](extension-points.md).

## The topics renewed at each period

The topic of a game now ends with the number of its period (see [Real time](real-time.md#the-updates)), and the token of
a subscription expires with it. An application that subscribes to the topic itself, rather than through the screens,
takes it from `EscapeRoomTopics::topic()`, which now takes the moment, and renews it before
`EscapeRoomTopics::expiresAt()`. The Stimulus controllers of the bundle renew the subscription of their screens; an
application that overrides `screen.html.twig` or `console.html.twig` keeps their values `renew-url` and `renew-in`.

## The limit of the guesses

Games kept in Doctrine count their guesses in a store every worker reads: without `symfony/rate-limiter`, the
configuration names a `guess_limiter`, or the container is not built.
