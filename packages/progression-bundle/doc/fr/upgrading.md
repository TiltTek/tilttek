<!-- phil-dev source-sha256=c61775ca99b6587274a678d8dab1c5e873b7b0891aba643727184ad9364ede29 -->
<!-- phil-dev source-sha256=0 -->
# Mise à niveau

## De la 0.5 à la 0.6

`tilttek/progression` 0.6 est exigé. Son `StreakStore` gagne `markReminded()` : une application qui met un alias vers
[son propre magasin](extension-points.md) ajoute la méthode, comme le décrivent les
[notes de mise à niveau de la bibliothèque](https://github.com/tilttek/progression/blob/main/doc/fr/upgrading.md). Les
tables ne changent pas, et une application sur les magasins du bundle ne change rien.

Un rappel revenu après qu'un membre l'a coupé ou a été effacé, avant la 0.6, est encore dans
`tilttek_progression_streak_reminder`. Rien dans la table ne le distingue d'un rappel que le membre veut : retirez les
lignes des membres effacés, que l'application connaît, et laissez les autres couper le leur de nouveau.
