<!-- phil-dev source-sha256=765a6cb9c9eddf28382dcf5289792bb6618f44a21c42c518d89ca450d811f2f1 -->
# Cartes d'objet

Une fabrication terminée imprime une carte par objet donné, à remettre au joueur : le numéro de série, l'objet et ses
étiquettes, la fabrication d'où il vient, une expiration si le jeu en veut une, et un code que l'équipe vérifie.

```php
$cards = new ItemCards(new CardSigner($secret))->issue($job, ['iron-sword' => ['metal', 'weapon']], $endOfTheGame);
```

- **Les numéros de série** sont tirés de la clé de la fabrication, de l'objet et de son rang : la même fabrication
  réimprime les mêmes cartes, si bien qu'une carte perdue est réimprimée et garde son numéro. Une fabrication imprime
  au plus 1 000 cartes, chacune avec jusqu'à 16 étiquettes.
- **Le code** est fait des 60 premiers bits d'un HMAC-SHA-256 du numéro de série, de l'objet et de l'expiration, sous
  une clé dérivée par HKDF-SHA-256 du secret du jeu, écrits en 12 caractères de la base 32 de Crockford.
- **Seule une fabrication terminée** imprime des cartes.

## Vérifier une carte

```php
$signer->check($serial, $item, $expiresAt, $typedCode, $clock->now()); // CardCheck::Valid, Expired or Invalid
```

Le code est retapé tel qu'il est lu : les minuscules, les espaces et les traits d'union sont pardonnés, et I, L et O se
lisent 1, 1 et 0. Il est comparé en temps constant. Une carte hors de sa forme donne `Invalid`, jamais une exception,
pour qu'une vérification puisse faire face à ce que tape un joueur. L'application limite le débit des vérifications.

## Remplacer un secret

`new CardSigner($newSecret, [$oldSecret])` signe sous le nouveau secret et accepte encore les cartes signées sous
jusqu'à quatre anciens : un secret peut être remplacé pendant un GN, puis abandonné une fois expirées les cartes qu'il
a signées. Un secret fait au moins 32 octets.
