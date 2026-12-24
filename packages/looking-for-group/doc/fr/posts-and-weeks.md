<!-- phil-dev source-sha256=d6a0bc35ecdb92adfaecb4d2b236d00bf8ab9bc07a4c025f840d963fcb6227c3 -->
# Annonces et semaines

Les valeurs d'une annonce, de ses places et de sa semaine, que `tilttek/looking-for-group-bundle` annonce et cherche
par `phil/matchmaking-bundle` ; sans Symfony, une application les construit de la même façon et donne leurs critères à
ses propres annonces.

## Les détails d'une annonce

Des `TableDetails` disent le jeu dont parle une annonce :

| Détail | Bornes |
|---|---|
| `kind` | `PostKind::Table`, une table avec des places libres qui cherche des joueurs, ou `PostKind::Players`, des joueurs qui cherchent une table. |
| `systems` | 1 à 8 clés des `Systems` de l'application, chacune de 1 à 64 lettres minuscules, chiffres, `.`, `_` ou `-`, commençant par une lettre ou un chiffre. |
| `languages` | 1 à 8 étiquettes BCP 47, casse repliée, `_` lu comme `-` : `fr_CA` est gardée comme `fr-ca`. |
| `seats` | 1 à 20 : les places libres d'une table, les joueurs d'un groupe. |
| `forBeginners` | Une table qui accueille les débutants, ou des joueurs qui le sont. |
| `safetyTools` | Les outils de `tilttek/table-safety` qu'utilise la table, aucun par défaut. |
| `availability` | Les plages de la semaine, ou aucune. |
| `format` | `GameFormat::OneShot` ou `GameFormat::Campaign`, ou aucun quand c'est l'un ou l'autre. |
| `template` | La clé du `TableTemplate` dont vient l'annonce, ou aucune. |

Chaque valeur est gardée une fois, dans l'ordre donné. `criteria()` fait des valeurs sur lesquelles une recherche
filtre des critères de `phil/listings`, nommés `lfg.kind`, `lfg.system`, `lfg.language`, `lfg.seats`, `lfg.beginners`,
`lfg.safety`, `lfg.format` et `lfg.template` ; la disponibilité reste avec les détails, puisque comparer deux semaines
d'un fuseau à l'autre n'est pas un critère de `phil/listings`.

Une langue régionale est aussi annoncée sous sa langue de base, et cherchée de même : `fr-ca` donne les choix `fr-ca` et
`fr`. Une annonce en `fr-ca` et une recherche en `fr` se rencontrent, dans les deux sens, tout comme `fr-ca` et `fr-fr`.

## Places

Un groupe tient à une table quand il n'a pas plus de joueurs que la table n'a de places libres. En critères, une table
annonce l'intervalle d'une place à ses places libres et un groupe l'intervalle de sa propre taille, pour que les deux se
rencontrent exactement quand le groupe tient : un groupe de deux qui cherche une table veut `Seats::of(2)` et trouve les
tables de deux places libres ou plus ; une table de quatre places libres qui cherche des joueurs veut `Seats::of(4)` et
trouve les groupes de quatre joueurs ou moins.

## Semaines et fuseaux horaires

Une `Availability` est un fuseau et de 1 à 28 `WeeklySlot` : un jour ISO, 1 pour lundi à 7 pour dimanche, et deux
heures écrites `HH:MM`, la fin après le début, `24:00` pour minuit. Une plage finit le jour où elle commence :
vendredi de 22 h à 2 h fait deux plages, vendredi de 22:00 à 24:00 et samedi de 00:00 à 02:00.

Deux disponibilités sont comparées sur la même semaine en UTC, chaque plage décalée du décalage qu'a son fuseau au
moment de la recherche, puis repliée sur la semaine : lundi 05:00 à Tokyo est dimanche 20:00 en UTC. Une minute
couverte par deux plages de la même disponibilité compte une fois.
`Availability::overlapWith()` donne les minutes que partagent deux disponibilités sur la semaine du moment donné.
