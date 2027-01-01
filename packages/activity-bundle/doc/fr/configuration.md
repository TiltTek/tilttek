<!-- phil-dev source-sha256=9a1e904add0b9f20a0414d1368b5886c8208f4b68056aca95dc35601464897f9 -->
# Configuration

```yaml
tilttek_activity:
    store: doctrine            # or memory, for tests
    connection: default        # the DBAL connection of the journal
    verbs: []                  # the declared verbs, as patterns; empty accepts every verb
    rules: {}                  # who may record a verb, and the bounds of its quantity, by pattern
    out_of_play: []            # the members who earn nothing and appear in no ranking
    webhooks:
        bus: messenger.bus.default
        subscriptions: {}      # the receivers told of the gestures of chosen verbs
    gap_wait: PT10S            # how long the reading waits for a position not yet committed
    batch_size: 500            # entries read at a time by a projection, and by the export of a member
    lock_factory: lock.factory # the locks that keep two runs of a projection apart; ~ for none
    projections: live          # live, messenger or manual
    projection_bus: messenger.bus.default   # the bus of the projections' messages, in messenger mode
    dates:
        past: P30D             # how long before now a gesture may be dated; ~ for no bound
        ahead: PT5M            # how long after now a gesture may be dated
    privacy:
        member_kind: member    # a data subject "44" is the member "member:44"
```

| Clé | Valeur par défaut | Sens |
|---|---|---|
| `store` | `doctrine` | `doctrine` garde le journal et les points de reprise dans la base de données ; `memory` les garde dans le processus, pour les tests |
| `connection` | `default` | La connexion DBAL, `doctrine.dbal.<name>_connection` ; l'écouteur du schéma y est lié |
| `verbs` | `[]` | Des motifs comme `game.played`, `game.*` ou `*` ; un motif erroné échoue à la compilation du conteneur ; un verbe non déclaré lève `UnknownVerb` à son enregistrement |
| `rules` | `{}` | Par motif : `source` (`server`, par défaut, ou `client`), `min` et `max` (1 et 1 000 000 000), `measure` (faux) et `max_step` (aucun, pour une mesure seulement) ; une règle déclare son motif comme verbe ; une règle erronée échoue à la compilation du conteneur ([Enregistrer l'activité](recording.md#règles-et-membres-hors-jeu)) |
| `out_of_play` | `[]` | Des références de membres comme `member:44` ; les services qui implémentent `OutOfPlay` répondent pour les autres |
| `webhooks.bus` | `messenger.bus.default` | Le bus de Messenger sur lequel les livraisons sont envoyées |
| `webhooks.subscriptions` | `{}` | Par nom : `url`, `secret`, `verbs` et `consent` ([Webhooks](webhooks.md)) |
| `gap_wait` | `PT10S` | Une durée ISO 8601 : combien de temps la lecture du journal dans la base de données attend une position manquante sous une entrée visible, à partir du moment où cette entrée a été écrite ([Le journal dans la base de données](database.md#dates-et-positions)) |
| `batch_size` | `500` | Au moins 1 |
| `lock_factory` | `lock.factory` | Le service du `LockFactory` de Symfony dont les verrous séparent deux exécutions d'une projection ; son magasin est partagé par tous les serveurs ([Projections](projections.md#une-exécution-à-la-fois)) ; `~` pour aucun verrou ; sans effet avec `store: memory` |
| `projections` | `live` | `live` : chaque nouvelle entrée fait rattraper les projections qui la lisent, dans la même requête ; `messenger` : elle leur envoie un message `CatchUpProjection` ([Projections](projections.md)) ; `manual` : seule `tilttek:activity:catch-up` les fait rattraper |
| `projection_bus` | `messenger.bus.default` | Le bus de Messenger sur lequel les messages sont envoyés et traités, en mode `messenger` |
| `dates.past` | `P30D` | Une durée ISO 8601 : un geste daté plus tôt avant l'horloge lève `InvalidActivity` ; `~` lève la borne, pour une application qui importe un historique |
| `dates.ahead` | `PT5M` | Une durée ISO 8601 : un geste daté plus tard après l'horloge lève `InvalidActivity` |
| `privacy.member_kind` | `member` | La sorte de la référence que représente une personne concernée de `phil/privacy-bundle` |

Les services ne gardent aucun état entre les requêtes : ils sont sûrs dans un *worker*. Le journal et les points de
reprise en mémoire, pour les tests, se vident quand le noyau se réinitialise.

## Porter la configuration sur un autre site

Les verbes, leurs règles et les abonnements vivent dans les fichiers de configuration de l'application, déployés avec
son code. Pour vérifier que le site en ligne déclare ce que déclare le site d'essai, exportez l'un et importez-le dans
l'autre :

```bash
bin/console tilttek:activity:export-configuration > activity.json      # on the test site
bin/console tilttek:activity:import-configuration activity.json         # on the live site
bin/console tilttek:activity:import-configuration activity.json --check # in a deployment: fails on a difference
```

Le fichier est du JSON — `format` `tilttek/activity-configuration`, `version` 1, `verbs`, `rules`, `webhooks` — et ne
contient ni adresse, ni secret, ni membre : ils restent propres à chaque site. L'import le lit strictement, liste en
quoi il diffère de la configuration de ce site, et donne le YAML qui déclare la même chose, l'adresse et le secret de
chaque abonnement lus dans des variables d'environnement nommées d'après lui (`TILTTEK_ACTIVITY_WEBHOOK_DISCORD_URL`).
Deux abonnements dont les noms donnent les mêmes variables, comme `a-b` et `a_b`, sont refusés : renommez l'un d'eux.
Un abonnement qui ne demande le consentement que d'un côté est signalé comme tel.
Il n'écrit aucun fichier : la configuration, c'est du code. Il a besoin de `symfony/yaml`.
