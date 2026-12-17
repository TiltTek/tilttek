<!-- phil-dev source-sha256=81bc14fd8151f5f676e10fb44d4fd8f4fd0a072c47c48c0888b457f302bc1290 -->
# Événements

La projection, le balayage et les rappels avertissent le répartiteur d'événements de l'application :

| Événement | Transmis quand | Porte |
|---|---|---|
| `Tilttek\ProgressionBundle\Infrastructure\Event\LevelUp` | Un sujet atteint un niveau plus élevé d'une piste | `change` : un `LevelChange` (piste, sujet, saison, de, vers, moment, activité) |
| `Tilttek\ProgressionBundle\Infrastructure\Event\LevelDown` | Une annulation ramène un sujet à un niveau inférieur | `change` |
| `Tilttek\Progression\ReachedMilestone` | Un sujet dépasse un jalon, une fois par saison | piste, jalon, sujet, membre, saison, moment, activité |
| `Tilttek\Progression\Streak\StreakBroken` | La série d'un membre se brise, une fois | série, membre, longueur, dernière unité active, moment |
| `Tilttek\Progression\Streak\SharedStreakBroken` | Une série partagée se brise, une fois, sans jamais dire quel membre a manqué le jour | la série partagée (clé, série, les deux membres), longueur, dernière unité où les deux ont été actifs, moment |
| `Tilttek\Progression\Streak\StreakStarted` | Une série d'un membre commence (sa première, ou une nouvelle après une série brisée) et il n'a pas de rappel : le lui offrir | série, membre, unité, moment, s'il s'agit d'une reprise |
| `Tilttek\Progression\Streak\StreakInDanger` | L'heure du rappel d'un membre est venue et sa journée attend encore son geste | série, membre, série en cours, unité, grâce restante, moment |

## Offrir le rappel

Le rappel d'une série en danger reste désactivé tant que le membre ne l'active pas : un écouteur de `StreakStarted`
l'offre (un avis avec un bouton), et le contrôleur qui reçoit la réponse appelle
`$progression->remindAt($member, $streak, '20:00')` ; `StreakStarted::$resumed` permet à l'avis de souhaiter un bon
retour au membre dont la dernière série s'est brisée. Un écouteur de `StreakInDanger` le passe aux notifications, sur un
ton neutre : la série en cours, et ce qui reste à faire aujourd'hui. Un écouteur de `SharedStreakBroken` dit la même
chose aux deux membres : la série atteinte ensemble, jamais qui a manqué le jour.

## Récompenser un jalon

```php
#[AsEventListener]
final readonly class RewardMilestones
{
    public function __construct(private Points $points) {}

    public function __invoke(ReachedMilestone $reached): void
    {
        $this->points->grant($reached->member, 100, 'milestone:'.$reached->track.':'.$reached->milestone.':'.$reached->subject->toString().':'.$reached->season);
    }
}
```

La clé fait que l'attribution n'est écrite qu'une fois, même si l'écouteur s'exécute deux fois — et cela peut arriver :
`LevelUp`, `ReachedMilestone`, `StreakBroken`, `SharedStreakBroken` et `StreakInDanger` sont répartis au moins une
fois. Un écouteur qui
échoue laisse son annonce due, gardée dans la colonne `delivered` des gains et des jalons, et l'événement est réparti de
nouveau quand l'entrée est remise de nouveau, avec la prochaine activité du sujet, ou par
`ProgressionProjection::deliver()`. Pendant une reconstruction, seuls les niveaux au-dessus de ceux atteints avant sont
annoncés ; ni un niveau perdu ni une série brisée ne le sont, et les jalons ne sont jamais annoncés de nouveau.
