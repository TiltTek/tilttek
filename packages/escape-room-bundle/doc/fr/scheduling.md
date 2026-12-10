<!-- phil-dev source-sha256=59bfe5a43a29748ebebfc92cf43aa109620f2dfdbea2f790c5e78dbf455b595f -->
# Planification

Une partie dont la minuterie a atteint zéro prend fin quand `GameDesk::expire()` est appelée : par le prochain coup
refusé, ou par l'horaire.

## Symfony Scheduler

```yaml
tilttek_escape_room:
    schedule:
        enabled: true
        frequency: 15 seconds   # how often the games due are looked for
        batch: 100              # how many one run ends at most
```

L'horaire `tilttek_escape_room` envoie un message `ExpireDue` à la fréquence donnée ; `ExpireDueHandler` met fin aux
parties échues, les plus anciennes d'abord. Le message ne transporte rien : les parties sont lues dans le magasin quand
il est traité. Lancez son *worker* :

```sh
php bin/console messenger:consume scheduler_tilttek_escape_room
```

Une partie déjà terminée, ou dont le temps n'est plus écoulé, est laissée telle quelle : un message traité deux fois, ou
par deux *workers* l'un après l'autre, met fin à chaque partie une seule fois. Deux exécutions au même moment — deux
*workers* sans verrou partagé, la commande à côté de la planification — y mettent fin une seule fois aussi : chacune
réserve d'abord l'échéance de la partie par une écriture conditionnelle, et seule celle dont la réservation aboutit y
met fin, distribue `GameFinished` et prévient les écrans. La partie prend fin au moment où sa minuterie a atteint zéro,
non au moment où l'horaire l'a trouvée, de sorte que le temps final est le même quelle que soit la fréquence.

### L'état de la planification

Le bundle ajoute en tête `stateful: true` et `process_only_last_missed_run: true` à
`scheduler.schedules.tilttek_escape_room`. La planification garde sa dernière exécution dans le pool `cache.scheduler`,
bâti sur `cache.app`, pour qu'un *worker* qui redémarre reprenne où le précédent s'est arrêté, et, quand le service
`lock.factory` existe, elle tourne sous le verrou `scheduler_tilttek_escape_room`, dans un seul *worker* à la fois.
Après un arrêt, les exécutions manquées entre-temps n'en font qu'une : une exécution met fin à toutes les parties échues
quand elle vient, les plus anciennes d'abord, de sorte que les exécutions manquées n'auraient plus rien trouvé à
terminer, et qu'aux quinze secondes par défaut un arrêt d'une heure enverrait sinon des centaines de messages d'un coup.

Les options de l'application passent par-dessus celles-ci, par exemple :

```yaml
# config/packages/scheduler.yaml
scheduler:
    schedules:
        tilttek_escape_room:
            cache_pool: cache.shared        # a pool every host reads
            lock_factory: app.lock_factory  # a lock store every host shares
```

`stateful: false`, sans `lock_factory`, retire l'état et le verrou. `cache.app` garde ses éléments sur le système de
fichiers par défaut, et `lock.factory` prend le magasin que l'application donne au composant Lock, comme `LOCK_DSN` dans
la recette de Symfony : quand les *workers* de la planification tournent sur plusieurs hôtes, donnez-leur un pool et un
magasin de verrous partagés, comme Redis ou une base de données, sinon chaque hôte garde son propre état et son propre
verrou. Un verrou empêche seulement deux *workers* d'envoyer la même exécution : un message que Messenger livre de
nouveau après un échec atteint quand même le *handler* une deuxième fois.

## La commande

```sh
php bin/console tilttek:escape-room:expire --limit=100
```

met fin aux parties échues, comme le fait l'horaire, depuis un *cron* ou à la main.
