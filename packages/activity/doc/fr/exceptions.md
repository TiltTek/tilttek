<!-- phil-dev source-sha256=301768573fda0544298e61c2c35442e734732b4eab9a401305eb819fd00e9719 -->
# Exceptions

Chaque exception de la bibliothèque implémente `Tilttek\Activity\Exception\ActivityException`.

| Exception | Levée quand | Message, par exemple |
|---|---|---|
| `InvalidActivity` | Un verbe, un motif, une règle, une clé, un contexte, une quantité, un moment hors des années 1970 à 9999 ou de la fenêtre du journal, une position, une lecture ou une taille de lot est refusé | `"Game.played" is not a verb: lower-case segments of letters, digits and "_", each starting with a letter, joined by dots, such as "game.played".` |
| `IdempotencyConflict` | Une clé déjà enregistrée l'est de nouveau pour un autre geste | `The idempotency key "k" is already recorded for another gesture.` |
| `UnknownVerb` | Les verbes sont déclarés et le verbe de l'activité n'en fait pas partie | `The verb "news.read" is not declared.` |
| `RefusedActivity` | La règle du verbe ne croit pas la source, ou la quantité est hors de ses bornes | `The verb "game.played" is not recorded from a client; "game:9" is refused.` |
| `UnknownProjection` | Une projection est demandée par un nom qu'aucune ne porte | `No projection is named "quests".` |
| `InvalidProjection` | Un nom de projection n'en est pas un, ou deux projections le partagent | `Two projections are named "points".` |
