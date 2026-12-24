<!-- phil-dev source-sha256=cbf300189a8e44da07754a51242c2cc9a4602d192b8403adf23166c28582b1ec -->
# Configuration

```yaml
tilttek_table_safety:
    store: doctrine                   # or memory, for tests
    connection: default               # the Doctrine DBAL connection
    table_access: App\TableSafety\Tables
    table_sessions: App\TableSafety\Sessions
    layout: base.html.twig            # the template the screens extend, block "body"
    defaults:                         # what a table that chose nothing uses
        tools: [lines-and-veils, consent-checklist, session-zero, x-card, script-change, open-door, check-in, stars-and-wishes]
        named_signals: false
        signals_seen_by: table        # or game-master: the discreet signal
        template: campaign            # one-shot, campaign, convention or online
    mercure:
        hub: mercure.hub.default      # the service of the hub; none by default
        hub_name: null                # the hub whose authorization cookie the viewers are given
        topic_prefix: 'urn:tilttek:table-safety:'
        subscription_lifetime: 300    # seconds before a screen renews its subscription, its viewer's role checked again
    cadence:                          # how many signals a participant raises at a table
        limit: 10
        seconds: 60
        answers: 2                    # how many answers a participant gives to one check-in
    retention: 30 days                # how long a signal is kept before the purge
    feedback_retention: 180 days      # how long stars and wishes are kept before the purge
    feedback_threshold: 3             # the stars and wishes of a session are shown in groups of this many participants
    kit_subdirectory: null            # where the kit's recipes are; the Toolkit's subdirectory when null
    privacy:
        participant_kind: member      # the kind of reference a data subject of phil/privacy-bundle stands for
```

| Option | Valeur par défaut | Effet |
|---|---|---|
| `store` | `doctrine` | Où les réglages, les réponses et les signaux sont gardés. |
| `connection` | `default` | La connexion Doctrine DBAL des stockages. |
| `table_access` | aucune | Le service qui implémente `TableAccess` ; sans lui, chaque écran est refusé. |
| `table_sessions` | aucune | Le service qui implémente `TableSessions`, qui dit quelles séances une table tient et qui y a pris part ; sans lui, chaque séance est inconnue et aucune étoile ni aucun souhait n'est gardé. |
| `layout` | `base.html.twig` | Le gabarit que les écrans étendent. |
| `defaults.tools` | tous les outils | Les outils d'une table qui n'a rien choisi ; un nom inconnu est refusé. |
| `defaults.named_signals` | `false` | Si un signal dit qui l'a levé. |
| `defaults.signals_seen_by` | `table` | Qui voit la carte X et Script Change. |
| `defaults.template` | `campaign` | Le gabarit intégré de la séance zéro. |
| `mercure.hub` | aucun | Le hub où chaque signal est diffusé ; sans lui, les écrans montrent les signaux au chargement. |
| `mercure.hub_name` | aucun | Le hub du témoin d'autorisation. |
| `mercure.topic_prefix` | `urn:tilttek:table-safety:` | Le préfixe des sujets. |
| `mercure.subscription_lifetime` | `300` | Combien de secondes dure un abonnement, de 30 à 3 600 : un lecteur qui a perdu son rôle cesse d'en recevoir les signaux dans ce délai. Voir [Temps réel](real-time.md#les-abonnements). |
| `cadence.limit`, `cadence.seconds` | `10`, `60` | Combien de signaux un participant lève à une table dans une fenêtre glissante de secondes, au-delà de quoi il reçoit 429 ; comptés dans le pool `cache.app`. |
| `cadence.answers` | `2` | Combien de réponses un participant donne à un point d'étape, de 1 à 10, au-delà de quoi une réponse est refusée : deux lui permettent de se raviser une fois. Une réponse est anonyme : la première n'est pas remplacée, et les deux comptent ; comptées dans le pool `cache.app` pendant un jour, sous le point d'étape et le participant, jamais sur la réponse. |
| `retention` | `30 days` | Un nombre et une unité — minutes, heures, jours, semaines ou mois. |
| `feedback_retention` | `180 days` | Combien de temps les étoiles et les souhaits sont gardés après leur dernier envoi, avant que `tilttek:table-safety:purge-feedback` les supprime ; un nombre et une unité. |
| `feedback_threshold` | `3` | Le nombre de participants dont un sommaire attend les étoiles et les souhaits, et qu'il rassemble par groupes entiers ; au moins 1. Une table ne le choisit jamais. |
| `kit_subdirectory` | aucun | Le sous-répertoire des recettes du kit sous le répertoire des composants. |
| `privacy.participant_kind` | `member` | Le genre de la référence de participant d'une personne concernée. |

Le catalogue de thèmes est le service `Catalogue` de `phil/content-warnings-bundle`, que l'application complète ou
remplace dans sa propre configuration ; sans ce bundle, la liste de base de `phil/content-warnings`.
