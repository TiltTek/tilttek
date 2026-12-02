<!-- phil-dev source-sha256=0c8358fd2c8bfaa1e18ab153e9029d2b813508f2055cc49c25a729d7531df59a -->
# Vie privée

Avec `phil/privacy-bundle` installé et les entrées en base de données, le bundle enregistre `JournalPrivacy` comme
exportateur et comme effaceur. Le sujet des données est un membre, l'auteur `<member_kind>:<subject>` — `member:44`
par défaut.

## L'export

L'export liste toutes les entrées que le membre a écrites, dans tous les journaux, dans l'ordre où elles ont été gardées
la première fois, brouillons et blocs compris : son identifiant, son journal, son genre, son titre, son sujet, son
public, son état, son heure de publication et ses blocs. Il se lit par pages de 500 entrées. Un membre qui n'a rien
écrit donne un export vide.

## L'effacement

L'effacement se fait en une seule transaction :

- avec `session_summaries: delete`, la valeur par défaut, chaque entrée que le membre a écrite est supprimée avec ses
  blocs ;
- avec `session_summaries: keep`, les résumés de séance publiés que tout lecteur voit restent, puisqu'ils sont l'histoire
  de la table telle que les autres joueurs la lisent : leur auteur devient un pseudonyme, `erased:` suivi de 16 chiffres
  hexadécimaux aléatoires tirés une fois pour l'effacement, leur version augmente de un, et les blocs que seul leur
  auteur lisait sont supprimés. Toute autre entrée que le membre a écrite — brouillons, journaux de personnages et de
  jeu en solo, résumés pour le maître de jeu — est supprimée.

Chaque entrée supprimée est annoncée à l'observateur par `EntryRemoved`. Le rapport nomme `tilttek_journal_entry` et
`tilttek_journal_block` comme supprimées et, avec `keep`, `tilttek_journal_entry.author` comme pseudonymisée ; il est le
même pour un effacement renvoyé, qui ne trouve plus rien à effacer.

Ce que l'effacement laisse à l'application :

- le texte des résumés gardés, qui peut nommer le membre par son personnage ou par son nom : les résumés sont gardés tels
  que la table les a écrits ;
- les blocs que le membre a proposés dans les entrées d'autres personnes : un bloc ne consigne pas qui l'a proposé, et
  son rédacteur l'a accepté ou réécrit ;
- les secrets de `tilttek/player-knowledge`, que leur propre magasin efface.

## Sans le bundle de vie privée

Appelez `DbalJournalStore::eraseAuthor($author, $pseudonym)` depuis l'effacement propre à l'application : elle retourne
les entrées qu'elle a effacées, pour en informer les écouteurs.
