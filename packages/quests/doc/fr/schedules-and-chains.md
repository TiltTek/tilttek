<!-- phil-dev source-sha256=1232ce5b15781065b02fd07e9f50af2b789f94b1ba13aa9da03f54f8c65eb037 -->
# Calendriers et enchaînements

## Quand une quête est ouverte

Le `Schedule` d'une quête donne, pour n'importe quel moment, l'`Occurrence` dans laquelle il tombe, ou null quand la
quête est fermée :

- `Permanent` : toujours ouverte, une seule occurrence dont le code est vide ;
- `Dated` : ouverte de son ouverture, incluse, à sa fermeture, exclue ; l'une ou l'autre peut rester ouverte, mais pas
  les deux ;
- `Daily` : de retour chaque jour du club, d'une heure de bascule à la suivante, entre une ouverture et une fermeture
  quand elle en a ;
- un calendrier propre à l'application : des dates qui reviennent chaque année, lues dans la définition par un
  `ScheduleReader` donné à `QuestReader`. `tilttek/quests-bundle` en apporte un sur `phil/almanac`, sous la clé
  `recurs`.

Une occurrence a un code (vide pour une quête ouverte une seule fois, la date d'ouverture pour une quête qui revient),
une ouverture et une fermeture. **Une quête est accomplie une fois par occurrence et par sujet** : une quête qui revient
à chaque Pâques est accomplie de nouveau chaque année, et sa progression d'une année ne compte que l'activité de cette
année-là.

`QuestReader` lit `opens` et `closes` dans son fuseau horaire : minuit à Toronto n'est pas minuit en UTC.

## Le jour du club et son heure de bascule

Un `Rollover` dit quand le jour d'un club bascule, dans le fuseau du club : à 4 h à Montréal, la partie finie à 0 h 10
compte pour la soirée de la veille. Chaque jour porte le nom de la date où il commence, `2026-12-10`, et dure de sa
bascule, incluse, à la suivante, exclue : 23 ou 25 heures au changement d'heure, et une heure de bascule que l'horloge
saute ce jour-là commence le jour au premier moment après le saut.

```yaml
evening:
    daily: { at: '04:00', timezone: America/Toronto }   # or true: midnight in the reader's timezone
    steps: [{ verbs: ['game.played'], count: 3 }]
```

Une quête `Daily` s'accomplit une fois par jour. Son occurrence porte le nom du jour et se ferme à la bascule suivante :
le membre qui a fini trois parties à 23 h 40, 23 h 50 et 0 h 10 voit « 3 sur 3 » jusqu'à 3 h 59, ainsi que l'heure où
la quête revient (`QuestStatus::$occurrence->closesAt`, dans le fuseau du club) ; à 4 h, la progression repart à
« 0 sur 3 ». Lire un statut n'accomplit jamais une quête et ne donne aucune récompense.

## Les quêtes du jour tirées pour chaque membre

Une quête personnelle peut appartenir à un groupe, `pool: tonight`. `DailyDraw` tire, chaque jour du club et pour
chaque membre, un nombre de quêtes de chaque groupe parmi celles qui sont ouvertes quand le jour commence :

```php
$draw = new DailyDraw(Rollover::at('04:00', new DateTimeZone('America/Toronto')), $salt, ['tonight' => 3]);
$evaluator = new Evaluator($catalog, $contributions, $enrolments, $completions, $duels, $draw);

$quests->drawnToday($member, 'tonight'); // DrawnQuests: the codes, the day, until when
```

- **Le tirage est calculé, jamais gardé** : il ne dépend que du groupe, du jour, du membre, de la quête et du sel du
  site. Le même jour donne toujours les mêmes quêtes, une reconstruction rejoue les tirages tels qu'ils étaient, et
  ajouter une quête à un groupe laisse la plupart des tirages tels qu'ils étaient. Changer le sel ou les groupes change
  les tirages passés qu'une reconstruction rejoue.
- **Le sel est le secret du site** : sans lui, n'importe qui calcule les quêtes du jour de chaque membre. Les tirages
  sont calculés sous une clé que HKDF-SHA256 en dérive avec l'étiquette `DailyDraw::KEY_USAGE`, jamais sous le sel
  lui-même, pour que le même secret puisse servir à d'autres usages.
- **Une quête d'un groupe ne compte pour un membre que les jours où elle est tirée pour lui** : les autres jours, son
  statut lui est fermé, le tableau la laisse de côté, et l'accepter ou l'abandonner est refusé. Un groupe pour lequel
  le tirage n'a pas de nombre n'en tire aucune, et sans tirage aucune quête d'un groupe ne compte.
- **Un tirage vide dit pourquoi** : `DrawnQuests::isEmptyPool()` pour un groupe sans quête, `$open` à 0 pour un jour où
  aucune n'est ouverte. Rien ne retire en boucle.

Une quête du jour est de préférence `Daily` sur l'heure de bascule du tirage : sa progression repart alors à chaque
tirage.

## Enchaînements

`after` nomme la quête qu'une quête suit. **Accomplir la première ouvre la seconde pour le même sujet** : seule
l'activité à partir de ce moment compte pour elle, et la projection l'évalue tout de suite avec l'activité qui l'a
ouverte. Pour une quête qui en suit une qui revient, le plus récent accomplissement l'ouvre.

Un catalogue vérifie chaque enchaînement à sa construction : la quête suivie existe, elle est du même genre (un
enchaînement d'équipe reste un enchaînement d'équipe), et aucun enchaînement ne boucle sur lui-même. Un duel ne suit
aucune quête.
