<!-- phil-dev source-sha256=142a4ae4923795ff0d8480446b47316d3aa08df9318afeae1bd13b529dbdf1de -->
# Vie privée

## Ce qui est gardé d'un membre, et qui le lit

| Quoi | Qui le lit |
|---|---|
| Ses exemplaires : le jeu, les statuts, l'édition | Le membre, et ceux à qui il montre la ludothèque. |
| Où un exemplaire est rangé, s'il peut sortir de la maison | Le membre seul. |
| Ses souhaits : le jeu, les sortes, le niveau | Le membre, et ceux à qui il montre la liste de souhaits. |
| Ses notes : l'évaluation, le commentaire, les étiquettes, les parties | Le membre seul. |
| Les jeux qu'il peut apporter à une soirée | Ceux à qui les soirées de jeux les montrent, une fois que le membre a accepté. |

Tout est privé au départ. La ludothèque, la liste de souhaits et les soirées de jeux sont trois choix séparés, faits à
la page `/sharing`. Les noms des membres ne sont pas gardés : l'application les donne. Le bundle n'écrit aucun journal
technique, sauf pour un écouteur qui échoue : l'événement, l'identifiant du membre et l'erreur.

Un membre qui montre sa ludothèque à tout le monde montre les jeux qu'il a chez lui. La page le nomme comme le fait
`MemberDirectory` : donnez un pseudonyme, jamais un nom complet ni une adresse.

Les soirées de jeux demandent les jeux d'une liste de membres, sans lecteur : l'application n'y met que les membres
d'une soirée que tous peuvent y voir, et en retire un compte qu'elle a bloqué.

Le rapport de la dernière importation reste dans la session du membre : des nombres, des lignes et des identifiants de
jeux, jamais le fichier.

## Exportation et effacement

Avec `phil/privacy-bundle` installé, le module `tilttek_game_shelf` répond aux demandes d'un membre dont le sujet des
données est l'identifiant que donne `ShelfAccess::member()`. L'exportation contient tout ce qui précède, avec les trois
choix. L'effacement retire les quatre sortes de lignes.

Sans lui, appelez `ShelfForgetter::forget()` quand un compte ferme.

Un effacement dit à l'application ce qui a quitté la ludothèque, par les mêmes événements que lorsqu'un membre le
retire : un service d'échange laisse tomber les exemplaires offerts, et un avis de stock les souhaits. Un effacement
lancé deux fois donne le même rapport, et ne dit rien la seconde fois.

## Combien de temps

Une ludothèque est gardée jusqu'à ce que son membre la vide ou que son compte ferme : le bundle ne supprime rien de
lui-même.
