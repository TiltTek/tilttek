<!-- phil-dev source-sha256=8881e2bb6a05e932b6cfce772dd6090754b22c4266b6f313899ad73e2f6718da -->
# Référence

Chaque type public du paquet, avec son rôle. Les services qui annoncent et cherchent, `TableSearch`, `TableMatch` et
`OnboardingAnswers` sont dans `tilttek/looking-for-group-bundle`.

| Type | Rôle |
|---|---|
| `PostKind` | Une table qui cherche des joueurs, des joueurs qui cherchent une table ; `counterpart()`. |
| `TableDetails` | Ce qu'une annonce dit du jeu : type, systèmes, langues, places, pour débutants, outils de sécurité, disponibilité, format, gabarit ; `criteria()`. |
| `GameFormat` | Une partie unique ou une campagne. |
| `SafetyToolPolicy` | Si une table nomme un outil de sécurité : facultatif, recommandé, exigé ; `suggests()`, `expect()`. |
| `TableTemplate` | Une table annoncée encore et encore : `introductory()`, `details()`. |
| `ApplicationMessage` | Le message d'une candidature : `of()`. |
| `Discord\ForumAnnouncement` | Une annonce publiée dans un forum Discord : `of()`, `content()`, `payload()`. |
| `Discord\ForumTags` | Les étiquettes d'un salon de forum Discord par sens : `for()`. |
| `Seats` | Les places libres d'une table, les joueurs d'un groupe : `of()`, `listedAs()`, `wantedIn()`. |
| `WeeklySlot` | Une plage de chaque semaine en heure locale : `on()`, `weekStart()`, `length()`. |
| `Availability` | Un fuseau et les plages d'une semaine : `in()`, `overlapWith()`. |
| `Contract\TableDetailsStore` | Où sont gardés les détails de chaque annonce : `save()`, `get()`, `getMany()`. |
| `Memory\InMemoryTableDetails` | Les détails gardés en mémoire, pour les tests ; `reset()`. |
| `Contract\ApplicationMessages` | Où est gardé le message de chaque candidature : `save()`, `get()`. |
| `Memory\InMemoryApplicationMessages` | Les messages gardés en mémoire, pour les tests ; `reset()`. |
| `Exception\LookingForGroupExceptionInterface` | Chaque exception de la bibliothèque et de son bundle. |
| `Exception\InvalidPost` | Une valeur hors de sa forme ou de ses bornes. |
| `Exception\UnknownSystem` | Un système que l'application ne connaît pas. |
| `Exception\SafetyToolRequired` | Une table sans outil de sécurité sur un site qui en exige un. |
