<!-- phil-dev source-sha256=e1c32661c87128cbae23964a06a9ea0dff6163d53d5c4b407a322b83cc742aad -->
# Parties

`NightPlays::record()` envoie un jeu joué à une table de la soirée au journal des parties de l'application, par
`Contract\PlayJournal`. Il ne conserve rien lui-même.

Un jeu est enregistré une fois la soirée commencée, sauf si elle est annulée. Il est joué à une table de la soirée, par
des membres confirmés, au moins un et chacun une seule fois, et par les invités que ces membres ont amenés ; le jeu est
dans le catalogue. Le `PlayedGame` que reçoit le journal des parties contient la soirée, la table, le jeu, les membres
par leurs identifiants, les invités sous forme de nombre, le moment de l'enregistrement et, quand elle est connue, la
durée en minutes.

## La même partie envoyée deux fois

Un formulaire envoyé deux fois, ou une requête refaite, envoie deux fois la même partie. Donnez à `record()` un `id`,
tiré quand le formulaire s'affiche :

```php
$plays->record('night-1', 'table-1', 'azul', ['ada', 'bob'], id: 'play-5f3c');
```

Le `PlayedGame` le porte jusqu'au journal des parties, qui garde une seule partie par identifiant. Sans lui, rien ne
distingue deux parties du même jeu à la même table, et les deux sont gardées.
