<!-- phil-dev source-sha256=64313bdd1f04d87e22a4a140b3495dc5e75ae98b33ac3f1beea2c692f850dd8c -->
# Le lecteur et la télécommande

## Les pages

| Route | Chemin | Ce qu'elle dessine ou fait |
|---|---|---|
| `tilttek_soundboard_player` | `GET /soundboard/{table}` | Le lecteur de la table, pour un auditeur que le `TableAccess` y assoit. |
| `tilttek_soundboard_subscription` | `GET /soundboard/{table}/subscription` | Une nouvelle autorisation pour le lecteur, sous la forme `{"hub": …}`, pour un auditeur toujours assis à la table. |
| `tilttek_soundboard_remote` | `GET /soundboard/{table}/remote` | La télécommande, pour le meneur et les joueurs que la planche admet. |
| `tilttek_soundboard_press` | `POST /soundboard/{table}/remote` | Une pression sur un bouton de la télécommande. |

`{table}` est la référence de la table, `table:7`. Un chemin sans référence répond 404, un spectateur que le
`TableAccess` n'assoit pas 403, une table sans planche 404, et un auditeur que la planche n'admet pas n'ouvre aucune
télécommande (403). Aucune réponse n'est mise en cache : chacune porte l'abonnement ou le jeton de l'auditeur.

Les deux pages étendent le gabarit de `layout`, qui a un bloc `title` et un bloc `body` ; celui du bundle est un
document HTML nu qui ne charge aucun script, avec lequel le lecteur ne joue rien : nommez un gabarit de l'application.
Pour les dessiner plutôt dans une page de l'application, appelez les fonctions Twig :

```twig
{{ soundboard_player('table:7') }}
{{ soundboard_remote('table:7') }}
```

Chacune ne dessine rien pour un spectateur qui ne peut pas la voir. `soundboard_kit('Card')` nomme un composant du kit
UX tel que l'application l'a installé.

## Le lecteur

Le lecteur est une carte avec un bouton pour rejoindre le son de la table, les volumes de l'auditeur et une région
d'état. Les navigateurs ne jouent aucun son avant un geste de l'auditeur : tant que le bouton n'est pas pressé, le
lecteur ne s'abonne à rien. Sans JavaScript, il dit qu'il en a besoin ; sans hub, il dit que rien ne jouera.

Les volumes sont un général et un par canal — musique, ambiance, effets sonores —, des curseurs de 0 à 100 avec leurs
étiquettes. Ils sont ceux de l'auditeur : son navigateur les garde, par table, dans son stockage local, et ils
s'appliquent aussitôt à ce qui joue. Un son est entendu à travers son canal, puis à travers le général, comme le dit le
`Mixer` de la bibliothèque.

Chaque signal est annoncé dans la région d'état, de rôle `status` : son nom, le nom de sa première piste, ou « Un son
caché ». Un arrêt dit « Silence. »

Un son que le navigateur ne peut pas lire est annoncé comme non joué, et une liste de lecture passe à sa piste suivante.
Un son que le navigateur bloque est annoncé comme bloqué. Quand la connexion est perdue, le lecteur en ouvre une nouvelle
après une seconde, puis de plus en plus tard, jusqu'à 30 secondes : les sons joués entre-temps sont manqués, pas joués
tous ensemble. Avant chaque connexion, le lecteur demande à `tilttek_soundboard_subscription` un nouveau témoin
d'autorisation, pour qu'une partie puisse durer plus longtemps que le témoin. Le `TableAccess` est consulté de nouveau
chaque fois : un auditeur retiré de la table n'en reçoit pas. Quand l'application ou le hub refuse, le lecteur remontre
son bouton et demande de recharger la page.

Un gabarit de l'application qui remplace `_player.html.twig` passe `player.subscription_url` à la valeur `renew-url` du
contrôleur ; sans elle, le lecteur garde l'autorisation de la page, jusqu'à ce qu'elle expire.

Sur iPhone et iPad, Safari ne laisse une page changer aucun volume : les volumes et les fondus y sont sans effet, et il
peut bloquer un son que l'auditeur n'a pas lancé d'un geste. Le volume de l'appareil s'applique quand même.

## La télécommande

La télécommande est une carte avec un formulaire par bouton, pour qu'elle fonctionne sans JavaScript : le formulaire
est envoyé, et la page revient en disant ce qui a été envoyé. Avec le contrôleur Stimulus, le formulaire est envoyé
sans quitter la page, et la région d'état le dit.

| Qui | Voit et presse |
|---|---|
| Le meneur | Chaque son court, avec son vrai nom ; chaque ambiance et son arrêt ; chaque liste de lecture, sauf celle jouée à la demande, et chacune de ses pistes ; les arrêts de la musique, des effets sonores et de tout. |
| Un joueur que la planche admet | Les sons courts seulement, un son caché comme « Son caché N », sans son émoji. |
| Un autre auditeur | Aucune télécommande. |

Une pression est vérifiée contre le jeton CSRF sans état du formulaire, puis contre la planche, pour l'auditeur que
nomme le `TableAccess` — jamais celui que nommerait le formulaire. Un formulaire hors de sa forme répond 400, une
pression refusée 403, une clé que la planche ne contient pas 404. Une requête qui accepte `application/json` reçoit
`{"cue": …}` ; une autre est renvoyée à la télécommande avec `?sent=` et l'action.

## Les signaux

Chaque auditeur de la table reçoit le même signal, en JSON, sur le sujet privé de la table :

```json
{"action": "effect", "channel": "effects", "key": "roar", "name": "Dragon roars", "emoji": "🐉",
 "sound": {"url": "/sounds/effects/roar.ogg", "volume": 80}}
```

| Action | Canal | Porte aussi |
|---|---|---|
| `effect` | `effects` | `name` et `emoji` (tous deux null pour un son caché), `sound` avec son `url` et son `volume`. |
| `ambience` | `ambience` | `name`, `loop` avec son `url` et son `volume`, `layers` avec leur `url`, `volume`, `min_gap` et `max_gap` en secondes. |
| `playlist` | `music` | `name`, `mode`, et `steps` : les pistes qui commencent ensemble, chacune avec `name` (null si cachée), `url`, `volume`, `fade_in` et `fade_out` en millisecondes. Une liste mélangée est tirée une fois, pour que tous entendent le même ordre ; une liste jouée à la demande n'a aucune étape. |
| `track` | `music` | `index` et une étape d'une seule piste. |
| `stop` | le canal, ou `null` pour tous | Rien d'autre. |

Le lecteur joue un son court une fois, la boucle d'une ambiance sans fin et chacune de ses couches de nouveau après un
intervalle tiré entre ses bornes, et les étapes d'une liste l'une après l'autre, chacune quand toutes ses pistes sont
finies. Une nouvelle ambiance remplace la précédente, une nouvelle liste aussi ; un arrêt éteint ce qui joue avec le
fondu de chaque piste.

## Accessibilité

Les pages sont dessinées avec les recettes Card et Button du kit : boutons et formulaires natifs, sections titrées,
curseurs étiquetés, et une région d'état qui dit chaque signal en mots, un son caché par un substitut. Un émoji fait
partie de l'étiquette d'un bouton, jamais l'étiquette à lui seul. Le bouton qui arrête tout prend la couleur `danger`
du kit et le dit en mots. Un auditeur qui ne veut pas de son met le général à 0 ; rien ne joue avant qu'il rejoigne.
