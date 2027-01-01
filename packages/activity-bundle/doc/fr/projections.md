<!-- phil-dev source-sha256=5691787d1b2c54090c3ecaede5e63a04fbebbe149898796d36621196db98e3a6 -->
# Projections et commandes

## Écrire une projection

Un service qui implémente `Tilttek\Activity\Projection\Projection` reçoit l'étiquette `tilttek_activity.projection`
par configuration automatique et rejoint `Projections`. Son point de reprise est gardé dans
`tilttek_activity_checkpoint` sous son nom. La projection garde son propre état où elle veut — sa propre table, un
cache — et doit tolérer de voir une entrée deux fois après un plantage (consultez la documentation de la bibliothèque).

## Projections en direct

Avec `projections: live`, la valeur par défaut, chaque nouvelle entrée fait rattraper, dans la même requête, chaque
projection dont le filtre la lit. Une projection qui échoue laisse passer son exception une fois l'entrée écrite, et
son point de reprise reste avant l'entrée : la même requête répétée sous la même clé la fait rattraper, comme l'entrée
suivante. Elle ne retient pas les autres : chacune est essayée, puis le premier échec sort.

## Projections par Messenger

Avec `projections: messenger`, chaque nouvelle entrée envoie un message `CatchUpProjection` sur le `projection_bus`,
pour chaque projection dont le filtre la lit ; `CatchUpProjectionHandler` fait rattraper cette projection. La requête
ne fait qu'écrire l'entrée et envoyer le message : acheminez le message vers un transport asynchrone.

```yaml
# config/packages/messenger.yaml
framework:
    messenger:
        transports:
            projections: '%env(MESSENGER_TRANSPORT_DSN)%'
        routing:
            Tilttek\ActivityBundle\Infrastructure\Messenger\CatchUpProjection: projections
```

```sh
bin/console messenger:consume projections --limit=1000
```

Le bundle n'achemine rien lui-même : le transport, ses nouvelles tentatives et le nombre de ses consommateurs sont le
choix de l'application, écrit dans son propre `framework.messenger.routing`. Sans route, Messenger traite le message
sur le bus dès son envoi, dans la requête, comme le font les projections en direct.

Le message ne porte que des identifiants : le nom de la projection et la position de l'entrée. L'activité reste dans le
journal, que lit le *handler*.

- **Le journal est la boîte d'envoi.** L'entrée est écrite avant l'envoi du message. Un message perdu en route est
  compensé par le message suivant de la projection, qui la fait rattraper au-delà de chaque entrée qu'elle n'a pas vue,
  par la même requête répétée sous la même clé (qui renvoie le message à chaque projection encore avant l'entrée), ou
  par `tilttek:activity:catch-up`.
- **Les points de reprise sont la boîte de réception.** Un message livré deux fois, ou après un message plus récent,
  trouve la projection déjà au-delà de son entrée et n'applique rien. Un message pour une projection que l'application
  n'a plus est abandonné.

Sans `symfony/messenger`, `projections: messenger` échoue à la compilation du conteneur.

## Projections manuelles

Avec `projections: manual`, rien ne suit le journal à mesure qu'il s'écrit : lancez `tilttek:activity:catch-up` depuis
une tâche planifiée.

## Une exécution à la fois

Deux requêtes, deux *workers* ou une commande peuvent vouloir faire rattraper la même projection au même moment : un
verrou par projection les sépare, pour qu'ils n'appliquent pas deux fois les mêmes entrées. Un rattrapage qui trouve une
autre exécution en cours n'applique rien et rend 0 : cette exécution reprend ce qui reste avant de finir. Un geste
enregistré pendant une longue reconstruction ne l'attend pas non plus, et ses points arrivent un peu plus tard. Une
reconstruction attend son tour.

Les verrous sont ceux de `lock_factory`, par défaut le `lock.factory` de FrameworkBundle. Le magasin par défaut de
Symfony ne vaut que pour un serveur. Avec plusieurs serveurs, donnez un magasin de verrous partagé, Redis ou la base de
données :

```yaml
# config/packages/lock.yaml
framework:
    lock: '%env(LOCK_DSN)%'
```

- Deux applications ne partagent pas un magasin de verrous, comme la même base Redis : elles retiendraient les
  projections l'une de l'autre.
- Un processus qui meurt laisse son verrou cinq minutes au plus ; le rattrapage suivant continue ensuite. Un lot dure
  moins que cela : baissez `batch_size` pour une projection très lente.
- Une transaction que l'application garde ouverte autour du geste est validée après la libération du verrou : un autre
  processus peut encore lire l'ancien point de reprise. `apply()` tolère quand même une répétition.

## Commandes

| Commande | Fait |
|---|---|
| `tilttek:activity:catch-up [projection…]` | Remet à chaque projection, ou à celles nommées, les entrées qu'elle n'a pas vues, et indique combien chacune en a appliqué ; continue après l'échec d'une projection, la nomme et se termine en erreur |
| `tilttek:activity:rebuild <projection> [--since=2026-11-01]` | Remet la projection à zéro à partir de la date — en entier sans elle — et rejoue cette période du journal |
| `tilttek:activity:status` | Énumère les projections et de combien de positions le journal dépasse le point de reprise de chacune |

Le message d'un échec ne s'écrit qu'avec `-v` : il peut contenir une donnée d'un membre.

« Positions behind » est un maximum : les positions des entrées effacées comptent aussi. Un retard de 0 ne dit pas que
tout a été lu : pendant `gap_wait` après une position manquante, les entrées au-dessus ne comptent pas.

La date de `--since` est en UTC, quel que soit le fuseau de PHP, à moins qu'elle donne un décalage, comme
`2026-11-01T00:00:00-05:00`. Une reconstruction arrêtée en route est terminée par le rattrapage suivant de la projection,
sur la même période. Les entrées que la projection n'avait pas encore vues lui sont remises quelle que soit leur date ;
une projection qui n'a rien vu lit tout le journal. Une projection inconnue ou une date illisible termine la commande sur une erreur et ne
change rien.
