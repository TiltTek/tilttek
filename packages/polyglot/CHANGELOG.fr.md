<!-- phil-dev source-sha256=79fcec4101b4e22cd9f977f1d8a4c5d25e56cdda9d83d3975f3602100cbdc82a -->
# Journal des modifications

[English](CHANGELOG.md)

Tous les changements notables de `tilttek/polyglot` seront consignés dans ce fichier.

Les mises à jour devraient suivre les principes de [Keep a CHANGELOG](https://keepachangelog.com/).

## Non publié

La prochaine version est la 0.2.0-alpha.

### Ajouté

- `Message::withKnownWords()` : des mots ou des expressions que tout le monde comprend, comme un nom propre ou un cri
  connu, montrés dans le message et dans ses traductions à toute maîtrise, sans changer le tirage des autres mots.
- `Language::relatedTo()` et `LanguageSkills::comprehension()` : des langues parentes ; comprendre ou lire l'une donne une
  part de cette maîtrise dans l'autre, dans un seul sens, et jamais la parole ni l'écriture.

## 0.1.0-alpha - 2026-12-26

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
