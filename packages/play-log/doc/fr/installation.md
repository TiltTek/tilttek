<!-- phil-dev source-sha256=367d2d639ff3e646cb24e3c4dd5ccba587945faa488a9648046ce6e4a98a6518 -->
# Installation

```sh
composer require tilttek/play-log
```

Le paquet exige PHP 8.5 ou une version plus récente, `ext-mbstring` et `tilttek/game-catalog`, dont il vérifie les jeux
auprès du `Catalog`.

Une application donne à `PlayLog` :

- un `Contract\PlayStore` qui garde les parties dans sa base de données ;
- le `Catalog` de `tilttek/game-catalog` ;
- un `Contract\PlayObserver`, pour envoyer ses messages, ou rien ;
- un `Contract\PlayerConsent`, quand les membres peuvent accepter d'avance d'être liés aux parties des autres dans un
  groupe, ou rien.

`PlayStatistics` prend le même `Contract\PlayStore`. `Store\InMemoryPlayStore` garde les parties en mémoire, pour les
tests.
