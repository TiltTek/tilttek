<!-- phil-dev source-sha256=da8d51b9b069c038affca4f2aa5bcad1ef4e2e0dcbd5b5c9fb86bd58e7002ca3 -->
# Configuration

```yaml
tilttek_progression:
    store: doctrine            # or memory, for tests
    connection: default
    timezone: America/Toronto  # caps, calendar seasons, and a member's day when nothing says theirs
    tracks:
        player:
            curve: { type: quadratic, base: 50, levels: 60 }
            subject: member    # or object: the gesture's object, such as a character
            seasons: { length: quarter }
            rules:
                games: { verbs: ['game.played'], experience: 20, cap: { amount: 100, period: day } }
                wins: { verbs: ['game.won'], experience: 5, per_quantity: false, context: { ranked: true } }
            milestones:
                veteran: { level: 10 }
                thousand: { experience: 1000 }
        summer-event:
            curve: { type: table, thresholds: [100, 300, 600] }
            seasons:
                named:
                    - { code: summer-2026, start: '2026-06-21', end: '2026-09-22' }
            rules: { games: { verbs: ['game.*'], experience: 10 } }
    streaks:
        daily-play: { verbs: ['game.played'], unit: day, grace: { allowed: 1, window: 7 }, catch_up: '06:00', pause_per_year: 14 }
        weekly-writing: { verbs: ['page.written'], unit: week }
        club-night: { verbs: ['session.played'], schedule: [mon, wed, fri] }
    shared_streaks:
        limit: 5                   # how many shared streaks a member may be part of, invitations included
        lock_factory: lock.factory # the Symfony lock factory that holds that limit across processes
    timezone_context: timezone # the context key that carries the member's timezone; null for the configured one
    day_start: '04:00'         # when members' days start: a game finished at 01:00 counts for the day before
    day_start_context: day_start # the context key that carries the time the member's day starts at
    projection: progression
    translation_domain: tilttek_progression
    privacy:
        member_kind: member
```

| Option | Par défaut | Signification |
|---|---|---|
| `store` | `doctrine` | `doctrine` ou `memory` |
| `connection` | `default` | La connexion DBAL des neuf tables |
| `timezone` | `UTC` | Le fuseau horaire des plafonds, des saisons du calendrier et des journées des membres |
| `tracks.<name>.curve` | requis | `type` (`linear`, `quadratic`, `exponential`, `table`), `step`, `base`, `factor`, `levels` (2 à 1000, 100 par défaut), `thresholds` |
| `tracks.<name>.subject` | `member` | `member` ou `object` |
| `tracks.<name>.seasons` | aucune | `length` (`month`, `quarter`, `year`) ou `named` (une liste de `code`, `start`, `end`) |
| `tracks.<name>.rules.<name>` | — | `verbs` (requis), `experience` (requis, au moins 1), `per_quantity` (true), `cap` (`amount`, `period` : `day`, `week`, `month`, `year`, `ever`), `context` |
| `tracks.<name>.milestones.<code>` | — | `experience` (au moins 1) ou `level` (au moins 2) |
| `streaks.<name>` | — | `verbs` (requis), `unit` (`day` ou `week`), `grace` (`allowed` au moins 1, `window` au moins 2), `context`, `schedule` (`mon` à `sun`, série quotidienne seulement ; tous les jours si vide), `catch_up` (`HH:MM` après la fin d'une unité ; nul : un geste compte toujours pour sa propre unité), `pause_per_year` (0 à 366, 0 : aucune pause) |
| `shared_streaks.limit` | 5 | Le nombre de séries partagées dont un membre peut faire partie, invitations comprises |
| `shared_streaks.lock_factory` | `lock.factory` | Le service de la `LockFactory` dont les verrous tiennent à part deux invitations d'un membre, pour que la limite tienne quand deux arrivent en même temps ; son magasin doit être partagé par tous les processus de l'application (`flock`, celui par défaut de FrameworkBundle, ne tient que sur un seul hôte). Inutilisé avec le magasin `memory` |
| `timezone_context` | null | La clé du contexte de l'activité qui contient le fuseau horaire du membre |
| `day_start` | `00:00` | L'heure, `HH:MM`, où commencent les journées des membres quand rien ne dit la leur |
| `day_start_context` | null | La clé du contexte de l'activité qui contient l'heure où commence la journée du membre, `HH:MM` |
| `projection` | `progression` | Le nom sous lequel le point de reprise de la projection est gardé |
| `translation_domain` | `tilttek_progression` | Le domaine des textes des gabarits |
| `privacy.member_kind` | `member` | Le type de la référence de membre d'une personne concernée |

Les noms des pistes, des règles, des jalons et des séries sont gardés tels qu'écrits (`daily-play` reste
`daily-play`) ; les noms de contexte suivent la normalisation de Symfony, `the-role` devenant `the_role`. Une courbe à
qui il manque son palier, sa base, son facteur ou ses seuils, un niveau de jalon au-delà de la courbe, une grâce qui ne
couvre aucun trou, le calendrier d'une série hebdomadaire, un rattrapage qui n'est pas une heure, un fuseau horaire qui
n'existe pas échouent à la compilation du conteneur, avec l'`InvalidProgression`
de la bibliothèque. Une valeur du mauvais genre ou hors limites échoue avec l'`InvalidConfigurationException` de
Symfony.

Les services ne gardent aucun état d'une requête à l'autre : ils sont sûrs dans un *worker*. Les magasins en mémoire,
pour les tests, se vident quand le noyau est réinitialisé, et la projection oublie ce que sa dernière reconstruction a
gardé pour le rejeu.
