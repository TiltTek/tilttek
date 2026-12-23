<!-- phil-dev source-sha256=6f4bfc15bf7a1de3aaff4bc6236401a80b417bfbe0fd1d9a468d056481d56c7d -->
# Référence

Chaque type public du paquet, avec son rôle.

| Type | Rôle |
|---|---|
| `Tip` | Un conseil : identifiant, titre, conseil, étiquettes, moments, sources ; `fits()`, `tagsAmong()`. |
| `Source` | Une œuvre dont un conseil s'inspire : titre, auteur, lien. |
| `Tag` | Les treize étiquettes des conseils fournis ; `all()`. |
| `Moment` | La préparation, l'ouverture, le jeu, la clôture, l'après. |
| `TipBook` | Les conseils par identifiant : `empty()`, `of()`, `with()`, `merge()`, `without()`, `has()`, `get()`, `all()`, `tags()`, `count()`. |
| `Situation` | Ce à quoi le meneur fait face : un moment et 1 à 16 étiquettes ; `at()`. |
| `Advisor` | Les conseils d'un recueil qui répondent à une situation : `advise()`. |
| `Advice` | Un conseil choisi, avec les étiquettes pour lesquelles il l'a été. |
| `BuiltInTips` | Les dix-sept conseils de la bibliothèque : `english()`, `french()`, `forLocale()`. |
| `Exception\GmTipsExceptionInterface` | Chaque exception de la bibliothèque. |
| `Exception\InvalidTip` | Une valeur hors de sa forme ou de ses bornes. |
| `Exception\UnknownTip` | Un conseil demandé par un identifiant que le recueil ne contient pas. |
