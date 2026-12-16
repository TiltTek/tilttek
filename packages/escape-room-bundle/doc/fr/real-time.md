<!-- phil-dev source-sha256=dfed843db1b3d961ca800fd32ac5e14dd3c4b9909775c6a5e90ae3cd60a9e1f7 -->
# Temps réel

## Le hub

Avec Symfony Mercure installé, les écrans apprennent chaque coup par le hub par défaut de l'application, le service
`Symfony\Component\Mercure\HubInterface` qu'enregistre MercureBundle. Un autre hub se nomme par son service :

```yaml
tilttek_escape_room:
    mercure:
        hub: mercure.hub.rooms
        hub_name: rooms
```

`mercure: false` n'informe personne, et les écrans relisent la partie à intervalles.

## Les mises à jour

Chaque coup publie une mise à jour privée sur le sujet de sa partie dans la période en cours —
`tilttek-escape-room/games/{game}/{period}`, le préfixe étant fixé par `mercure.topic_prefix`, la période étant le
nombre de tranches de `mercure.subscription_lifetime` secondes depuis 1970, 300 par défaut — dont les données ne nomment
que le coup :

```json
{"move": "hint"}
```

Les coups sont ceux de `GameDesk::MOVES` : `start`, `hint`, `skip`, `pause`, `resume`, `message`, `clear`, `consent` et
`finish`. Aucun indice, message, équipe ni animateur n'est jamais envoyé : les écrans les lisent depuis le serveur, sous
l'accès de l'application. Un hub injoignable est journalisé et ne fait rien échouer.

## L'abonnement

Quand il produit le rendu de la console ou de l'écran d'indices, le bundle donne au spectateur le témoin d'autorisation
du sujet de la partie pour la période en cours — par `Symfony\Component\Mercure\Authorization`, son jeton expirant avec
la période — et l'URL à laquelle s'abonner, que les contrôleurs Stimulus ouvrent avec `EventSource`. Le hub et
l'application partagent le même domaine de deuxième niveau, comme l'exigent les témoins de Mercure.

Une seconde après la fin de la période, les contrôleurs renouvellent l'abonnement par
`GET /escape-room/screen/{game}/subscription`, qui demande de nouveau à `EscapeRoomAccess` si le spectateur regarde ou
anime la partie, et répond `{"hub": "…", "renew_in": 300}`, ou 403. Un spectateur qui a perdu le droit de regarder cesse
d'apprendre les coups en une durée au plus, quoi que fasse le hub d'une connexion déjà ouverte : les coups vont au sujet
de la nouvelle période, que seul un renouvellement nomme. Les écrans relisent la partie quand le nouvel abonnement
s'ouvre.

## Sans hub

Sans hub, les contrôleurs relisent l'écran toutes les `mercure.poll` secondes — 5 par défaut —, et l'écran d'indices
s'arrête une fois la partie terminée.
