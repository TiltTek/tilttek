<!-- phil-dev source-sha256=167ee1cb60673ffabbee2782128454027170e1d7e6f6c548f3d26cc579241eb5 -->
# Vie privée

## Ce qui est gardé d'un membre

| Où | Quoi |
|---|---|
| Une soirée qu'il anime | Son identifiant. |
| Une table qu'il mène | Son identifiant. |
| Une inscription | Son identifiant, s'il amène un invité, s'il attend, sa table et son vote. |

Un invité n'a pas de nom, ni d'autre trace que la place qu'il prend. Les noms des membres ne sont pas gardés :
l'application les donne. Le bundle n'écrit aucun journal technique, sauf pour un écouteur qui échoue : l'événement, la
soirée et l'erreur.

## Qui lit quoi

Les [écrans](screens.md) disent qui lit les noms de ceux qui viennent. Aucune page ne montre qui a voté pour quel jeu ;
la base de données le contient, pour qu'un membre puisse changer son vote. Les suggestions nomment qui peut apporter un
jeu : un `ShelfReader` ne donne que les étagères que les membres montrent aux autres.

## Exportation et effacement

Avec `phil/privacy-bundle` installé, le module `tilttek_game_night` répond aux demandes d'un membre dont le sujet des
données est l'identifiant que donne `NightAccess::member()`. Sans lui, appelez `NightForgetter::forget()` quand un
compte ferme.

| Partie | Exportation | Effacement |
|---|---|---|
| Soirées qu'il anime | La date, le lieu et l'état. | La soirée reste, sous l'animateur `forgotten-host`, affiché « Un membre ». Ceux qui gèrent toutes les soirées l'animent. |
| Tables qu'il mène | La table et son jeu. | La table reste, sans personne pour la mener. |
| Inscriptions et votes | L'invité, l'état, la table et le vote. | Supprimés. |

L'exportation ne nomme personne d'autre. L'inscription à une soirée publiée et encore à venir part comme si le membre se
désinscrivait : les membres en attente ont les places, et les événements le disent. Celle d'une soirée passée ou annulée
part en silence. Un effacement lancé deux fois donne le même rapport.

## Combien de temps

Le bundle ne supprime rien de lui-même. Une application qui fixe une limite lit les vieilles soirées avec
`NightQuery::all()`, la plus récente d'abord, et les retire par `NightCatalog::delete()`.
