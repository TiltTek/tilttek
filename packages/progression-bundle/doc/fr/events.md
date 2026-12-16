<!-- phil-dev source-sha256=e93a6db52550b1c7b046661c3af93bcd9eb778a1d9ed6d6eac0bc00a821e482b -->
# Événements

La projection, le balayage et les rappels avertissent le répartiteur d'événements de l'application :

| Événement | Transmis quand | Porte |
|---|---|---|
| `Tilttek\ProgressionBundle\Infrastructure\Event\LevelUp` | Un sujet atteint un niveau plus élevé d'une piste | `change` : un `LevelChange` (piste, sujet, saison, de, vers, moment, activité) |
| `Tilttek\ProgressionBundle\Infrastructure\Event\LevelDown` | Une annulation ramène un sujet à un niveau inférieur | `change` |
| `Tilttek\Progression\ReachedMilestone` | Un sujet dépasse un jalon, une fois par saison | piste, jalon, sujet, membre, saison, moment, activité |
| `Tilttek\Progression\Streak\StreakBroken` | La série d'un membre se brise, une fois | série, membre, longueur, dernière unité active, moment |
| `Tilttek\Progression\Streak\StreakStarted` | La première série d'un membre commence et il n'a pas de rappel : le lui offrir | série, membre, unité, moment |
| `Tilttek\Progression\Streak\StreakInDanger` | L'heure du rappel d'un membre est venue et sa journée attend encore son geste | série, membre, série en cours, unité, grâce restante, moment |

## Offrir le rappel

Le rappel d'une série en danger reste désactivé tant que le membre ne l'active pas : un écouteur de `StreakStarted`
l'offre (un avis avec un bouton), et le contrôleur qui reçoit la réponse appelle
`$progression->remindAt($member, $streak, '20:00')`. Un écouteur de `StreakInDanger` le passe aux notifications, sur un
ton neutre : la série en cours, et ce qui reste à faire aujourd'hui.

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
`LevelUp`, `ReachedMilestone`, `StreakBroken` et `StreakInDanger` sont répartis au moins une fois. Un écouteur qui
échoue laisse son annonce due, gardée dans la colonne `delivered` des gains et des jalons, et l'événement est réparti de
nouveau quand l'entrée est remise de nouveau, avec la prochaine activité du sujet, ou par
`ProgressionProjection::deliver()`. Pendant une reconstruction, seuls les niveaux au-dessus de ceux atteints avant sont
annoncés ; ni un niveau perdu ni une série brisée ne le sont, et les jalons ne sont jamais annoncés de nouveau.
