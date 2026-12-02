<!-- phil-dev source-sha256=dfd5a1a001a53b122f34821c03d9beadfe9d58bfe4ba971f4fdbb7bb0fbe73fa -->
# tilttek/reading-quests

**Des quêtes de lecture et des objectifs annuels qui suivent jusqu'où chaque lecteur est allé dans un livre, en pages
ou en minutes, jamais le temps passé devant l'écran.**

tilttek/reading-quests est une bibliothèque PHP simple qui relie `phil/reading-progress`, lequel mesure jusqu'où un
lecteur est allé dans un long texte, à `tilttek/quests`, qui transforme ce que font les membres en quêtes accomplies.
Chaque pas de lecture devient des activités de `tilttek/activity` — un livre commencé, des pages ou des minutes lues,
un livre terminé — qu'une quête, un objectif annuel ou un badge compte.

- **Des pages ou des minutes, au choix du site** : les pages imprimées, ou la longueur du texte à une vitesse de
  lecture ; la quantité suit le pourcentage le plus avancé, et une lecture complète compte le livre entier.
- **Jamais l'écran** : rien ne se compte depuis le temps qu'une page reste ouverte ; revenir en arrière pour relire ne
  rapporte rien ; un chapitre lu hors ligne compte dès que sa position arrive.
- **Compté une seule fois** : chaque activité a une clé d'idempotence, si bien qu'une requête répétée ou deux onglets ne
  comptent rien en double ; un livre relu compte de nouveau sous son propre numéro de lecture.
- **Des défis thématiques** : les livres portent des faits — un système de jeu, un genre, la région de l'auteur, un
  supplément de règles — et les étapes des quêtes choisissent les livres par ces faits : terminer trois livres
  d'auteurs d'ici, lire 300 pages de suppléments.
- **Des objectifs annuels modifiables** : des livres terminés ou des pages lues dans une année civile, dans le fuseau
  horaire du site, avec un rythme régulier pour le lecteur seul ; hausser ou baisser la cible ne fait rien perdre.
- **Rien de conservé** : la bibliothèque ne stocke rien d'un lecteur et ne lit ni nom, ni compte, ni texte ; des
  valeurs immuables et des services sans état servent un nombre quelconque de lecteurs dans un seul *worker* de longue
  durée.

## État

| Partie | État |
|---|---|
| Les livres, les étagères et leur forme en valeurs simples | Implémenté, testé et soumis au fuzzing |
| Les mesures en pages et en minutes | Implémenté et testé |
| Les activités d'un pas de lecture, l'enregistreur | Implémenté et testé |
| Les étapes de quête | Implémenté et testé |
| Les objectifs annuels | Implémenté et testé |
| `tilttek/reading-quests-bundle` : le bundle Symfony, les lectures et les objectifs en base, l'effacement d'un lecteur | Implémenté et testé |

## Documentation

| Document | Contenu |
|---|---|
| [Installation](doc/fr/installation.md) | Les prérequis, l'installation, une première quête de lecture. |
| [Enregistrer la lecture](doc/fr/recording.md) | Les livres, les mesures, les activités, leurs clés, la relecture, l'enregistreur. |
| [Quêtes](doc/fr/quests.md) | Les étapes de lecture, leur configuration et les défis thématiques. |
| [Objectifs annuels](doc/fr/goals.md) | L'objectif d'un lecteur pour une année, le rythme, le changement de cible. |
| [Points d'extension](doc/fr/extension-points.md) | Ce qu'une application peut remplacer ou ajouter, et quand c'est stable. |
| [Exceptions](doc/fr/exceptions.md) | Les exceptions et leurs messages. |
| [Tests](doc/fr/testing.md) | Les tests, la cible de fuzzing et le banc d'essai. |
| [Référence](doc/fr/reference.md) | Chaque type public, avec son rôle. |

## Démarrage rapide

```sh
composer require tilttek/reading-quests
```

```php
use Tilttek\ReadingQuests\InMemoryBookShelf;
use Tilttek\ReadingQuests\ReadingActivities;
use Tilttek\ReadingQuests\ReadingMeasure;
use Tilttek\ReadingQuests\ReadingRecorder;
use Tilttek\ReadingQuests\ReadingSteps;
use Tilttek\ReadingQuests\ReadingUnit;

$shelf = InMemoryBookShelf::fromArray(['core-rulebook' => ['pages' => 320, 'facts' => ['system' => 'dnd5e']]]);
$recorder = new ReadingRecorder($journal, $shelf, new ReadingActivities(ReadingMeasure::pages()));

// The page reports the block in view; the progress is the one stored for this reader and book.
$result = $recorder->record($before, $document, 'member:44', $position, $clock->now());
$row->progress = $result->update->progress->toString();

// A quest step of tilttek/quests: read 300 pages of the system's books.
ReadingSteps::read('read-300-pages', 300, ReadingUnit::Pages, ['system' => 'dnd5e']);
```

## Prérequis

PHP 8.5 ou une version plus récente, avec l'extension `mbstring`.

## Contribuer

Les contributions sont les bienvenues sur le monodépôt de PHIL : lisez le [guide de contribution](CONTRIBUTING.md) et
le [code de conduite](CODE_OF_CONDUCT.md), en anglais. Signalez une vulnérabilité en privé, comme l'explique la
[politique de sécurité](SECURITY.md), jamais dans un ticket public.

## Licence

MIT, © Philippe Gamache, doing business as Le Gnome Archiviste; a Tilttek project. Voir [LICENSE](LICENSE).
