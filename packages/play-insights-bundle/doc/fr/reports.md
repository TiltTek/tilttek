<!-- phil-dev source-sha256=c48a031c7ab7e3487ead8812a6873d07ef25d11de79dd169c9b63aab3ad311b6 -->
# Rapports

`PlayInsights` lit les comptes sur une `Period` de `phil/reporting-bundle` : ses jours vont du jour de son début au jour
de sa dernière seconde, dans le fuseau configuré.

| Méthode | Donne |
|---|---|
| `stepCompletion($period)` | Un `StepCompletion` par étape de quête — débuts, réussites, échecs et `successRate()` —, par quête puis étape. |
| `badgesByDay($period)` | Un `DayCount` par jour et badge, par jour puis badge. |
| `levelDropOff($period)` | Un `LevelDropOff` par niveau de chaque piste : combien l'ont atteint et combien ne sont pas allés plus loin. |
| `diceRolled($period)` | Les dés lancés par type, les plus lancés d'abord. |
| `days($period)` | Les jours de la période, écrits `Y-m-d`. |

L'abandon d'un niveau est le nombre qui l'ont atteint moins le nombre qui ont atteint le suivant, jamais sous zéro. Sur
une période, les deux sont comptés chez des joueurs différents — un joueur qui a atteint le niveau 4 le mois dernier et
le niveau 5 ce mois-ci n'est compté qu'au niveau 5 — : lisez-le sur des périodes longues par rapport au temps que prend
un niveau.

## Les séries

Chaque agrégat est une `SeriesSource` de `phil/reporting-bundle`, qu'un widget de tableau de bord nomme par sa clé :

| Clé | Étiquettes | Séries |
|---|---|---|
| `tilttek_play_insights.quest_steps` | `quête › étape` | Started, Succeeded, Failed |
| `tilttek_play_insights.badges_by_day` | chaque jour de la période | une par badge |
| `tilttek_play_insights.level_drop_off` | `piste · niveau` | Reached, Went no further |
| `tilttek_play_insights.dice_rolled` | chaque type de dé | Dice |

Un graphique tient 500 étiquettes et 24 séries. Au-delà de 500 étapes de quête, les étapes les plus commencées sont
gardées, toujours dans leur ordre ; au-delà de 500 niveaux ou types de dé, les premiers sont gardés. Au-delà de 24
badges, les 23 les plus débloqués gardent leur série et les autres sont additionnés dans « Other badges ». Les titres
sont en anglais ; le `title` d'un widget en donne un autre.

```yaml
phil_reporting:
    dashboards:
        play:
            title: Play
            period: last_30_days
            widgets:
                - { series: tilttek_play_insights.quest_steps, title: Quest steps }
                - { series: tilttek_play_insights.badges_by_day, chart: line }
                - { series: tilttek_play_insights.level_drop_off, render: table }
                - { series: tilttek_play_insights.dice_rolled, chart: pie }
```
