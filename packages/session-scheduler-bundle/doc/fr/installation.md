<!-- phil-dev source-sha256=a707a2c64dcb2c9bb141224ba873ec8f1c11fc51bbf7aa2be904770dfa3cb309 -->
# Installation

```sh
composer require tilttek/session-scheduler-bundle
```

Le paquet demande PHP 8.5 ou une version plus récente, Symfony 8.2 ou une version plus récente, et l'ORM de Doctrine 3.8
ou une version plus récente avec son bundle. L'application a une session, la protection CSRF, les formulaires, le
validateur, le traducteur et Twig de Symfony activés.

## Le bundle et les routes

Symfony Flex enregistre le bundle et copie ses deux fichiers de configuration. Sans lui :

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

## Le pare-feu

Les pages sont pour les membres. Le calendrier ne l'est pas : une application de calendrier le lit sans session, et son
adresse est la preuve. Avec le préfixe ci-dessus :

```yaml
# config/packages/security.yaml
security:
    access_control:
        - { path: ^/sessions/feed/, roles: PUBLIC_ACCESS }
        - { path: ^/sessions, roles: ROLE_USER }
```

L'adresse du calendrier contient un secret : gardez `/sessions/feed/` hors des journaux d'accès, ou coupez-y son dernier
segment.

## Les composants

Les pages sont faites des recettes `button`, `badge` et `alert` du kit `phil/ux-kit-bundle`, installées dans
l'application par la Symfony UX Toolkit :

```sh
composer require symfony/ux-toolkit symfony/ux-twig-component
```

```sh
php bin/console ux:install button --kit=github.com/parler-haut-interagir-librement/ux-kit-bundle
php bin/console ux:install badge --kit=github.com/parler-haut-interagir-librement/ux-kit-bundle
php bin/console ux:install alert --kit=github.com/parler-haut-interagir-librement/ux-kit-bundle
```

Un autre kit dont les composants portent les mêmes noms convient aussi.

## Les tables

Les entités sont mappées par le bundle lui-même : les migrations de l'application les trouvent.

```sh
php bin/console doctrine:migrations:diff
php bin/console doctrine:migrations:migrate
```

## Les rappels

Les rappels partent une fois que `reminder_sender` nomme un service. Avec Symfony Scheduler et Messenger, un processus
les remet :

```sh
composer require symfony/scheduler symfony/messenger
```

```sh
php bin/console messenger:consume scheduler_tilttek_session_scheduler
```

Symfony Scheduler sans Messenger ne se compile pas : mettez `reminder_frequency` à null quand l'application a le premier
et pas le second. Un cron lance alors la commande toutes les quelques minutes, comme il le fait sans aucun des deux :

```sh
php bin/console tilttek:session-scheduler:remind
```

## Paquets facultatifs

| Paquet | Ce qu'il ajoute |
|---|---|
| `phil/privacy-bundle` | L'exportation et l'effacement de ce qui est gardé d'un membre. |
| `phil/scheduling-poll-bundle` | Un sondage sur les dates proposées, par un adaptateur de l'application. |
| `phil/reservation-bundle` | La réservation d'un maître de jeu, comme le montre [le guide](gm-booking.md). |

Les pages fonctionnent sans JavaScript.
