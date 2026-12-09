<!-- phil-dev source-sha256=66e4a61f1aca5fdbbd0acb4c07ebe435be89287747dfffff283509f16c020386 -->
# Référence

Chaque type public du paquet, avec son rôle.

| Type | Rôle |
|---|---|
| `TokenMaker` | Fait le PNG d'un jeton avec GD : `dimensions()`, `make()`. |
| `Dimensions` | La largeur et la hauteur d'une image source ; `shorter()`. |
| `Crop` | Le carré de l'image qu'un jeton garde, retourné ou non : `centred()`, `moveBy()`, `zoom()`, `flipped()`. |
| `Template` | Un jeton réutilisable : son nom, sa forme, son anneau, ses cases et ses images ; `side()`, `layout()`, `pick()`. |
| `TemplateCodec` | La forme stockée d'un modèle : `toArray()`, `fromArray()`. |
| `Shape` | Cercle, carré. |
| `Ring` | La couleur et la largeur de l'anneau, en pour cent du côté ; `width()`. |
| `Colour` | Une couleur opaque : `fromHex()`, `hex()`. |
| `Layout` | Ce qui est peint par-dessus l'image, rangée par rangée : `of()`, `rows()`. |
| `Span` | Les colonnes peintes d'une rangée, et avec quoi. |
| `Paint` | Effacé en transparence, ou la couleur de l'anneau. |
| `Exception\TokenMakerExceptionInterface` | Chaque exception de la bibliothèque. |
| `Exception\InvalidToken` | Une valeur hors de sa forme ou de ses bornes. |
| `Exception\UnreadableImage` | Une image que la bibliothèque ne lit pas. |
