<!-- phil-dev source-sha256=27104bd61c6e303c81a94dd30729f37252ba946c3dbc396949350f4f70fa30f6 -->
# Sur le terrain

## La liste de sécurité

`SiteRegister` lit le registre de phil/checkin pour chaque participant de la liste, 500 titres à la fois, et répond
dans l'ordre de la liste :

| Méthode | Réponse |
|---|---|
| `onSite()` | les participants encore à l'intérieur : la liste que l'équipe appelle quand la partie finit ou que le temps tourne |
| `attended(Role ...$roles)` | les participants entrés au moins une fois, des rôles demandés, de tous les rôles quand aucun n'est nommé |
| `presences()` | chaque participant, avec ses entrées, s'il est à l'intérieur et quand il est entré la dernière fois |

Chaque réponse est une liste de `Presence` : le participant, le nombre d'entrées, s'il est à l'intérieur et sa
dernière entrée. Un participant parti sans être scanné à la sortie reste sur la liste de sécurité : l'équipe va voir
plutôt que de deviner. Une liste tient 20 000 participants au plus, chaque titre une fois ; une liste plus grande, ou
qui nomme un titre deux fois, est refusée.

Le registre garde une présence par titre : une partie donne à chaque participant un titre à lui.

## Le don d'expérience

`AttendanceAwards` donne de l'expérience à tous ceux qui sont venus à une partie, en un seul enregistrement, à partir
de la présence que les portes ont consignée — jamais d'une liste tapée après la partie.

```php
$award = $awards->award('game:2027-spring', 3, 'member:dee', 'Spring game, three days.');
// players alone; name the roles to reward others: ..., Role::Player, Role::NonPlayer)
```

L'`ExperienceAward` garde la partie, les points que chaque participant reçoit (de 1 à 10 000), qui les a donnés et
pourquoi (de 1 à 500 caractères sur une ligne), quand, en UTC, et les participants qui les reçoivent, chacun une fois.
Un don à personne est refusé par `AwardRefused`. La bibliothèque n'enregistre rien elle-même : l'application écrit le
don là où elle garde l'expérience — tilttek/progression, une fiche de personnage — une fois par partie, sous
l'identifiant de la partie.
