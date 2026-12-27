<!-- phil-dev source-sha256=8882732841ff842c88dc060ae3e778108ea70b8263b1ef160bfeede28b76549a -->
# Les entrées en base de données

`DbalJournalStore` implémente `Tilttek\Journal\Contract\JournalStoreInterface` sur une connexion Doctrine DBAL, dans
deux tables que `JournalTables` décrit pour chaque plateforme et que l'écouteur de schéma ajoute au schéma que l'ORM
génère.

## Les tables

`tilttek_journal_entry` contient une ligne par entrée :

| Colonne | Contient |
|---|---|
| `seq` | Un entier croissant, la clé primaire : l'ordre dans lequel les entrées ont été gardées la première fois. |
| `id` | L'identifiant de l'entrée, unique. |
| `journal`, `genre`, `author` | Ce avec quoi l'entrée a été rédigée en brouillon ; un changement ne les réécrit jamais. |
| `title`, `audience`, `subject`, `state` | Ce qu'un changement écrit. |
| `published_at` | L'heure de publication, en UTC à la microseconde, comme `2026-12-01T20:15:03.250000Z` ; null pour un brouillon. |
| `version` | La version à laquelle l'entrée est gardée, 1 une fois gardée la première fois. |

Elle est indexée par journal et séquence, pour que les entrées d'un journal se lisent dans l'ordre sans tri, et par
auteur et séquence, pour un export ou un effacement.

`tilttek_journal_block` contient les blocs de chaque entrée, l'entrée et la position formant leur clé primaire : son
identifiant, son texte dans `body`, son genre, son public, son secret, son origine et sa source. Un texte contient
jusqu'à 20 000 caractères UTF-8 : MySQL et MariaDB le gardent dans un `MEDIUMTEXT`, PostgreSQL et SQLite dans un
`TEXT`. Sur MySQL et MariaDB, les identifiants et les valeurs des énumérations se comparent octet par octet, comme en
PHP.

`utf8mb4_bin` ignore les espaces à la fin d'un texte : les longueurs des auteurs sont comparées aussi, de sorte que de
deux auteurs qui ne diffèrent que par ces espaces, aucun ne lit, ne remplace ni n'efface ce qui est à l'autre.

Une heure de publication se relit en UTC : le même instant, dans un autre fuseau horaire que celui où elle a été donnée.

## Les rédacteurs simultanés

Chaque changement nomme la version sur laquelle il a été fait. Une entrée neuve, à la version 0, est insérée ; une
seconde du même identifiant se heurte à l'index unique. Une entrée connue est mise à jour là où elle est encore à cette
version et dans le même journal, la version étant comparée dans l'`UPDATE` même, et ses blocs sont supprimés puis
réécrits dans la même transaction. Un rédacteur qui trouve une autre version, un identifiant pris, un interblocage ou un
verrou gardé trop longtemps par un autre rédacteur n'écrit rien et lance `JournalConflict` ; `Journal` le laisse passer,
et l'application relit l'entrée et montre au rédacteur ce qui a changé. Une suppression se fait aussi à la version.

## La lecture

Une entrée se lit en deux requêtes, sa ligne puis ses blocs ; un journal en deux, ses entrées puis tous leurs blocs
dans une seule jointure, quel que soit leur nombre. Sur SQLite en mémoire, une entrée de 20 blocs se lit en environ
0,14 ms, un journal de 1 000 telles entrées en 160 à 220 ms — la plus grande part passée par `Block` à relire les
mentions de chaque texte — et un changement d'une entrée de 20 blocs se garde en environ 0,3 ms.

Chaque bloc se lit avec la séquence et la version de son entrée, dans la même requête : sans instantané fourni par la
connexion, un changement gardé entre les deux requêtes joindrait le public d'une version aux blocs de la suivante, et
laisserait un lecteur que le nouveau public exclut lire les nouveaux blocs. Une lecture dont les blocs appartiennent à
une autre version que la ligne de leur entrée est refaite, `DbalJournalStore::READS` fois — trois — au plus, puis
refusée par `JournalConflict`, à quoi l'application répond en relisant.

Le magasin ne garde rien entre deux appels : une seule instance sert toutes les requêtes d'un *worker*.

## Au-delà du contrat

Deux méthodes servent le module de vie privée, et une application peut aussi les appeler :

- `authoredBy($author, $after, $limit)` donne une page des entrées que l'auteur a écrites, dans tous les journaux, par
  séquence ;
- `eraseAuthor($author, $pseudonym)` efface ce que l'auteur a écrit, comme le décrit [Vie privée](privacy.md), et
  retourne les entrées effacées.
