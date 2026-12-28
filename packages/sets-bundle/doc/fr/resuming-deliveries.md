<!-- phil-dev source-sha256=de98a224aaa069b01ae8ea095459a1d5d78e93901cef75acbac6df4cef79dfe7 -->
# Reprendre les remises

Une complétion dont le gestionnaire d'événement a levé une exception reste non remise jusqu'à ce qu'elle soit annoncée
de nouveau. La commande, le message et le planificateur appellent `Sets::deliverPending()`, qui annonce les complétions
des détenteurs qui attendent depuis le plus longtemps ; un détenteur dont la remise a échoué est passé jusqu'à la fin du
délai du recul, et les échecs répétés sont annoncés par un événement `Tilttek\Sets\Event\DeliveryKeepsFailing`.

## La commande

```sh
bin/console tilttek:sets:deliver                      # the 100 holders waiting the longest
bin/console tilttek:sets:deliver --limit=1000         # up to 1 000 holders, at most 10 000
bin/console tilttek:sets:deliver --holder=member:1042 # every undelivered completion of one holder
```

Elle affiche combien de complétions ont été remises. Quand un gestionnaire lève une exception, les autres détenteurs
sont informés quand même et la commande se termine en échec en disant combien de complétions ont été remises et quelle
exception a été levée en premier, pour qu'une tâche cron ou une surveillance le voie. Elle nomme seulement la classe de
cette exception : son message peut contenir des données personnelles. Ajoutez `-v` pour le lire. `--limit` ne s'applique
pas avec `--holder`, qui informe le détenteur tout de suite, repoussé ou non.

## Le planificateur

Le planificateur `tilttek_sets` envoie un message `DeliverPendingCompletions` toutes les cinq minutes, pour les 100
détenteurs qui attendent depuis le plus longtemps. Un *worker* consomme le planificateur par son transport,
`scheduler_tilttek_sets` :

```sh
bin/console messenger:consume scheduler_tilttek_sets
```

Une exécution dont un gestionnaire a levé une exception se termine par `DeliveryFailed`, que le *worker* journalise ;
l'exécution suivante informe de nouveau le reste.

### L'état du planificateur

Le bundle ajoute en tête `stateful: true` et `process_only_last_missed_run: true` à `scheduler.schedules.tilttek_sets`.
Le planificateur garde sa dernière exécution dans le pool `cache.scheduler`, bâti sur `cache.app`, pour qu'un *worker*
qui redémarre reprenne où le précédent s'est arrêté, et, quand le service `lock.factory` existe, il tourne sous le
verrou `scheduler_tilttek_sets`, dans un seul *worker* à la fois. Après un arrêt, les exécutions manquées entre-temps
n'en font qu'une : une exécution informe les détenteurs qui attendent depuis le plus longtemps, quel que soit son
moment, et les exécutions manquées n'auraient qu'informé de nouveau les mêmes détenteurs.

Les options de l'application passent par-dessus celles-ci, par exemple :

```yaml
# config/packages/scheduler.yaml
scheduler:
    schedules:
        tilttek_sets:
            cache_pool: cache.shared        # a pool every host reads
            lock_factory: app.lock_factory  # a lock store every host shares
```

`stateful: false`, sans `lock_factory`, retire l'état et le verrou. `cache.app` garde ses éléments sur le système de
fichiers par défaut, et `lock.factory` prend le magasin que l'application donne au composant Lock, comme `LOCK_DSN` dans
la recette de Symfony : quand les *workers* du planificateur tournent sur plusieurs hôtes, donnez-leur un pool et un
magasin de verrous partagés, comme Redis ou une base de données, sinon chaque hôte garde son propre état et son propre
verrou. Un verrou empêche seulement deux *workers* d'envoyer la même exécution : un message que Messenger livre de
nouveau après un échec atteint quand même le *handler* une deuxième fois. Un stockage de complétions qui implémente
`Tilttek\Sets\Contract\DeliveryClaims` empêche une telle exécution, ou un `record()` au même moment, d'annoncer une
complétion que son *worker* est en train d'annoncer ; sans lui, les gestionnaires idempotents des événements absorbent
le deuxième événement.

## Router le message

Le message est traité par le *worker* qui consomme le planificateur. Pour le traiter ailleurs, routez-le vers un autre
transport :

```yaml
# config/packages/messenger.yaml
framework:
    messenger:
        routing:
            Tilttek\SetsBundle\Infrastructure\Messenger\DeliverPendingCompletions: async
```

Sans le Scheduler, une tâche cron qui exécute la commande fait de même.
