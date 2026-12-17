<!-- phil-dev source-sha256=4d8f2bc059268ba8f2862b3d89d71fdd161bf19d1787ce64edab576a008358ff -->
# Configuration

```yaml
tilttek_quests:
    store: doctrine               # or memory, for tests
    connection: default           # the Doctrine DBAL connection
    timezone: America/Toronto     # the timezone the quests' dates are read in
    catalog: configuration        # or doctrine: the quests are kept in the database
    quests:
        first-steps:
            ordered: true
            steps:
                - { code: play, verbs: ['game.played'], count: 3 }
                - { code: write, verbs: ['sheet.published'] }
            rewards: [{ kind: points, code: xp, amount: 50 }, { kind: badge, code: newcomer }]
        winter-reading:
            admission: accept
            recurs: { from: '12-21', until: '03-20' }
            steps: [{ verbs: ['book.read'], total: 300 }]
        thousand-games:
            kind: community
            opens: '2026-12-01'
            closes: '2027-01-01'
            steps: [{ verbs: ['game.played'], count: 1000 }]
        raid:
            kind: team
            steps: [{ verbs: ['dungeon.cleared'], count: 5 }]
        ten-games:
            kind: duel
            duel: { length: P7D }
            steps: [{ verbs: ['game.played'], count: 10 }]
        riddle-of-the-night:
            daily: { at: '04:00' }
            pool: tonight
            steps: [{ verbs: ['riddle.solved'] }]
    duels:
        offer_lifetime: P7D       # how long a duel offer waits for its answer
    draw:
        pools: { tonight: 2 }     # how many quests of each pool a member draws each day
        at: '04:00'               # the time the club's day turns over at
        timezone: ~               # the club's timezone, the quests' by default
        salt: '%kernel.secret%'   # the site's secret the draws are computed with
    projection: quests            # the name of the projection's checkpoint
    translation_domain: tilttek_quests
    privacy:
        member_kind: member       # a data subject's value is the identifier of member:<value>
```

Chaque quête est la définition que lit `QuestReader`. Consultez la documentation de la bibliothèque sur les quêtes et
les étapes, les calendriers et les chaînes, et les genres. Une quête erronée, une chaîne brisée ou un fuseau horaire
inconnu échoue à la compilation du conteneur, avec le message de la bibliothèque. Les quêtes sont configurées ici ou
gardées en base de données (`catalog: doctrine`), mais pas les deux.

## Les quêtes du jour

Une quête avec `daily` revient chaque jour du club, à son heure de bascule `at` dans son `timezone` (celui des quêtes
par défaut) : à `04:00`, une partie finie à 0 h 10 compte pour la soirée de la veille, et le détail montre jusqu'à
quand dure la journée. Une quête personnelle qui nomme un `pool` est l'une des quêtes du jour : avec `draw.pools`,
chaque membre en tire tant chaque jour, les mêmes toute la journée, à partir de l'heure de bascule `draw.at` dans
`draw.timezone`. Une quête d'un groupe ne compte pour un membre que les jours où elle est tirée pour lui ; sans
`draw.pools`, aucune ne compte.

Les tirages sont calculés à partir du groupe, du jour, du membre, de la quête et de `draw.salt`, jamais gardés : une
reconstruction les rejoue tels qu'ils étaient. Le sel est `%kernel.secret%` par défaut, et les tirages sont calculés
sous une clé que HKDF-SHA256 en dérive avec une étiquette propre, jamais sous le secret lui-même ; le changer (ou
changer le secret) change les tirages, y compris les tirages passés qu'une reconstruction rejoue. Un groupe, une heure
de bascule ou un fuseau mal écrit échoue à la compilation du conteneur.

## Les quêtes qui reviennent

Avec `phil/almanac` installé, la clé `recurs` fait revenir une quête chaque année aux dates que calcule l'almanach. Ce
sont des jours entiers dans le fuseau horaire configuré :

```yaml
recurs: { from: 'easter - 2 days', until: 'easter + 1 day' }   # from Good Friday to Easter Monday
recurs: { from: '10-25', days: 7 }                              # a week from October 25
recurs: { from: 'winter solstice', days: 3 }
```

`from` est une règle écrite dans les mots de l'almanach. La quête dure `days` jours, un seul par défaut, ou jusqu'au
premier jour d'une autre règle avec `until`. Chaque occurrence porte le nom de sa date d'ouverture, comme `2027-03-26`,
et la quête s'accomplit une fois par occurrence.

Les services ne gardent aucun état d'une requête à l'autre : ils sont sûrs dans un *worker*. Les dépôts en mémoire,
pour les tests, se vident quand le noyau se réinitialise, et la projection oublie ce que sa dernière reconstruction
avait gardé pour la relecture.
