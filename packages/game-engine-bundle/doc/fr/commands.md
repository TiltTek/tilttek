<!-- phil-dev source-sha256=7e0acc67dc16b82de9f5fff32023ff22ec8824dff285a5dc75461252f7b01901 -->
# Commandes

| Commande | Ce qu'elle fait |
|---|---|
| `tilttek:game-engine:setup [--dump-sql]` | Crée les tables des journaux sur leur connexion quand elles manquent, ou en montre le SQL |
| `tilttek:game-engine:verify <table> [--commitment=…]` | Rejoue le journal d'une table, contre l'engagement sur son germe quand on en donne un |

`setup` est enregistrée avec le magasin `doctrine` ; elle compare le schéma de la connexion avec les tables des
journaux et n'exécute que ce qui manque, de sorte que l'exécuter deux fois ne change rien.

`verify` lit le journal d'une table par le `Tables` de la bibliothèque, partie en cours comprise, une page de `log_page`
coups à la fois — jamais le journal entier d'un coup —, le rejoue avec son jeu, et montre le jeu et sa version, le
nombre de coups, la phase, l'issue et l'engagement sur le germe, jamais le germe lui-même. Quand on lui donne
l'engagement que les joueurs ont vu, elle vérifie d'abord que le germe du journal est celui de l'engagement. Un journal
qui ne se rejoue plus, dont le germe n'est pas celui de l'engagement, ou qui a changé pendant la lecture — un coup joué
entre-temps ; relancer la commande —, fait échouer la commande.
