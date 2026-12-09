<!-- phil-dev source-sha256=99fb9544dee0046a480e4c9882c8030bc2530c847365c5098f69868ec3e84aca -->
# Installation

```sh
composer require tilttek/cosplay-progress
```

Le paquet demande PHP 8.5 ou une version plus récente avec `ext-mbstring`. C'est une bibliothèque simple : ses
valeurs se construisent là où on en a besoin, et son seul service, `ProgressCodec`, ne garde aucun état ; une seule
instance sert donc toutes les requêtes d'un worker de longue durée.

Le paquet ne garde aucun fichier : une photo est l'identifiant ou l'adresse d'un envoi que l'application garde, et un
membre, une convention ou une inscription au concours est l'identifiant que l'application lui donne.
