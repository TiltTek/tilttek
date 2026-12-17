<!-- phil-dev source-sha256=a2fc0ae7bb2e070cb249190e57ada1936ef980da7e81fc3171a5c4d1d8ec93bf -->
# tilttek/play-insights-bundle

[![OpenSSF Scorecard](https://api.scorecard.dev/projects/github.com/TiltTek/play-insights-bundle/badge)](https://scorecard.dev/viewer/?uri=github.com/TiltTek/play-insights-bundle)

**Des mesures de jeu en agrégat : étapes de quête commencées, réussies et échouées, badges débloqués par jour, abandon
par niveau et dés lancés par type, tracés par phil/reporting-bundle, sans identifiant de joueur ni de session.**

tilttek/play-insights-bundle compte ce qui arrive en jeu — une étape de quête commencée, un badge débloqué, un niveau
atteint, des dés lancés — et ne garde que le compte : une ligne par jour, par étape de quête et issue, par badge, par
niveau d'une piste et par type de dé. Qui a joué, dans quelle session ou depuis quel appareil n'est jamais écrit, et un
nom qui a la forme d'un identifiant (un UUID, un ULID, un long nombre, une adresse) est refusé : un compte ne peut pas
redevenir la trace d'un joueur.

Les comptes viennent des observateurs de `tilttek/quests`, `tilttek/progression` et `tilttek/badges`, ou de
l'application, qui dit ce qui est arrivé, jamais à qui. Ils se lisent sur une période en quatre séries de
`phil/reporting-bundle`, prêtes pour ses tableaux de bord : complétion par étape de quête, badges débloqués par jour,
abandon par niveau — combien ont atteint chaque niveau et combien ne sont pas allés plus loin — et dés lancés par type.
Doctrine DBAL garde les comptes dans une table que créent les migrations de l'application, ou la mémoire pour les tests.

`tilttek/gamification-insights` regarde l'économie — d'où viennent les points et où ils vont — ; ce bundle regarde le
parcours de jeu. Les deux passent par `phil/reporting-bundle`.

## État

| Partie | État |
|---|---|
| `TilttekPlayInsightsBundle` et sa configuration `tilttek_play_insights` | Implémenté et testé |
| `PlayRecorder` : étapes, badges, niveaux et dés comptés par jour, dans le fuseau configuré | Implémenté et testé |
| `PlayTallies` : l'observateur des quêtes, de la progression et des badges, qui laisse tomber qui a joué | Implémenté et testé |
| `TallyKey` : des codes seulement, les identifiants refusés | Implémenté et testé |
| `PlayInsights` : complétion par étape, badges par jour, abandon par niveau, dés par type, sur une période | Implémenté et testé |
| Les quatre séries de `phil/reporting-bundle` | Implémenté et testé |
| `DbalTallyStore` et sa table, ajoutée au schéma de l'ORM ; `InMemoryTallyStore` | Implémenté et testé |

## Documentation

| Document | Ce qu'il couvre |
|---|---|
| [Installation](doc/fr/installation.md) | Prérequis, installation et table des comptes. |
| [Configuration](doc/fr/configuration.md) | Chaque option, avec un exemple. |
| [Compter le jeu](doc/fr/recording.md) | Ce qui est compté, par les observateurs ou l'application, et ce qui ne l'est jamais. |
| [Rapports](doc/fr/reports.md) | Les agrégats, leurs quatre séries et leur lecture. |
| [Points d'extension](doc/fr/extension-points.md) | Les services à remplacer, et quand ils sont stables. |
| [Tests](doc/fr/testing.md) | Les tests du bundle. |
| [Référence](doc/fr/reference.md) | Chaque classe et service du bundle. |

## Démarrage rapide

```php
// config/bundles.php
Phil\ReportingBundle\PhilReportingBundle::class => ['all' => true],
Tilttek\PlayInsightsBundle\TilttekPlayInsightsBundle::class => ['all' => true],
```

```yaml
# config/packages/tilttek_play_insights.yaml
tilttek_play_insights:
    time_zone: America/Toronto
```

```php
use Tilttek\PlayInsightsBundle\Application\PlayRecorder;

$recorder->stepStarted('dragon-hunt', 'find-the-lair');
$recorder->stepFailed('dragon-hunt', 'find-the-lair');
$recorder->diceRolled('d6', 3);
```

```yaml
# config/packages/phil_reporting.yaml: a dashboard of the play
phil_reporting:
    dashboards:
        play:
            title: Play
            widgets:
                - { series: tilttek_play_insights.quest_steps, title: Quest steps }
                - { series: tilttek_play_insights.level_drop_off, render: table }
```

## Prérequis

PHP 8.5 ou plus récent, Symfony 8.2 ou plus récent et Doctrine DBAL 4.6 ou plus récent.

## Contribuer

Les contributions sont les bienvenues sur le monodépôt de PHIL : lisez le [guide de contribution](CONTRIBUTING.md) et
le [code de conduite](CODE_OF_CONDUCT.md), en anglais. Signalez une vulnérabilité en privé, comme l'explique la
[politique de sécurité](SECURITY.md), jamais dans un ticket public.

## Licence

MIT, © Philippe Gamache, doing business as Le Gnome Archiviste; a Tilttek project. Voir [LICENSE](LICENSE).
