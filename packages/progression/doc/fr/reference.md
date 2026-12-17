<!-- phil-dev source-sha256=c8b3c5c58d82028d0196480ef7dbcf2c10726145134b36e564e5cb86927d27b6 -->
# Référence

| Type | Rôle |
|---|---|
| `Progression` | Positions, saisons passées, jalons, gains, remises à zéro, séries, gels, pauses, excuses, séries partagées, rappels, balayage, effacement |
| `ProgressionProjection` | L'activité transformée en expérience et en séries, annulations, reconstructions |
| `ProgressionObserver` | Averti des changements de niveau, des jalons, des premières séries commencées, des séries en danger et des séries brisées |
| `Curve`, `Level` | L'expérience à partir de laquelle commence chaque niveau ; où en est l'expérience |
| `Track`, `Tracks`, `Subject` | Une ligne de progression et qui elle récompense ; les pistes d'une application |
| `Milestone`, `ReachedMilestone` | Une étape qui mérite une récompense ; une étape atteinte |
| `LevelChange` | Un sujet qui passe d'un niveau à un autre |
| `Standing`, `SeasonResult` | Où en est un sujet maintenant ; ce qu'il a atteint dans une saison passée |
| `Erasure` | Ce qu'effacer un membre a retiré |
| `Names` | Les noms des pistes, des règles, des jalons et des séries |
| `Experience\ExperienceRule` | De l'expérience pour un geste |
| `Experience\Cap`, `Experience\Period` | Le plus qu'une règle donne à un sujet sur une période |
| `Experience\Gain` | L'expérience qu'une activité a apportée à un sujet selon une règle |
| `Season\Season`, `Season\SeasonSchedule` | Une saison ; dans quelle saison tombe un moment |
| `Season\CalendarSeasons`, `Season\SeasonLength` | Saisons par mois, trimestre ou année |
| `Season\NamedSeasons` | Saisons nommées et datées |
| `Streak\StreakRule`, `Streak\StreakRules` | Une série ; les séries d'une application |
| `Streak\StreakUnit`, `Streak\Grace` | Jours ou semaines ; les unités manquées pardonnées |
| `Streak\StreakCalculator`, `Streak\StreakStatus` | Compter les séries ; où en est un membre dans une série |
| `Streak\StreakKeeper` | Les gestes, les états, les unités gardées, les séries partagées, le balayage et les rappels |
| `Streak\Schedule` | Les jours de la semaine que demande une série quotidienne |
| `Streak\Excuse` | Une période que le site excuse |
| `Streak\SharedStreak`, `Streak\SharedStreakStatus` | Une série que deux membres tiennent ensemble ; où elle en est |
| `Streak\Reminder`, `Streak\StreakStarted`, `Streak\StreakInDanger` | Le rappel d'un membre ; une première série commencée ; une série en danger |
| `Streak\StreakState`, `Streak\StreakGesture`, `Streak\StreakBroken` | L'état d'une série ; une unité active ; une série brisée |
| `Streak\TimezoneResolver`, `Streak\FixedTimezone`, `Streak\ContextTimezone` | Le fuseau horaire de la journée d'un membre |
| `Contract\DayStartResolver`, `Streak\FixedDayStart`, `Streak\ContextDayStart` | Quand commence la journée d'un membre |
| `Store\ExperienceStore`, `Store\InMemoryExperienceStore`, `Store\Total` | Où les gains sont gardés ; un total |
| `Store\MilestoneStore`, `Store\InMemoryMilestoneStore` | Où les jalons atteints sont gardés |
| `Store\StreakStore`, `Store\InMemoryStreakStore` | Où les séries sont gardées |
| `Build\Purchase`, `Build\Catalog` | Ce que l'expérience d'une piste achète dans un jeu |
| `Build\Build` | Les rangs qu'un personnage tient, ou tiendrait |
| `Build\Drafts`, `Build\Draft`, `Build\Application` | Les brouillons et personnages d'essai d'un personnage ; le brouillon appliqué |
| `Build\Problem`, `Build\Flaw` | Pourquoi un brouillon ne tient pas ensemble |
| `Build\DraftsCodec` | La forme stockée des brouillons |
| `Exception\ProgressionException` et ses cinq exceptions | [Exceptions](exceptions.md) |
