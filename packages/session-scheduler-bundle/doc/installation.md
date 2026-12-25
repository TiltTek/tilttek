# Installation

```sh
composer require tilttek/session-scheduler-bundle
```

The package requires PHP 8.5 or later, Symfony 8.2 or later, and Doctrine's ORM 3.8 or later with its bundle. The
application has a session, the CSRF protection, the forms, the validator, the translator and Twig of Symfony enabled.

## The bundle and the routes

Symfony Flex registers the bundle and copies its two configuration files. Without it:

```php
// config/bundles.php
Tilttek\SessionSchedulerBundle\TilttekSessionSchedulerBundle::class => ['all' => true],
```

```yaml
# config/routes/tilttek_session_scheduler.yaml
tilttek_session_scheduler:
    resource: '@TilttekSessionSchedulerBundle/config/routes.php'
    prefix: /sessions
```

## The firewall

The pages are for the members. The calendar feed is not: a calendar application reads it without a session, and its address
is the proof. With the prefix above:

```yaml
# config/packages/security.yaml
security:
    access_control:
        - { path: ^/sessions/feed/, roles: PUBLIC_ACCESS }
        - { path: ^/sessions, roles: ROLE_USER }
```

The address of the feed holds a secret: keep `/sessions/feed/` out of the access logs, or cut its last segment there.

## The components

The pages are built of the recipes `button`, `badge` and `alert` of the kit `phil/ux-kit-bundle`, installed in the
application through the Symfony UX Toolkit:

```sh
composer require symfony/ux-toolkit symfony/ux-twig-component
```

```sh
php bin/console ux:install button --kit=github.com/parler-haut-interagir-librement/ux-kit-bundle
php bin/console ux:install badge --kit=github.com/parler-haut-interagir-librement/ux-kit-bundle
php bin/console ux:install alert --kit=github.com/parler-haut-interagir-librement/ux-kit-bundle
```

Another kit with components of the same names works as well.

## The tables

The entities are mapped by the bundle itself: the migrations of the application find them.

```sh
php bin/console doctrine:migrations:diff
php bin/console doctrine:migrations:migrate
```

## The reminders

Reminders go once `reminder_sender` names a service. With Symfony Scheduler and Messenger, a worker hands them over:

```sh
composer require symfony/scheduler symfony/messenger
```

```sh
php bin/console messenger:consume scheduler_tilttek_session_scheduler
```

Symfony Scheduler without Messenger does not compile: set `reminder_frequency` to null when the application has the
first and not the second. A cron then runs the command every few minutes, as it does without either:

```sh
php bin/console tilttek:session-scheduler:remind
```

## Optional packages

| Package | What it adds |
|---|---|
| `phil/privacy-bundle` | The export and the erasure of what is kept of a member. |
| `phil/scheduling-poll-bundle` | A poll on the dates proposed, through an adapter of the application. |
| `phil/reservation-bundle` | The booking of a game master, as [the guide](gm-booking.md) shows. |

The pages work without JavaScript.
