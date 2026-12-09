<!-- phil-dev source-sha256=d3a667544421030739d439756b4b9510371890d75be2b4f6780cc6bfc73a99d0 -->
# Installation

```sh
composer require tilttek/cosplay-contest
```

Le paquet demande PHP 8.5 ou une version plus récente avec `ext-mbstring`, phil/poll et phil/proposal-review. C'est
une bibliothèque simple : ses valeurs se construisent là où elles servent, et son seul service, `ContestCodec`, ne
garde aucun état, si bien qu'une instance sert toutes les requêtes d'un worker de longue durée.

Pour faire juger, une application câble aussi le `ReviewBoard` de phil/proposal-review avec ses magasins, une horloge
et un répartiteur d'événements ; voir le guide d'installation de ce paquet.
