<!-- phil-dev source-sha256=0270e2071496bcd892cc5926f66e6496b8c608dc610ebdb8bbd277c7fcd4c9f6 -->
# Référence

Chaque type public du paquet, avec son rôle.

| Type | Rôle |
|---|---|
| `Session` | Une séance tenue, avec sa durée et ses joueurs, ou annulée : `held()`, `cancelled()`, `isHeld()`. |
| `SessionOutcome` | Tenue ou annulée. |
| `Milestone` | Une étape de la campagne : sorte, libellé, date, séance. |
| `MilestoneKind` | Un niveau atteint, une étape de l'histoire, un moment marquant. |
| `Roll` | Un dé lancé par un joueur, avec son résultat naturel. |
| `Period` | La durée couverte, les deux bornes comprises : `between()`, `contains()`. |
| `CampaignStatistics` | Les statistiques d'une campagne, calculées à la demande : `summary()`, `luckOf()`. |
| `CampaignSummary` | Une campagne en chiffres : séances, minutes, présence, étapes, dés ; `averageMinutes()`, `attendanceOf()`, `milestonesOf()`. |
| `Attendance` | Les séances suivies par un joueur sur celles tenues : `rate()`. |
| `DiceSummary` | Des lancers additionnés par sorte de dé : `of()`, `rolls()`, `die()`. |
| `DieTally` | Les lancers d'une sorte de dé : total, plus hautes et plus basses faces, `average()`, `expectedAverage()`. |
| `Contract\CampaignSource` | Le port où les statistiques lisent une campagne. |
| `Store\InMemoryCampaignSource` | Une campagne gardée en mémoire, pour les tests et les exemples. |
| `Exception\CampaignStatsExceptionInterface` | Chaque exception de la bibliothèque. |
| `Exception\InvalidCampaignStats` | Une valeur hors de sa forme ou de ses bornes. |
| `Exception\PrivateLuck` | La chance d'un joueur demandée par quelqu'un d'autre. |
