<!-- phil-dev source-sha256=c7711b6c54073cf32006b7dc9f4abbbd2c7465c27cf7c6f9a5a42290e758cd54 -->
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

### La partie en cours

Un titre réutilisé d'une partie à l'autre amène sa présence avec lui : qui a quitté la partie du printemps sans être
scanné à la sortie serait encore sur la liste de celle de l'été. Quand vos participants gardent leurs titres, dites à
`SiteRegister` l'instant où les portes de cette partie ouvrent :

```php
$register = new SiteRegister($ledger, $roster, opensAt: $game->gatesOpenAt);
```

- Une dernière entrée avant cet instant est celle d'une partie passée : le participant n'est ni sur la liste de sécurité
  ni parmi ceux qui sont venus, et ne reçoit pas d'expérience.
- Si le registre le croit encore à l'intérieur depuis ce temps-là et qu'une porte de cette partie lui refuse l'entrée ou
  la sortie, il est sur la liste, à vérifier : il est peut-être bien sur le terrain. Il ne compte pas parmi ceux qui
  sont venus tant qu'aucune entrée n'est enregistrée.
- **Donnez un instant d'avant la toute première arrivée**, y compris celle de l'équipe qui monte le site : qui serait
  entré plus tôt manquerait à la liste de sécurité. L'horloge d'une porte hors ligne peut être fausse : gardez une marge
  de quelques heures.
- Les entrées d'un participant venu à cette partie comptent celles des parties passées : le registre ne les sépare pas.

Sans `opensAt`, toutes les entrées comptent. Un titre par partie reste le moyen le plus sûr.

### Une présence à vérifier

`Presence::$toVerify` est vrai quand les portes ne peuvent pas dire si un participant est sur le terrain :

- une porte sans réseau envoie ses lectures plus tard, et sa sortie arrive après son retour : le registre le croit
  dehors alors qu'il est sur le terrain ;
- il est à l'intérieur, et une porte lui a refusé la sortie : son badge est révoqué, ou n'ouvre pas ce point de
  contrôle. Il est peut-être parti quand même.

Le participant reste sur la liste de sécurité, que votre écran marque « à vérifier », jusqu'à ce qu'une lecture règle la
question. Les lectures ne sont jamais remises en ordre selon leur heure : l'horloge d'un appareil peut être fausse.

Quand un tel participant entre, personne ne le retient : le poste de `phil/checkin-bundle` avertit l'équipe, qui regarde
qui est entré, puis confirme d'un bouton. **Ajoutez les cibles `toConfirm` et `confirm` à la page de chaque porte**,
comme le montre le guide du bundle, sous « A presence to confirm » de son `doc/javascript.md`. Sans elles,
l'avertissement vient avec le résultat, et la lecture suivante le remplace.

### Ce que les portes doivent respecter

- **Le titre du terrain est lu aux portes du terrain seulement.** Le registre garde une présence par titre, quel que
  soit le point de contrôle : une sortie lue à la porte d'un atelier retire le participant de la liste de sécurité alors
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
Un don à personne est refusé par `AwardRefused`. `AttendanceAwards` n'enregistre rien lui-même : écrivez le don dans
tilttek/progression, comme ci-dessous, ou là où l'application garde l'expérience, une fiche de personnage, une fois par
partie, sous l'identifiant de la partie.

### Dans tilttek/progression

Avec tilttek/activity et tilttek/progression installés, `Progression\ExperienceJournal` écrit le don dans le journal que
lit progression, une activité par participant :

```php
$experience = new ExperienceJournal($journal, $subjects);
$report = $experience->record($award);
$experience->cancel('game:2027-spring', 'member:ana'); // Ana's alone
```

`$subjects` est à vous : `Progression\ExperienceSubjects` donne, pour les participants d'une partie, le membre et, pour
une piste qui suit les personnages, son personnage de cette partie. La règle de la piste lit le verbe `larp.attended`, et
les points sont la quantité de l'activité : `new ExperienceRule('games', [ExperienceJournal::VERB], 1)` les donne tels
quels.

- **Jamais deux fois** : un participant a une activité par partie. Après un échec en chemin, écrivez de nouveau le don
  en entier.
- **Un à la fois** : `cancel()` reprend ce qu'un participant a reçu pour une partie, et à lui seul. C'est pour de bon :
  le don écrit de nouveau ne le rend pas.
- **Ce qui reste à régler** : `ExperienceReport` nomme les participants inscrits maintenant (`recorded`), ceux qui
  l'étaient déjà (`already`), ceux dont l'expérience a été reprise (`cancelled`), ceux qui ont déjà d'autres points ou un
  autre personnage pour cette partie (`conflicting`) et ceux pour qui vous n'avez donné personne (`unmatched`). Rien ne
  change pour les deux derniers tant que quelqu'un n'a pas tranché.
- **À temps** : le journal refuse une activité datée de trop loin, trente jours par défaut. L'activité porte l'instant du
  don, pas celui de la partie.

La raison et l'auteur restent dans l'`ExperienceAward` : gardez-le avec la partie.
