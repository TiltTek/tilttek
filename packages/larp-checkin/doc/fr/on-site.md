<!-- phil-dev source-sha256=25109dc5bb539159ba2946eae76431f3e4ddae7a189029b8df88c92a1e4cac99 -->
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

`Presence::$toVerify` est vrai quand les portes ne peuvent pas dire si un participant est sur le terrain :

- une porte sans réseau envoie ses lectures plus tard, et sa sortie arrive après son retour : le registre le croit dehors
  alors qu'il est sur le terrain ;
- il est à l'intérieur, et une porte lui a refusé la sortie : son badge est révoqué, ou n'ouvre pas ce point de contrôle.
  Il est peut-être parti quand même.

Le participant reste sur la liste de sécurité, que votre écran marque « à vérifier », jusqu'à ce qu'une lecture règle la
question. Les lectures ne sont jamais remises en ordre selon leur heure : l'horloge d'un appareil peut être fausse.

Quand un tel participant entre, personne ne le retient : le poste de `phil/checkin-bundle` avertit l'équipe, qui regarde
qui est entré, puis confirme d'un bouton. **Ajoutez les cibles `toConfirm` et `confirm` à la page de chaque porte**, comme
le montre le guide du bundle, sous « A presence to confirm » de son `doc/javascript.md`. Sans elles, l'avertissement vient
avec le résultat, et la lecture suivante le remplace.

### Ce que les portes doivent respecter

- **Le titre du terrain est lu aux portes du terrain seulement.** Le registre garde une présence par titre, quel que soit
  le point de contrôle : une sortie lue à la porte d'un atelier retire le participant de la liste de sécurité alors
  qu'il est sur le terrain. Donnez aux ateliers des titres à eux, ou n'y lisez aucune sortie.
- **Un badge réimprimé garde l'identifiant de son titre**, et seul son code change. Sous un nouvel identifiant, le
  participant manque à la liste, et sa sortie est refusée.
- **Une sortie refusée laisse le participant sur la liste**, à vérifier : l'équipe à la porte note si la personne est
  partie.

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
