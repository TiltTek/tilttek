<!-- phil-dev source-sha256=ce6be8e2ec10c87a8c1905cb595242c0fad8dcd97544656a19bd8147715642fa -->
# Journal des modifications

[English](CHANGELOG.md)

Tous les changements notables de `tilttek/gm-tips` seront consignés dans ce fichier.

Les mises à jour devraient suivre les principes de [Keep a CHANGELOG](https://keepachangelog.com/).

## Unreleased

La prochaine version est la 0.1.0-alpha.

### Ajouté

- `Tip`, `Source`, `Tag` et `Moment` : un conseil avec son titre, son conseil en texte brut de 4 Kio au plus, les
  situations auxquelles il répond en étiquettes slug, les moments de la séance où il convient, aucun pour tous, et les
  œuvres dont il s'inspire, avec au plus un lien http ou https ; treize étiquettes fournies.
- `TipBook` : les conseils par identifiant, dans l'ordre du premier ajout ; `with()` remplace un conseil à sa place,
  `merge()`, `without()`, `get()`, `has()`, `tags()`.
- `Situation`, `Advisor` et `Advice` : le moment et les 1 à 16 étiquettes auxquels le meneur fait face ; les conseils qui
  conviennent au moment et partagent une étiquette, ceux qui en partagent plus d'abord, l'ordre entre égaux tiré d'une
  graine, les conseils déjà montrés écartés, 1 à 50 au plus ; chacun avec les étiquettes pour lesquelles il a été
  choisi ; une cible de fuzz.
- `BuiltInTips` : dix-sept conseils en anglais et en français, écrits dans leurs propres mots avec leurs sources
  citées et leurs liens ; `forLocale()`.
- `Exception\GmTipsExceptionInterface`, `Exception\InvalidTip` et `Exception\UnknownTip`.
- Le squelette du paquet : `composer.json`, `phil-dev.php` et `composer-dependency-analyser.php`.
- La documentation dans `doc/`, un fichier par sujet, indexée par le README.
- `CONTRIBUTING.md`, `SECURITY.md` et `CODE_OF_CONDUCT.md`.
