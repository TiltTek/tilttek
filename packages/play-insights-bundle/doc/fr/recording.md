<!-- phil-dev source-sha256=6812caed0cb5cc2387c427900e2b1fdf93e459b9ae02bb3a7c44043486a6a29a -->
# Compter le jeu

Chaque compte passe par `PlayRecorder`, qui prend ce qui est arrivé et un moment — le maintenant de l'horloge quand il
n'y en a pas — et jamais un joueur, un membre ou une session.

| Méthode | Compte |
|---|---|
| `stepStarted($quest, $step)` | Une étape de quête commencée. |
| `stepSucceeded($quest, $step)` | Une étape de quête réussie. |
| `stepFailed($quest, $step)` | Une étape de quête échouée : abandonnée, expirée, perdue. |
| `badgeUnlocked($badge)` | Un badge débloqué. |
| `levelReached($track, $level)` | Un niveau atteint sur une piste de progression. |
| `diceRolled($die, $count)` | Des dés d'un type lancés : `diceRolled('d6', 3)` pour 3d6 ; de 1 à 1 000 à la fois. |

Noms et parties sont des codes d'un catalogue : de 1 à 64 lettres, chiffres, points, tirets, soulignés ou `%` (pour
`d%`). Une valeur qui a la forme d'un identifiant — un UUID, un ULID, 16 chiffres hexadécimaux ou 10 chiffres décimaux
d'affilée — est refusée par `InvalidTally`, comme une adresse courriel, dont le `@` n'est pas celui d'un code.

## Depuis les quêtes, la progression et les badges

`PlayTallies` est un observateur des trois bibliothèques — `QuestObserver`, `ProgressionObserver` et `AwardObserver` —
qui lit ce qu'elles décident et laisse tomber à qui c'est arrivé :

| Événement | Compte |
|---|---|
| Une quête terminée | Chacune de ses étapes réussie, le jour où elle a été terminée. |
| Une montée de niveau, de 2 à 5 | Les niveaux 3, 4 et 5 atteints. |
| Un badge attribué | Le badge débloqué, le jour de l'attribution. |
| Une descente de niveau, un badge retiré, un jalon, une série, un duel | Rien. |

Le bundle écoute le `QuestCompleted` que répartit `tilttek/quests-bundle`. Les montées de niveau de
`tilttek/progression-bundle` et les attributions de `tilttek/badges-bundle` arrivent au répartiteur d'événements dans
des événements à elles, que l'application transmet :

```php
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Tilttek\BadgesBundle\Infrastructure\Event\BadgeAwarded;
use Tilttek\PlayInsightsBundle\Application\PlayTallies;
use Tilttek\ProgressionBundle\Infrastructure\Event\LevelUp;

final readonly class PlayInsightsListener
{
    public function __construct(private PlayTallies $tallies) {}

    #[AsEventListener]
    public function onLevelUp(LevelUp $event): void
    {
        $this->tallies->leveledUp($event->change);
    }

    #[AsEventListener]
    public function onBadgeAwarded(BadgeAwarded $event): void
    {
        $this->tallies->awarded($event->award, $event->badge);
    }
}
```

Les bibliothèques décident quand une quête est terminée, pas quand une étape commence ou échoue : l'application compte
ces deux-là par `stepStarted()` et `stepFailed()`. Quand `PlayTallies` écoute, elle ne compte pas les réussites une
deuxième fois.

## Le niveau 1 et l'abandon

Une montée de niveau compte les niveaux au-dessus de celui qu'on quitte : personne n'atteint le niveau 1 en montant.
Pour l'abandon au niveau 1, l'application appelle `levelReached($track, 1)` quand un joueur commence sur la piste.
