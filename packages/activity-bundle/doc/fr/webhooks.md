<!-- phil-dev source-sha256=53d8d674ab8417338b0ca90f6252cf1b9124c1d3a34aecde937dbac956b1e792 -->
# Webhooks

Un abonnement avertit une autre application — un robot Discord, un service de statistiques — des gestes des verbes
qu'il choisit, à mesure que chacun est enregistré ou annulé. Le bundle met chaque livraison sur un bus de Messenger,
en `DeliverActivityWebhook` : routez-le vers un transport asynchrone, et la requête qui a enregistré le geste n'attend
pas le destinataire. Son gestionnaire l'envoie par le `webhook.transport` du composant Webhook de Symfony.

```yaml
tilttek_activity:
    webhooks:
        bus: messenger.bus.default
        subscriptions:
            discord:
                url: '%env(TILTTEK_ACTIVITY_WEBHOOK_DISCORD_URL)%'
                secret: '%env(TILTTEK_ACTIVITY_WEBHOOK_DISCORD_SECRET)%'
                verbs: ['game.won', 'quest.*']
                consent: true      # the default: each member must have agreed

framework:
    messenger:
        routing:
            Tilttek\ActivityBundle\Infrastructure\Webhook\DeliverActivityWebhook: async
```

| Clé | Règle |
|---|---|
| nom | 1 à 64 lettres minuscules, chiffres, `_` ou `-`, commençant par une lettre |
| `url` | Une adresse en `https` |
| `secret` | Ce qui signe les livraisons |
| `verbs` | Au moins un motif, comme `game.*` |
| `consent` | Si chaque membre doit avoir donné son accord avant que ses gestes soient envoyés ; vrai par défaut |

Il a besoin de `symfony/webhook` et de `symfony/messenger` ; sans eux, un abonnement configuré échoue à la compilation
du conteneur.

## Des livraisons signées

Le composant Webhook signe chaque livraison avec le `secret` de l'abonnement. Avec `phil/standard-webhooks-bundle` et
son `webhook_transport: true`, les livraisons sont plutôt signées selon Standard Webhooks, avec ses propres clés de
signature : donnez à chaque abonnement le secret `phil_standard_webhooks.signing_keys`, qui nomme ces clés au lieu d'en
être une, pour qu'aucune clé ne voyage avec les messages mis en file. Ce bundle refuse aussi une adresse du réseau
interne.

## Le corps

Le corps suit Standard Webhooks et ne contient que des identifiants ; le contexte de l'activité n'est jamais envoyé :

```json
{
    "type": "activity.recorded",
    "timestamp": "2026-11-07T12:00:00+00:00",
    "data": {
        "position": 42,
        "kind": "recorded",
        "key": "game:812:player:44",
        "member": "member:44",
        "verb": "game.won",
        "object": "game:812",
        "quantity": 1,
        "occurred_at": "2026-11-07T10:00:00+00:00"
    }
}
```

`type` vaut `activity.recorded` ou `activity.cancelled` ; l'identifiant de la livraison est `activity-` suivi de la
position de l'entrée, le même à chaque essai, pour que le destinataire écarte une répétition. Seule une nouvelle entrée
est envoyée : un geste enregistré de nouveau sous sa clé ne l'est pas.

## Décidé de nouveau avant le départ

Le message en file nomme l'abonnement et la position de l'entrée, rien d'autre : ni le membre ni le secret n'attendent
dans la file. Juste avant l'envoi, le gestionnaire relit l'entrée dans le journal et redemande les accords et les
membres hors jeu : un membre qui a retiré son accord, a été mis hors jeu ou a été effacé pendant l'attente n'est pas
envoyé, et un abonnement retiré de la configuration ne reçoit rien. Une entrée que le journal ne peut pas encore lire —
sa transaction n'est pas validée — fait échouer le message, que Messenger réessaie ; c'est aussi le cas d'une entrée
effacée tout au bout du journal, qui y ressemble. Chaque reprise attend `gap_wait`, entre une seconde et 15 minutes, et
le `max_retries` du transport y met fin. Après la dernière reprise, le message va au transport d'échec, s'il y en a un.
Il ne contient qu'une position et un nom d'abonnement. Un `gap_wait` de plus de 15 minutes demande plus de reprises que
les trois par défaut.

## L'accord des membres

Un abonnement avec `consent: true` n'envoie rien sur un membre tant que l'application ne dit pas qu'il a donné son
accord. Faites de `Tilttek\ActivityBundle\Infrastructure\Webhook\WebhookConsent` un alias d'un service qui lit le
registre des accords de l'application ; d'ici là, `NoWebhookConsent` répond que personne n'a donné son accord :

```yaml
services:
    Tilttek\ActivityBundle\Infrastructure\Webhook\WebhookConsent: '@App\Activity\WebhookConsents'
```

Quand l'objet d'un geste est un autre membre — des kudos donnés à quelqu'un, de la sorte `privacy.member_kind` —,
l'accord de ce membre est demandé aussi ; sans lui, l'objet est envoyé à null. Un abonnement avec `consent: false` est
pour un destinataire que le site exploite lui-même.

Les membres hors jeu ne sont jamais envoyés : le journal n'avertit aucun observateur de leurs gestes, et un membre hors
jeu qui est l'objet du geste d'un autre est envoyé à null, quel que soit l'accord demandé par l'abonnement. Un
effacement n'atteint pas un destinataire déjà averti : dites-le dans la politique de confidentialité du site.
