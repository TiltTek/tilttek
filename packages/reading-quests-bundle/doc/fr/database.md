<!-- phil-dev source-sha256=824dc68d94bdda74614fd37ca562582f804393da576815ca64ac56107f955bc2 -->
# Les lectures en base de données

Les dépôts travaillent sur une connexion Doctrine DBAL, dans des tables que `ReadingTables` décrit pour chaque
plateforme et que l'écouteur de schéma ajoute au schéma que l'ORM génère.

## Les tables

`tilttek_reading_progress` contient une ligne par lecture :

| Colonne | Contenu |
|---|---|
| `reader`, `book`, `reading` | La référence de ressource du lecteur, l'identifiant du livre, le numéro de lecture à partir de 1 : la clé primaire. |
| `progress` | La progression sous la forme qu'écrit `Progress::toString()`, d'au plus 1 024 octets. |
| `version` | La version à laquelle la lecture est gardée, 1 dès qu'elle est gardée une première fois. |
| `unit`, `total` | Ce que comptait le livre entier au début de la lecture ; null pour une lecture non commencée. |

Les deux sont arrivées avec la 0.3.0-alpha. Générez la migration avec `doctrine:migrations:diff` et lancez-la avant le
nouveau code : les colonnes acceptent null, et une lecture déjà en cours prend la mesure du jour à sa prochaine
position, puis la garde.

Faites la mise à niveau avant de corriger des nombres de pages ou de changer la mesure : une lecture commencée avant la
0.3.0-alpha n'a pas de total, et prend celui de sa prochaine position. S'il est corrigé entre-temps, ses quantités ne
donnent ni l'ancien total ni le nouveau.

La dernière lecture d'un livre est lue sur la clé primaire, le numéro le plus élevé d'abord ; toutes les lectures d'un
lecteur aussi.

`tilttek_reading_goal` contient une ligne par lecteur et par année, `member` et `year` formant sa clé primaire, avec la
`target` et l'`unit`, null pour un objectif de livres.

`tilttek_reading_book`, avec l'étagère en base de données seulement, contient une ligne par livre : son `id`, ses
`pages`, null quand il n'en a pas, et ses `facts` sous forme d'objet JSON.

Sur MySQL et MariaDB, les identifiants se comparent octet par octet, comme en PHP.

`utf8mb4_bin` ignore les espaces à la fin d'un texte : les longueurs sont comparées aussi, de sorte que de deux
identifiants qui ne diffèrent que par ces espaces, aucun ne lit, ne remplace ni n'efface ce qui est à l'autre. Une
lecture ou un objectif dont un autre lecteur a ainsi pris la clé est refusé par `InvalidReadingQuest`.

## Rédacteurs simultanés

Une nouvelle lecture, à la version 0, est insérée ; une seconde du même numéro rencontre la clé primaire. Une lecture
connue est mise à jour là où elle est encore à sa version, comparée dans l'`UPDATE` même. Un rédacteur qui trouve une
autre version, une lecture prise, un interblocage ou un verrou tenu trop longtemps n'écrit rien et lève
`ReadingConflict`.

Un objectif ou un livre est remplacé sur place : un `UPDATE`, puis un `INSERT` quand aucune ligne ne correspondait. Un
pilote qui compte les lignes qu'il a changées plutôt que celles qui correspondaient, ou une ligne insérée entre-temps
par une autre requête, fait rencontrer la clé primaire à l'`INSERT` ; la ligne est alors mise à jour.

## L'étagère en base de données

`DbalBookShelf` est public avec `shelf.source: doctrine`, pour les pages qui éditent le catalogue :

```php
$shelf->save(new Book('core-rules', 320, ['system' => 'dnd5e']));
$shelf->remove('core-rules');
```

Chaque livre lu est revérifié comme `Book` le vérifie : une ligne dont les faits ne sont pas un objet JSON d'un seul
niveau, ou enfreignent les règles des faits, lève `InvalidReadingQuest` plutôt que de compter un livre mal formé.

## Ce que coûte une position

Sur SQLite en mémoire, avec 10 000 lectures d'autres lecteurs et un livre de 2 000 blocs, une position enregistrée — la
lecture lue, ses activités consignées dans un journal en mémoire, la lecture écrite — prend environ 35 µs. Le banc
d'essai de la bibliothèque donne l'étape seule à environ 9 µs.

Les dépôts ne gardent rien d'un appel à l'autre : une seule instance sert toutes les requêtes d'un *worker*.

## Au-delà des contrats

Quatre méthodes servent le module de vie privée, et une application peut les appeler aussi :
`DbalReadingRepository::readingsOf()` et `eraseReader()`, `DbalGoalRepository::goalsOf()` et `eraseMember()`.
