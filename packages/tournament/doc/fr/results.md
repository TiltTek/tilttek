<!-- phil-dev source-sha256=520e86d7b8f06d2266f4ec6f4eefba07ddbc31cbce6eb0085d161d03b6b53c06 -->
# Résultats, corrections et retraits

## Un résultat

Un `Result` contient la façon dont le match s'est terminé, du côté du participant qui a joué en premier, et, pour les
jeux qui les comptent, les points de mission de chaque côté en plus de la victoire, comme le font les jeux de
figurines — les deux côtés ou aucun, de 0 à 1 000 000 chacun.

| `Outcome` | Points, selon `Scoring` |
|---|---|
| `FirstWins`, `SecondWins` | Une victoire et une défaite. |
| `Draw` | Un nul chacun. |
| `FirstForfeits`, `SecondForfeits` | Une défaite par forfait et une victoire par forfait : une défaite et une victoire, sauf si le pointage les distingue. |
| `BothForfeit` | Une défaite par forfait chacun. |

Un forfait n'est pas une rencontre : les deux peuvent être appariés de nouveau dans une étape suisse, et une victoire par
forfait est exclue du bris d'égalité `wins`.

## Saisi une seule fois

`Tournaments::record()` prend un résultat pour une table, avec qui l'a saisi — un participant ou un organisateur, par
un identifiant opaque :

| Ce qui était gardé | Résultat saisi | `RecordingStatus` | Ce qui arrive |
|---|---|---|---|
| Rien | N'importe lequel | `Recorded` | Le résultat compte. |
| Le même résultat | Le même | `Unchanged` | Rien : un résultat saisi par les deux joueurs compte une seule fois. |
| Un autre résultat | Contraire | `Conflict` | La table n'a pas de résultat tant qu'un organisateur n'a pas tranché. |
| Un conflit | L'un de ceux saisis | `Conflict` | Rien de plus. |
| Un conflit | Un autre | `Conflict` | Il s'ajoute aux soumissions du conflit, à la place de celui que la même personne avait ajouté. |

Un conflit garde la première saisie de la table et, pour chaque personne, la dernière saisie contraire : quel que soit
le nombre de résultats qu'un participant envoie, l'état du tournoi ne grossit pas. `$by` est le compte connecté, jamais
un nom saisi.

`resolve()` tranche un conflit avec le résultat qu'un organisateur décide. Tant qu'un conflit attend, la ronde suivante
n'est pas préparée. Une exemption n'a pas de résultat à saisir.

## Corrections

`correct()` change le résultat gardé pour une table de la ronde courante ou d'une ronde passée. Le classement de son
étape est recalculé, et le `Recording` renvoyé énumère chaque `StandingChange` : le participant, le rang et les points
avant et après. Les rondes appariées depuis restent telles qu'elles ont été publiées, sauf un match de tableau pas
encore joué. Une correction qui change le podium renvoie de nouveau l'événement `TournamentFinished`, avec le nouveau
podium.

L'événement nomme alors le podium qu'il remplace, `$replaced`, et `displaced()` énumère ceux qui ne sont plus à leur
place. La bibliothèque ne donne aucun prix et n'en reprend aucun : dites à l'organisateur lesquels regarder, et
laissez-le décider.

```php
foreach ($event->displaced() as $participant) {
    $notices->toOrganiser(\sprintf('%s a peut-être un prix du podium d’avant la correction.', $names->of($participant)));
}
```

Quand la correction laisse la finale à rejouer, c'est l'événement de la nouvelle fin qui nomme le podium remplacé.

Une correction dans une étape dont la suivante a commencé garde les participants de cette suivante. Quand le classement
corrigé en aurait envoyé d'autres, `Recording::$qualifiers` les énumère, dans l'ordre : avertissez l'équipe
organisatrice.

Dans un tableau, le gagnant d'un match a peut-être déjà joué le suivant : un résultat qui change qui l'a joué est refusé
par `RoundRefused`, qu'il soit saisi, tranché ou corrigé, pour que le tableau ne contienne jamais un participant qui ne
devrait pas s'y trouver. Quand le match suivant est publié mais pas joué, il reçoit son nouveau participant et garde sa
date ; le tournoi est rouvert si sa finale est alors à jouer.

## Retraits

`withdraw()` retire un participant du tournoi. Il n'est plus apparié dans une étape suisse. Dans une poule, la table de
Berger reste : chacune de ses tables à venir est publiée, et c'est un forfait. Chacune de ses tables publiées sans
résultat devient aussi un forfait : le sien, ou celui des deux quand l'adversaire s'est retiré aussi. Il reste au
classement, à sa place, marqué `withdrawn`, et ne se qualifie pour une étape suivante que s'il ne reste personne d'autre
pour la place : il y perd par forfait, et son adversaire continue. Dans un tableau, un participant qui se retire avant
de jouer perd son match par forfait, ce qui peut décider du tournoi.

## La fin du tournoi

Le tournoi est terminé quand sa dernière étape l'est : chaque ronde d'une étape suisse ou des poules jouée, ou la finale
du tableau décidée. Son podium est alors gardé — les trois premiers du classement, ceux qui se sont retirés étant
exclus, ou, après un tableau, le champion, le finaliste et les deux perdants des demi-finales, qui partagent la troisième
place —, et le `Recording` du résultat, de la décision, de la correction ou du retrait qui l'a terminé porte un
`Event\TournamentFinished` : le tournoi, le gagnant et le podium, des identifiants seulement.

Une finale perdue par forfait des deux côtés, ou une étape que tout le monde a quittée, termine le tournoi sans
champion : le podium peut être vide, et `winner` est nul. Tant qu'un conflit attend, dans n'importe quelle étape, le
tournoi ne se termine pas.

La bibliothèque renvoie l'événement, et l'application le répartit, pour montrer une célébration sur la page du tournoi
ou pour envoyer ses avis. `key()` est la même chaque fois que le même podium est annoncé, pour qu'un écouteur fasse
chaque chose une seule fois.
