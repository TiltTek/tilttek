<!-- phil-dev source-sha256=6ede89f68ba35b0cfc7de27d4c679b3c286695fce0ddfa21a81de2d9ec8211e3 -->
# Sur le terrain

## La liste de sécurité

`SiteRegister` lit le registre de phil/checkin pour chaque participant de la liste, 500 titres à la fois, et répond
dans l'ordre de la liste :

| Méthode | Réponse |
|---|---|
| `onSite()` | les participants encore à l'intérieur et ceux à vérifier : la liste que l'équipe appelle quand la partie finit ou que le temps tourne |
| `attended(Role ...$roles)` | les participants entrés au moins une fois, des rôles demandés, de tous les rôles quand aucun n'est nommé |
| `presences()` | chaque participant, avec ses entrées, s'il est à l'intérieur ou à vérifier et quand il est entré la dernière fois |

Chaque réponse est une liste de `Presence` : le participant, le nombre d'entrées, s'il est à l'intérieur, sa dernière
entrée et s'il est à vérifier. Un participant parti sans être scanné à la sortie reste sur la liste de sécurité :
l'équipe va voir plutôt que de deviner. Une liste tient 20 000 participants au plus, chaque titre une fois ; une liste
plus grande, ou qui nomme un titre deux fois, est refusée.

Le registre garde une présence par titre : une partie donne à chaque participant un titre à lui.

### Une présence à vérifier

Une porte sans réseau envoie ses lectures plus tard. Quand la sortie d'un participant arrive après son retour, le
registre le croit dehors alors qu'il est sur le terrain. À partir de la 0.3.2, `phil/checkin` le dit, et
`Presence::$toVerify` est vrai : le participant reste sur la liste de sécurité, que l'écran marque « à vérifier »,
jusqu'à sa prochaine lecture faite en ligne. Les lectures ne sont jamais remises en ordre selon leur heure : l'horloge
d'un appareil peut être fausse. Les versions antérieures de `phil/checkin` ne disent rien du doute, et le participant
manque à la liste : mettez-le à jour avant une partie qui lit hors ligne.

### Ce que les portes doivent respecter

- **Le titre du terrain est lu aux portes du terrain seulement.** Le registre garde une présence par titre, quel que soit
  le point de contrôle : une sortie lue à la porte d'un atelier retire le participant de la liste de sécurité alors
  qu'il est sur le terrain. Donnez aux ateliers des titres à eux, ou n'y lisez aucune sortie.
- **Un badge réimprimé garde l'identifiant de son titre**, et seul son code change. Sous un nouvel identifiant, le
  participant manque à la liste, et sa sortie est refusée.
- **Une sortie refusée laisse le participant sur la liste.** `phil/checkin` refuse la sortie d'un titre révoqué, ou à un
  point de contrôle que le titre n'ouvre pas : l'équipe à la porte note que la personne est partie.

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
