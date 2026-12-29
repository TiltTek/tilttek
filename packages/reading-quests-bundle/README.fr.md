<!-- phil-dev source-sha256=270414f68c1b7f5b05aaf4c79bf6c9e0fabacdeb5db643629a434916bf726623 -->
# tilttek/reading-quests-bundle

**Des quêtes de lecture dans votre application Symfony : la place de chaque lecteur dans un livre gardée, les pages ou
les minutes comptées une seule fois, les objectifs annuels conservés, le tout exporté et effacé.**

tilttek/reading-quests-bundle intègre `tilttek/reading-quests` à Symfony, sur le journal d'activités de
`tilttek/activity-bundle`. Il garde, pour chaque lecteur et chaque livre, la progression de `phil/reading-progress` — la
place atteinte, le pourcentage le plus loin atteint, le moment où le livre a été terminé — dans une table d'une
connexion Doctrine DBAL, une ligne par lecture, écrite à la version à laquelle elle a été lue. `ReadingTracker`
enregistre une position en un seul appel : la lecture gardée est lue, les activités `book.started`, `book.read` et
`book.finished` sont consignées dans le journal, la lecture est gardée, puis `ReadingStarted` et `ReadingCompleted` sont
remis au répartiteur d'événements de l'application. L'heure est celle de l'horloge du serveur, jamais celle du
navigateur, et la même position envoyée deux fois compte une seule fois.

`ReaderGoals` garde l'objectif de chaque lecteur pour une année civile — livres terminés, ou pages ou minutes lues — et
lit où il en est d'après le journal, dans le fuseau horaire du site ; une cible changée en cours d'année ne fait rien
perdre. Les livres viennent de la configuration, d'une table que l'application édite, ou du catalogue de l'application.
Un lecteur qui part est exporté et effacé par `phil/privacy-bundle`.

Il s'adresse à une application Symfony dont les membres lisent de longs textes — livres de règles, cadres de campagne,
récits — et en tirent des quêtes et des badges.

Il requiert DependencyInjection et Config de Symfony, Doctrine DBAL, l'horloge et le répartiteur d'événements PSR,
`phil/reading-progress`, `phil/resource`, `tilttek/activity-bundle` et `tilttek/reading-quests`.
L'ORM et `phil/privacy-bundle` sont facultatifs : l'écouteur de schéma et le module de vie privée ne sont enregistrés
que s'ils sont installés.

La conception suit celle des autres bundles du monodépôt : un `AbstractBundle` avec sa configuration, des services
déclarés par `ReadingQuestsServices`, des dépôts sur DBAL et en mémoire pour les tests, des tables ajoutées par un
écouteur de schéma.

## État

| Partie | État |
|---|---|
| Configuration `tilttek_reading_quests` : magasin, connexion, mesure, achèvement, fuseau horaire, étagère, effacement d'un membre | Implémenté et testé |
| `ReadingTracker` : une position enregistrée, gardée à sa version, ses événements répartis ; relire un livre | Implémenté et testé |
| `ReaderGoals` : objectifs annuels gardés et lus d'après le journal d'activités | Implémenté et testé |
| Les lectures, les objectifs et les livres sur DBAL, avec leurs tables sur les schémas SQLite, PostgreSQL, MySQL et MariaDB | Implémenté et testé |
| Les tables dans le schéma que l'ORM génère, pour les migrations | Implémenté et testé |
| Export et effacement d'un lecteur pour `phil/privacy-bundle` | Implémenté et testé |
| Les dépôts DBAL sur des serveurs MySQL 8.4 et PostgreSQL 17 | Implémentés et testés |
| Un contrôleur de positions et un composant de l'objectif pour le kit PHIL UX | Pas commencé |

## Documentation

| Document | Ce qu'il couvre |
|---|---|
| [Installation](doc/fr/installation.md) | Prérequis, activation du bundle, les verbes du journal, la migration. |
| [Configuration](doc/fr/configuration.md) | Chaque clé de `tilttek_reading_quests`, avec sa valeur par défaut. |
| [Enregistrer la lecture](doc/fr/recording.md) | `ReadingTracker` : une position, des rédacteurs simultanés, relire un livre. |
| [Objectifs annuels](doc/fr/goals.md) | `ReaderGoals` : fixer, changer et lire l'objectif d'un lecteur. |
| [Les lectures en base de données](doc/fr/database.md) | Les tables, l'étagère en base de données, ce que coûte une position. |
| [Événements](doc/fr/events.md) | Écouter le début et la fin d'une lecture. |
| [Vie privée](doc/fr/privacy.md) | L'export et l'effacement d'un lecteur, et ce qu'ils laissent. |
| [Points d'extension](doc/fr/extension-points.md) | Les services, alias et étiquettes que l'application utilise. |
| [Tests](doc/fr/testing.md) | Les tests du bundle, son banc d'essai, et le test d'une application. |
| [Référence](doc/fr/reference.md) | Chaque classe du bundle, avec son rôle. |

## Démarrage rapide

```sh
composer require tilttek/reading-quests-bundle
```

```yaml
# config/packages/tilttek_reading_quests.yaml
tilttek_reading_quests:
    measure: { unit: pages }
    shelf:
        books:
            core-rules: { pages: 320, facts: { system: dnd5e } }
```

```php
use Phil\ReadingProgress\Document;
use Phil\ReadingProgress\Position;
use Tilttek\ReadingQuestsBundle\Application\ReadingTracker;

final readonly class SaveThePlace
{
    public function __construct(private ReadingTracker $tracker) {}

    public function __invoke(int $member, Document $rulebook, string $block, int $offset, int $reading): int
    {
        return $this->tracker->record('member:'.$member, $rulebook, new Position($block, $offset), $reading)->gained;
    }
}
```

Ensuite, `bin/console doctrine:migrations:diff` écrit la migration des tables de lecture.

## Prérequis

PHP 8.5 ou plus récent, Symfony 8.2, Doctrine DBAL 4.6.

## Contribuer

Les contributions sont bienvenues sur le monodépôt PHIL : lisez le [guide de contribution](CONTRIBUTING.md) et le
[code de conduite](CODE_OF_CONDUCT.md). Signalez une vulnérabilité en privé, comme l'explique la
[politique de sécurité](SECURITY.md), jamais dans un ticket public.

## Licence

MIT, © Philippe Gamache, faisant affaire sous le nom Le Gnome Archiviste ; un projet Tilttek. Voir [LICENSE](LICENSE).
