<!-- phil-dev source-sha256=9c688de29e7901c4d1674809acb172579e361cf1a51aabc9815bf9572dee2d71 -->
# Planification

Trois tâches attendent l'horloge : l'instantané de chaque classement à la fin de sa période, le règlement de chaque
semaine d'une ligue, et les gestes qui sortent de chaque fenêtre glissante. Chacune est idempotente (faite une seule
fois, peu importe qui la demande en premier) et trouve seule ce qui est dû, chaque classement dans son fuseau horaire.
Elles s'exécutent donc à une fréquence régulière plutôt qu'au minuit d'un classement.

Deux exécutions au même moment (deux *workers* sans verrou partagé, une commande à côté de la planification) annoncent
elles aussi chaque instantané et chaque règlement une seule fois : l'instantané et la semaine sont écrits par une
insertion qui laisse une ligne déjà là telle quelle, et seule l'exécution dont l'insertion aboutit distribue
`SnapshotTaken`, `LeagueSettled` ou `TopReached`. Une exécution qui a perdu la course compte quand même l'instantané
qu'elle a tenté dans ce que renvoie `TakeDueHandler`.

## Symfony Scheduler

```yaml
tilttek_leaderboards:
    schedule:
        enabled: true
        frequency: '1 hour'
```

Avec le calendrier activé, le bundle enregistre le calendrier `tilttek_leaderboards`, qui envoie un message `TakeDue` à
cette fréquence, et `TakeDueHandler`, qui prend les instantanés dus, règle les semaines dues et fait glisser les
fenêtres. Un *worker* le consomme :

```sh
bin/console messenger:consume scheduler_tilttek_leaderboards
```

`TakeDue` ne porte rien : ce qui est dû se lit dans les stockages quand le message est traité. Activer le calendrier
sans `symfony/scheduler` échoue à la compilation du conteneur.

### L'état de la planification

Le bundle ajoute en tête `stateful: true` et `process_only_last_missed_run: true` à
`scheduler.schedules.tilttek_leaderboards`. La planification garde sa dernière exécution dans le pool `cache.scheduler`,
bâti sur `cache.app`, pour qu'un *worker* qui redémarre reprenne où le précédent s'est arrêté, et, quand le service
`lock.factory` existe, elle tourne sous le verrou `scheduler_tilttek_leaderboards`, dans un seul *worker* à la fois.
Après un arrêt, les exécutions manquées entre-temps n'en font qu'une : une exécution trouve seule chaque instantané,
règlement et fenêtre dus, quelle que soit l'heure, de sorte que les exécutions manquées n'auraient plus rien trouvé à
prendre.

Les options de l'application passent par-dessus celles-ci, par exemple :

```yaml
# config/packages/scheduler.yaml
scheduler:
    schedules:
        tilttek_leaderboards:
            cache_pool: cache.shared        # a pool every host reads
            lock_factory: app.lock_factory  # a lock store every host shares
```

`stateful: false`, sans `lock_factory`, retire l'état et le verrou. `cache.app` garde ses éléments sur le système de
fichiers par défaut, et `lock.factory` prend le magasin que l'application donne au composant Lock, comme `LOCK_DSN` dans
la recette de Symfony : quand les *workers* de la planification tournent sur plusieurs hôtes, donnez-leur un pool et un
magasin de verrous partagés, comme Redis ou une base de données, sinon chaque hôte garde son propre état et son propre
verrou. Un verrou empêche seulement deux *workers* d'envoyer la même exécution : un message que Messenger livre de
nouveau après un échec atteint quand même le *handler* une deuxième fois.

## Un cron

Sans Symfony Scheduler, les commandes font la même chose :

```sh
5 * * * * bin/console tilttek:leaderboards:snapshot && bin/console tilttek:leaderboards:settle && bin/console tilttek:leaderboards:slide
```

## Quand le planificateur est en retard

Un membre qui entre dans une division d'une nouvelle semaine règle d'abord, dans la requête, les semaines encore
ouvertes avant celle-ci : son palier est juste même quand aucun *worker* ne s'est exécuté. Les instantanés attendent la
prochaine exécution.
