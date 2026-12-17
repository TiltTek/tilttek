<!-- phil-dev source-sha256=c6c9efea4c7b1c7914292d0dcd7216b073ddf6831cd961dee54020a1f50972e8 -->
# Installation

```sh
composer require tilttek/play-insights-bundle
```

Inscrivez ensuite le bundle dans `config/bundles.php`, après `phil/reporting-bundle`, dont les tableaux de bord montrent
ses séries :

```php
Phil\ReportingBundle\PhilReportingBundle::class => ['all' => true],
Tilttek\PlayInsightsBundle\TilttekPlayInsightsBundle::class => ['all' => true],
```

Le paquet demande PHP 8.5 ou plus récent, Symfony 8.2 ou plus récent et Doctrine DBAL 4.6 ou plus récent.

## La table des comptes

Les comptes sont gardés dans `tilttek_play_insights_tally`, par la connexion Doctrine DBAL de la configuration. Quand
l'ORM est installé, le bundle ajoute la table au schéma que l'ORM génère pour cette connexion :

```sh
bin/console doctrine:migrations:diff
bin/console doctrine:migrations:migrate
```

| Colonne | Contient |
|---|---|
| `kind` | `quest_step`, `badge`, `level` ou `die`. |
| `day` | Le jour, écrit `Y-m-d` dans le fuseau configuré. |
| `name` | La quête, le badge, la piste ou le type de dé. |
| `part` | L'étape d'une quête ou le niveau d'une piste ; vide sinon. |
| `outcome` | `started`, `succeeded` ou `failed` pour une étape de quête ; vide sinon. |
| `total` | Le compte. |

La table n'a aucune colonne pour une personne, une session, un appareil ou une adresse : cette absence est la garantie.
Sa clé primaire, qui commence par le type et le jour, sert les lectures par période. Sans l'ORM, créez la table à
partir de `PlayInsightsTables::configure()` dans une migration à vous.
