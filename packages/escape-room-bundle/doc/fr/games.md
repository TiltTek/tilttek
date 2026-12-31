<!-- phil-dev source-sha256=11a9f34318d5335d44607ce0d15c47955b2f82be9363692477a14b99b402b93d -->
# Parties

`Tilttek\EscapeRoomBundle\Application\GameDesk` joue les parties par leur identifiant. Chaque coup lit la partie dans le
magasin, la joue par `EscapeRooms`, la réécrit avec le moment où sa minuterie atteint zéro — aucun tant qu'elle est en
pause ou terminée —, enregistre le résultat d'une équipe qui s'est échappée, garde ce que montre l'écran d'indices, et
informe les écrans que la partie a avancé. Il ne garde rien entre deux appels.

Un coup ne réécrit la partie qu'à la révision où il l'a lue. Quand un autre coup, un consentement ou un effacement a
écrit la partie entre-temps, le coup est refusé par `DeskRefused::moved()` et n'écrit rien : il ne ramène jamais un état
lu avant — un consentement retiré, une équipe pseudonymisée, une partie effacée. L'appelant relit la partie et rejoue.

## Lancer une partie

```php
$game = $desk->start('g-01J8', 'crypt', ResourceReference::of('team', 'owls'), session: 's-2026-11-14-19h');
```

L'identifiant est celui de l'application : de 1 à 64 caractères parmi `A-Z`, `a-z`, `0-9`, `-` et `_`, commençant par
une lettre ou un chiffre. Une partie déjà là, une salle que le catalogue ne détient pas et un identifiant mal formé
lancent `Application\Exception\DeskRefused` ; une équipe nommée par une adresse courriel ou du genre `erased` lance
`InvalidRoom`.

## Les coups

| Méthode | Ce qu'elle fait | Les écrans sont informés |
|---|---|---|
| `game($id)` | Lit la partie, comme un `StoredGame` : son identifiant, sa salle, sa `Game` et sa révision | — |
| `timer($game)` | La minuterie, le temps joué et les pénalités | — |
| `puzzles($game)` | Les énigmes telles que les voit l'animateur : statut, indices révélés et restants | — |
| `screen($id)` | Ce que montre l'écran d'indices, ou null | — |
| `guess($id, $puzzle, $answer)` | Vérifie une proposition | `finish`, à l'évasion |
| `choose($id, $puzzle, $offered, $chosen)` | Vérifie le choix retenu pour une énigme à choix multiple, et garde au journal de la partie les choix montrés et celui retenu | `finish`, à l'évasion |
| `readyAt($game)` | Quand la salle est prête pour l'équipe suivante : la fin de la partie, ou sa fin la plus tardive, et le temps de la remise en place | — |
| `requestHint($id, $puzzle)` | Un indice demandé par les joueurs | — |
| `pushHint($id, $puzzle, $host)` | Un indice envoyé par l'animateur, montré sur l'écran d'indices | `hint` |
| `skip($id, $puzzle, $host)` | Une énigme sautée par l'animateur | `skip`, ou `finish` |
| `pause($id, $host)`, `resume($id, $host)` | Arrête et fait courir la minuterie | `pause`, `resume` |
| `message($id, $host, $text)` | Un message de l'animateur, montré sur l'écran d'indices | `message` |
| `clearScreen($id, $host)` | Efface l'écran d'indices | `clear` |
| `abandon($id)` | Met fin à la partie | `finish` |
| `expire($id)` | Met fin à la partie quand son temps est écoulé ; vrai quand elle a pris fin maintenant | `finish` |
| `expireDue($limit)` | Met fin aux parties dont la minuterie a atteint zéro, les plus anciennes d'abord | `finish`, pour chacune |
| `consent($id, $public)` | L'équipe accepte, ou n'accepte plus, de montrer son résultat | `consent` |
| `leaderboard($room, $limit)` | Le classement public d'une salle | — |

Les refus de la bibliothèque — une partie terminée, en pause ou hors temps, une énigme verrouillée, un message trop
long — passent tels quels, et rien n'est écrit quand un coup est refusé. Une partie qui a avancé entre-temps est refusée
par `DeskRefused`. Un choix venu d'une page qui montrait d'autres choix que ceux qu'offre la salle maintenant est refusé
par `GameRefused` : montrez à l'équipe les choix actuels, tirés de la salle du `StoredGame`.

## Les résultats et le classement

Quand un coup met fin à la partie par une évasion, son `RoomResult` est enregistré sous l'identifiant de la partie, et
chaque coup suivant de la partie — un consentement parmi eux — le réécrit avec la partie. Un résultat est une copie de
sa partie à une révision : le magasin ne l'écrit que tant que la partie est encore à cette révision, pour qu'un coup qui
a perdu la course, ou une partie effacée entre-temps, n'écrase jamais le consentement du dernier coup ni ne ramène un
résultat. Le classement lit les résultats que les équipes ont accepté de montrer, par temps final, puis par moins
d'indices, puis par première évasion, et les classe avec `Leaderboard::rank()` : les équipes au même temps final et au
même nombre d'indices partagent une place. Une équipe qui retire son consentement quitte le classement aussitôt, et sa
page n'est jamais mise en cache.

Elle le peut même si le catalogue a changé depuis sa partie — la salle enlevée, une énigme renommée, un indice retiré —,
alors qu'une telle partie ne se relit plus par `game()` : `consent($id, false)` écrit le retrait dans la partie et le
résultat tels qu'ils sont gardés, et rend la partie que donne `withoutPuzzles($id)`, avec son équipe, sa séance, ses temps
et son consentement, mais une progression vide. Ne jouez jamais cette partie. `consent($id, true)` a toujours besoin de la
salle.

## L'expiration

La minuterie ne reste jamais en marche : `expire()` met fin à une partie au moment où sa minuterie a atteint zéro, ses
pauses comptées, et `expireDue()` trouve les parties échues d'après le moment écrit avec chacune. Une partie déjà
terminée, ou dont le temps n'est plus écoulé, est laissée telle quelle ; appeler l'une ou l'autre deux fois met donc
fin à chaque partie une seule fois. Quand un autre coup a écrit la partie après que `expire()` l'a réclamée, la fin est
rejouée sur la partie telle qu'elle est écrite, trois fois au plus. La [planification](scheduling.md) l'exécute.
