<!-- phil-dev source-sha256=4360ebb185263fa7c122f4b3a0bb7bcba1653047757dea81a53e245ca9459f2a -->
# Exceptions

Chaque exception de la bibliothèque implémente `Exception\HexcrawlExceptionInterface` : attrapez-la pour les attraper
toutes. Les exceptions de `tilttek/grid`, pour une coordonnée hors de ses bornes, implémentent sa propre
`GridException`.

| Exception | Levée quand | Exemple de message |
|---|---|---|
| `Exception\InvalidMap` | Un réglage est hors de ses bornes ; le germe d'un relief n'est pas de l'UTF-8 valide ; le tableau des réglages ou d'une octave n'a pas sa forme ; un relief n'a pas d'octave à un rang ; une carte n'a pas de rangée, a des rangées de longueurs différentes ou plus de 512 colonnes ou rangées ; un hexagone est hors de la carte ; une proportion de terres est hors de 0 à 100 ; une source de rivière est au niveau de la mer ou dessous ; un trajet est vide, dépasse 10 000 hexagones ou saute un hexagone ; un tracé est vide, trop long ou trop loin de l'origine ; une tolérance ou une étape est hors de ses bornes ; un coût, une distance, une échelle ou une altitude est hors de ses bornes ; une frontière a moins de 3 bornes, plus de 1 000, ou deux de suite sur un même hexagone ; les altitudes des étages ne montent pas, ou un étage est inconnu ou nommé deux fois ; les sommets d'une facette sont alignés, ou un lieu est hors d'elle ; il n'y a aucun relais ; il y a trop de hameaux, de relais, de candidats, de lieux demandés ou de traces. Hérite d'`InvalidArgumentException`. | `The columns of a map must be from 1 to 512, 513 given.` |
