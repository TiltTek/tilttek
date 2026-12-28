<!-- phil-dev source-sha256=27efc9ea781b43a0b07584ea5425471493fbffc9e9a6a7c87460a694c5656c68 -->
# Exceptions

Chaque exception de la bibliothèque implémente `Tilttek\Tournament\Exception\TournamentException`.

| Exception | Levée quand | Message, par exemple |
|---|---|---|
| `InvalidTournament` | Une valeur sort de son intervalle ou de sa forme : un identifiant, une graine, les participants, une étape, le pointage, les bris d'égalité, une ronde ou une table ; ou une étape, une poule, une ronde ou un participant est inconnu ; ou le dépôt a perdu les participants d'une étape commencée | `A Swiss stage has 1 to 64 rounds.` |
| `InvalidResult` | Un résultat ne convient pas à sa table : une table inconnue, une exemption, un nul dans une élimination, des points de mission hors intervalle, aucun conflit à trancher, aucun résultat à corriger | `A bye has no result to enter.` |
| `RoundRefused` | Une ronde est demandée trop tôt ou trop tard, une ronde d'élimination a d'autres paires que son tableau, ou un résultat changerait qui a joué un match du tableau | `The round 2 of the stage swiss has results missing or conflicts to settle.` |
| `TournamentConflict` | Le tournoi a changé, ou a été ajouté, depuis sa lecture : rien n'est gardé | `The tournament cup changed since it was read.` |
| `TournamentNotFound` | Aucun tournoi n'a l'identifiant dans le dépôt | `No tournament has the identifier cup.` |
