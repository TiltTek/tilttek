<!-- phil-dev source-sha256=bf53cb94b8748421a9ec072d89d7fb43a840b8609ce00a7f3e1ec28bf3c465f8 -->
# tilttek/polyglot

[![OpenSSF Scorecard](https://api.scorecard.dev/projects/github.com/TiltTek/polyglot/badge)](https://scorecard.dev/viewer/?uri=github.com/TiltTek/polyglot)

**Montrer à chaque joueur seulement les mots que comprend son personnage : langues, écritures, compréhension partielle,
et des mots masqués qui n'atteignent jamais la page.**

tilttek/polyglot est une bibliothèque PHP pour les jeux où un message en nain n'est pas lu par toute la table.
L'application donne à chaque personnage ses langues — ce qu'il parle, comprend, lit et écrit, chacun en maîtrise de
0 à 100 — et les écritures qu'il connaît. Un message est dit ou écrit dans une langue ; la bibliothèque rend, pour
chaque personnage, le texte qu'il en saisit : tous les mots, certains mots, les sons de la formulation originale, ou
rien. Les mots qu'un personnage ne saisit pas sont masqués avant que le texte quitte le serveur : la page ne contient
jamais ce qu'il ne peut pas lire.

- **Quatre compétences distinctes** : parler, comprendre, lire et écrire, pour qu'un personnage comprenne une langue
  qu'il ne parle pas, ou en parle une qu'il ne lit pas.
- **Les écritures à part des langues** : lire demande l'écriture et la langue ; un personnage qui connaît les runes
  déchiffre les sons d'une inscription naine sans la comprendre, translittérée dans les lettres de la table.
- **Une compréhension partielle** : une maîtrise est la part des mots qu'un personnage saisit, tirée de la graine du
  message ; le même personnage voit les mêmes mots chaque fois, et un meilleur locuteur saisit tous les mots qu'en
  saisit un moins bon.
- **Des langues parentes** : qui comprend une langue peut saisir une partie d'un message dans une autre, selon la part
  que donne l'application.
- **Des mots connus de tous** : un nom propre ou un cri connu, marqué dans le message, n'est jamais masqué.
- **Les traductions à part du message** : la glose d'un érudit ou les mots d'un interprète, lus par qui les saisit
  mieux que le message lui-même.
- **Des compétences prêtées le temps d'une scène** : un sort ou un interprète combiné aux compétences du personnage,
  à la maîtrise la plus haute.
- **Rien d'envoyé qui ne soit compris** : les mots masqués n'atteignent jamais l'auditoire ; ce qui masque les mots
  est remplaçable.
- **Des entrées bornées et vérifiées** : UTF-8 partout, 64 Kio par message, 255 octets par nom ; passées au fuzz.
- **Sûr en worker** : des valeurs immuables, un interprète sans état.

## État

| Partie | État |
|---|---|
| `Language`, `Script` : les langues et leurs écritures, avec la translittération | Implémenté et testé |
| `LanguageSkills`, `Skill` : ce qu'un personnage parle, comprend, lit et écrit | Implémenté et testé |
| `Message`, `Medium` : ce qui est dit ou écrit, sa formulation originale, ses traductions | Implémenté et testé |
| `Interpreter`, `Comprehension`, `Understanding` : ce que chaque personnage saisit d'un message | Implémenté et testé, passé au fuzz |
| `Obscurer`, `GlyphObscurer` : ce qui tient la place d'un mot non compris | Implémenté et testé |
| Le bundle : la fiche de langues d'un personnage, le tableau des messages d'une scène | Pas commencé |

## Documentation

| Document | Contenu |
|---|---|
| [Installation](doc/fr/installation.md) | Les prérequis et l'installation. |
| [Langues et messages](doc/fr/languages.md) | Compétences, écritures, messages, et ce que chaque personnage en saisit. |
| [Points d'extension](doc/fr/extension-points.md) | Ce qu'une application peut remplacer ou ajouter, et quand c'est stable. |
| [Exceptions](doc/fr/exceptions.md) | Les exceptions et leurs messages. |
| [Tests](doc/fr/testing.md) | Les tests, la cible de fuzz et le banc d'essai. |
| [Référence](doc/fr/reference.md) | Chaque type public, avec son rôle. |

## Démarrage rapide

```sh
composer require tilttek/polyglot
```

```php
use Tilttek\Polyglot\Interpreter;
use Tilttek\Polyglot\Language;
use Tilttek\Polyglot\LanguageSkills;
use Tilttek\Polyglot\Message;
use Tilttek\Polyglot\Script;
use Tilttek\Polyglot\Skill;

$runes = new Script('runes', 'Runes');
$dwarvish = new Language('dwarvish', 'Dwarvish', $runes);

$bruni = LanguageSkills::none()->withAll($dwarvish, 100)->withScript($runes);
$elara = LanguageSkills::none()->with($dwarvish, Skill::Understand, 50);

$message = Message::spoken('The bridge falls at dawn, run to the hills', $dwarvish, 'letter-1');

foreach (new Interpreter()->understandAll($message, ['bruni' => $bruni, 'elara' => $elara]) as $character => $comprehension) {
    echo $character, ': ', $comprehension->text, "\n";
}
// bruni: The bridge falls at dawn, run to the hills
// elara: ••• •••••• falls at ••••, ••• to ••• •••••
```

## Prérequis

PHP 8.5 ou une version plus récente, avec `ext-mbstring`.

## Contribuer

Les contributions sont les bienvenues sur le monodépôt de PHIL : lisez le [guide de contribution](CONTRIBUTING.md) et
le [code de conduite](CODE_OF_CONDUCT.md), en anglais. Signalez une vulnérabilité en privé, comme l'explique la
[politique de sécurité](SECURITY.md), jamais dans un ticket public.

## Licence

MIT, © Philippe Gamache, doing business as Le Gnome Archiviste; a Tilttek project. Voir [LICENSE](LICENSE).
