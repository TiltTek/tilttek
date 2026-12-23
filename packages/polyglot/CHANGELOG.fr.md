<!-- phil-dev source-sha256=a8bbe588ac414449bab541050ac512d2fb42a87411a27c9cf822c07d7cfdcee3 -->
# Journal des modifications

[English](CHANGELOG.md)

Tous les changements notables de `tilttek/polyglot` seront consignés dans ce fichier.

Les mises à jour devraient suivre les principes de [Keep a CHANGELOG](https://keepachangelog.com/).

## Unreleased

La prochaine version est la 0.1.0-alpha.

### Ajouté

- `Language` et `Script` : une langue du monde de jeu et l'écriture avec laquelle on l'écrit d'habitude, ou aucune ;
  un système d'écriture distinct de ses langues, avec une translittération dans les lettres de la table, la plus
  longue séquence d'abord.
- `Skill` et `LanguageSkills` : parler, comprendre, lire et écrire, chacun une maîtrise de 0 à 100 par langue, et les
  écritures connues ; `canSpeak()`, `canWrite()` avec l'écriture, `combinedWith()` pour les compétences qu'un sort ou
  un interprète prête le temps d'une scène, à la maîtrise la plus haute.
- `Medium` et `Message` : un message dit ou écrit, de 64 Kio au plus, avec la graine de son tirage, sa formulation
  originale et ses traductions, reçues de la même façon.
- `Interpreter`, `Comprehension` et `Understanding` : ce que chaque personnage saisit d'un message — tous les mots,
  certains mots tirés de la graine et de la place de chaque mot sous la maîtrise, les sons de la formulation originale
  entendus ou translittérés, ou rien ; la meilleure version lue, le message en cas d'égalité ; `understandAll()` pour
  tout un auditoire ; une cible de fuzz et un banc d'essai.
- `Obscurer` et `GlyphObscurer` : ce qui tient la place d'un mot, ou d'une suite de symboles ou d'émojis, non compris,
  jamais le mot.
- `Exception\PolyglotExceptionInterface` et `Exception\InvalidLanguage`.
- Le squelette du paquet : `composer.json`, `phil-dev.php` et `composer-dependency-analyser.php`.
- La documentation dans `doc/`, un fichier par sujet, indexée par le README.
- `CONTRIBUTING.md`, `SECURITY.md` et `CODE_OF_CONDUCT.md`.
