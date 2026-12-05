<!-- phil-dev source-sha256=b34737d455ac29969ad892f8f494105516d3e8552d0110f221e25a9840efa0c8 -->
# Exceptions

Chaque exception de la bibliothèque implémente `Exception\GmScreenException` : attrapez-la pour les attraper toutes.

| Exception | Levée quand |
|---|---|
| `Exception\InvalidScreen` | Une valeur sort de sa forme ou de ses bornes — un identifiant, une clé, une référence, un texte, une liste trop longue, une clé ou une entrée en double, une version sous 0, une limite —, un panneau de tables ou d'états contient un texte ou un panneau de texte nomme une entrée, un placement nomme le panneau lui-même ou un panneau que l'écran n'a pas, des placements bouclent, un panneau ajouté a la clé d'un autre, ou un appel nomme un panneau que l'écran ne contient pas. |
| `Exception\UnknownReference` | Un panneau nomme une table ou un état que son index n'a pas. Elle porte `panel`, `kind` et `reference`. |
| `Exception\ScreenRefused` | Le service n'autorise pas le changement : un nouvel écran n'est pas à la version 0 ou a l'identifiant d'un écran conservé, le membre n'est pas le maître de jeu, ou un changement déplace un écran vers une autre campagne ou vers un autre maître de jeu. |
| `Exception\ScreenNotFound` | Aucun écran n'a cet identifiant. |
| `Exception\ScreenConflict` | L'écran a changé depuis qu'il a été lu, ou un nouvel écran a l'identifiant d'un écran conservé : relisez-le et refaites le changement. |

Rien n'est conservé et rien n'est annoncé quand une exception est levée.
