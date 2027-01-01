<!-- phil-dev source-sha256=a94673aa197cb55a61f87503c0f932246cb398b5ad364850b0cb73a4d90cd465 -->
# Quêtes et étapes

Une `Quest` est une liste de `Step` qu'un sujet accomplit. Chaque étape lit le journal de `tilttek/activity`.

## Étapes

```php
new Step('play', new Scope(['game.played'], ['system' => 'dnd5e']), 3);
new Step('read', new Scope(['book.read']), 300, StepMeasure::Total);
new Step('publish', new Scope(['sheet.published'])); // a first time
```

- **La portée** nomme les verbes par motif (`game.played`, `game.*` ou `*`) et les faits que doit contenir le contexte
  de l'activité, comparés strictement : `true` n'est pas `1`.
- **La mesure** dit ce qui compte : `Count`, chaque activité acceptée compte pour un ; `Total`, sa quantité compte.
- **La cible** va de 1 à 10^12 ; une étape qui demande une seule activité est une première fois.
- **Le code d'une étape** compte 1 à 64 lettres minuscules, chiffres, `_`, `.` ou `-`, commence par une lettre et est
  unique dans sa quête.

## Ordonnées ou libres

Une quête a de 1 à 50 étapes. Les étapes libres se font dans n'importe quel ordre, et la quête est accomplie au moment
où sa dernière étape est faite. **Les étapes ordonnées** ne comptent une activité pour une étape qu'à partir du moment
où l'étape précédente a été faite ; une étape dont la précédente n'est pas faite ne compte rien. Une même activité peut
compter pour deux étapes à la fois quand elle tombe dans les deux.

## Récompenses

Une quête déclare jusqu'à 20 `Reward` : un genre, ce qu'elle nomme dans ce genre, une quantité :

```php
new Reward('points', 'xp', 50);
new Reward('badge', 'explorer');
new Reward('item', 'die:crystal-d20');
```

Elles ne sont jamais exécutées. Quand la quête est accomplie, `QuestCompleted` les porte avec les membres à qui elles
vont, et l'application les donne (un mouvement de `tilttek/points`, une attribution manuelle de `tilttek/badges`, un
objet d'une collection) par les paquets qu'elle a, à chaque membre ses `QuestCompleted::shares($reward)`.

Chaque membre reçoit la quantité, sauf si la récompense est **partagée** : la quantité forme alors un lot d'unités
entières réparti entre les membres à qui elle va au prorata de ce que leur activité a apporté aux étapes, par les plus
forts restes. Chacun reçoit la partie entière de sa part exacte, puis les unités restantes vont une à une aux plus
grands restes, les égalités départagées comme le club l'a annoncé : `Split::Earliest`, le membre qui a contribué le
premier, ou `Split::Reference`, par référence. Sept jetons pour des activités de cinq, trois et deux donnent des parts
exactes de 3,5, 2,1 et 1,4 : 3, 2 et 1, et le septième au plus grand reste, soit 4, 2 et 1. Chaque `Reward\Share`
garde la part exacte, `numerator / denominator`, et dit si une unité vient d'un reste, pour l'expliquer. Un membre dont
l'activité n'a rien apporté ne reçoit rien, sauf si personne n'a rien apporté.

```php
new Reward('points', 'tokens', 7, Split::Earliest);
```

## Une définition à partir de valeurs simples

`QuestReader` lit une quête telle qu'une configuration ou une base de données la contient :

```yaml
winter-reading:
    kind: personal            # community, team or duel
    ordered: true
    admission: accept         # or automatic, for a personal or community quest
    opens: '2026-12-21'       # and closes, read in the reader's timezone
    closes: '2027-03-20'
    after: autumn-reading
    steps:
        - { code: start, verbs: ['book.opened'] }
        - { code: read, verbs: ['book.read'], total: 300, context: { genre: rpg } }
    rewards: [{ kind: points, code: xp, amount: 50 }, { kind: points, code: tokens, amount: 7, split: earliest }]
```

Une étape compte ses activités, additionne leurs quantités avec `total`, ou compte des valeurs différentes avec
`distinct` : `{ verbs: ['attendance.recorded'], distinct: [place], count: 5 }` demande cinq lieux, peu importe combien
de fois chacun a été visité. Une entrée est le nom d'une valeur du contexte, `@object` pour l'objet de l'activité, ou
`week:day` pour la semaine ISO de la date que contient la valeur `day` du contexte ; plusieurs entrées comptent leurs
combinaisons. Une activité sans l'une d'elles n'est pas comptée, sauf si l'entrée peut manquer, `?event`. Dans une quête
où plusieurs membres participent, chacun apporte ses propres valeurs.

Une étape sans `count` ni `total` demande une seule activité ; une étape sans `code` est nommée d'après sa place,
`step-1`, `step-2`… Une clé qu'aucune quête n'a est refusée : une faute de frappe ne passe donc pas en silence. Un duel
prend `duel: { length: P7D }`. Une quête qui revient chaque jour du club prend `daily`, et une quête personnelle du jour
tirée pour chaque membre nomme son `pool` : voir [Calendriers et enchaînements](schedules-and-chains.md).
