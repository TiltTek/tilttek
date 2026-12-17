<!-- phil-dev source-sha256=7217bcc94ac1ca691eca4f9c0d6702531c811cd886f7c1ae5b8183a605164c48 -->
# Référence

Chaque type public du paquet, avec son rôle.

| Type | Rôle |
|---|---|
| `Tilttek\PlayInsightsBundle\TilttekPlayInsightsBundle` | Le bundle : sa configuration `tilttek_play_insights` et ses services. |
| `Application\PlayRecorder` | Compte étapes, badges, niveaux et dés le jour où ils arrivent ; service public. |
| `Application\PlayTallies` | L'observateur des quêtes, de la progression et des badges ; écoute `QuestCompleted` ; service public. |
| `Application\PlayInsights` | Les agrégats sur une période ; service public. |
| `Application\Contract\TallyStore` | Le port des comptes ; alias public du magasin configuré. |
| `Application\View\StepCompletion` | Les débuts, réussites et échecs d'une étape de quête, et son taux de réussite. |
| `Application\View\LevelDropOff` | Les atteints et les pas-allés-plus-loin d'un niveau. |
| `Application\View\DayCount` | Un compte d'un nom un jour donné. |
| `Domain\TallyKey` | Ce sous quoi un compte est gardé : des codes seulement, les identifiants refusés. |
| `Domain\Tally` | Un compte d'une clé un jour donné. |
| `Domain\TallyKind` | `quest_step`, `badge`, `level`, `die`. |
| `Domain\StepOutcome` | `started`, `succeeded`, `failed`. |
| `Domain\Exception\InvalidTally` | Une clé, un jour ou un compte refusé. |
| `Infrastructure\Doctrine\DbalTallyStore` | Les comptes sur Doctrine DBAL. |
| `Infrastructure\Doctrine\PlayInsightsTables` | La table `tilttek_play_insights_tally`, ajoutée à un schéma. |
| `Infrastructure\Doctrine\TalliesSchemaListener` | Ajoute la table au schéma que génère l'ORM. |
| `Infrastructure\Memory\InMemoryTallyStore` | Les comptes en mémoire, pour les tests. |
| `Infrastructure\Reporting\QuestStepsSeries` | La série `tilttek_play_insights.quest_steps`. |
| `Infrastructure\Reporting\BadgesByDaySeries` | La série `tilttek_play_insights.badges_by_day`. |
| `Infrastructure\Reporting\LevelDropOffSeries` | La série `tilttek_play_insights.level_drop_off`. |
| `Infrastructure\Reporting\DiceRolledSeries` | La série `tilttek_play_insights.dice_rolled`. |
| `Infrastructure\DependencyInjection\PlayInsightsServices` | Inscrit les services selon la configuration. |

Les types sous `Application`, `Domain` et `Infrastructure` sont dans l'espace de noms `Tilttek\PlayInsightsBundle`.
