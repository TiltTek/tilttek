<!-- phil-dev source-sha256=4ff118b8f0cf239fb5ee562c255b2bc185bdc0f0539b061626970e08473382ff -->
# Exceptions

Chaque exception de la bibliothèque, et de `tilttek/looking-for-group-bundle`, implémente
`Exception\LookingForGroupExceptionInterface` : attrapez-la pour les attraper toutes. Les étapes que le bundle laisse
à `phil/matchmaking-bundle` lancent les exceptions de ce bundle et celles de `phil/listings` : `ParticipationRefused`,
`UnknownListing`, `InvalidListing`, `ForbiddenTransition`, et, pour une candidature, `ResponseRefused` et
`UnknownKind`.

| Exception | Lancée quand | Exemple de message |
|---|---|---|
| `Exception\InvalidPost` | Les places sont hors de 1 à 20 ; le jour d'une plage est hors de 1 à 7, une heure n'est pas `HH:MM` ou une plage ne finit pas après son début ; une disponibilité n'a aucune plage ou plus de 28 ; une clé de système ou une langue n'en est pas une, ou il y en a plus de 8, ou aucune dans une annonce ; un chevauchement minimal est hors d'une semaine ; une limite est hors de 1 à 100 ; une clé de gabarit n'en est pas une, ou un gabarit décrit des joueurs ; un message de candidature est vide, n'est pas en UTF-8 ou dépasse 1 000 caractères ; une demande inversée ne nomme aucun système ; une étiquette Discord n'est pas un snowflake, ou un lien n'est pas en https. Étend `InvalidArgumentException`. | `A table or a group has 1 to 20 seats; 21 is out of bounds.` |
| `Exception\UnknownSystem` | Une annonce, une modification ou une recherche du bundle nomme un système que les `Systems` de l'application ne contiennent pas. Étend `DomainException`. | `The game system "pbta" is not one the application knows.` |
| `Exception\SafetyToolRequired` | La `SafetyToolPolicy` du site est `Required` et une table, annoncée ou modifiée, ne nomme aucun outil de sécurité. Étend `DomainException`. | `This site asks every table to name at least one safety tool.` |
