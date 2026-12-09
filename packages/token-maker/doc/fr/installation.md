<!-- phil-dev source-sha256=e532ab7b97337941812426354511505afadb7561e091af033ec3b4e87386549a -->
# Installation

```sh
composer require tilttek/token-maker
```

Le paquet exige PHP 8.5 ou une version plus récente avec `ext-gd`. GD lit et écrit le PNG dans toutes ses
compilations ; il ne lit le JPEG, le GIF et le WebP que s'il a été compilé avec eux, et `gd_info()` dit lesquels. Le
paquet est une bibliothèque simple : ses valeurs sont construites là où on en a besoin, et ses services, `TokenMaker`
et `TemplateCodec`, ne gardent aucun état, si bien qu'une seule instance sert toutes les requêtes d'un worker de longue
durée.

Le paquet ne garde aucun fichier : il prend les octets d'une image et donne les octets d'un PNG, et une image d'un
modèle est l'identifiant ou l'adresse sous lesquels l'application la garde.
