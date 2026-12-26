<!-- phil-dev source-sha256=b4756254dbb75904f91591a3b840ef8099980ce1776a015dce925f84eea77290 -->
# Référence

| Type | Rôle |
|---|---|
| `WritingGoals` | Garde les objectifs, consigne et corrige les comptes, répond les plans au jour d'aujourd'hui de l'auteur, efface un auteur |
| `Goal` | Une cible dans une unité, d'un premier jour à une échéance, sa courbe, ses jours d'écriture et son fuseau horaire |
| `Day` | Une date sans heure, comptée en jours depuis 1970-01-01 |
| `Unit` | Ce que compte un objectif : des mots, des pages, des chapitres, des scènes, des lignes ou des minutes |
| `Curve`, `CurveShape` | Le poids de chaque jour d'écriture ; linéaire, chargée au début, chargée à la fin ou personnalisée |
| `WritingDays` | Les jours de la semaine où l'auteur écrit, moins les dates mises de côté |
| `Progress` | Les comptes de chaque jour |
| `Planner` | Partage ce qui reste entre les jours d'écriture restants |
| `Plan`, `DailyQuota` | Un objectif tel qu'il se présente un jour donné ; le quota d'un jour d'écriture |
| `Event\GoalReached` | Envoyé quand un compte amène un objectif à sa cible |
| `Contract\GoalStore`, `Store\InMemoryGoalStore` | Où se gardent les objectifs |
| `Contract\LogStore`, `Store\InMemoryLogStore` | Où se gardent les comptes |
| `Exception\WritingGoalsException` et ses deux exceptions | [Exceptions](exceptions.md) |
