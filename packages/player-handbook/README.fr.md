<!-- phil-dev source-sha256=958d80bd6b82cc70770261144090ae1b337d8c68d5ed4f81d9799a2ebb79b64d -->
# tilttek/player-handbook

**Le manuel du joueur d'une campagne : assemblé des pièces de la table, versionné, et lu par chaque joueur selon ce
qu'il peut lire.**

tilttek/player-handbook est une bibliothèque PHP. Le meneur publie des éditions du manuel à partir des règles maison,
des pages révélées de l'univers, des options de création de personnage et des outils de sécurité de la table ; chaque
joueur ne lit que ce qui lui est destiné, et voit ce qui a changé depuis la dernière édition qu'il a lue.

- **Assemblé, pas redessiné** : une section est une règle maison, une page de l'univers, une option de personnage ou
  un outil de sécurité, son texte tel que l'application le prend de sa source. La bibliothèque garde le texte ; la page
  ou le PDF, c'est à l'application de les rendre.
- **Secret par défaut** : une section nomme qui la lit, tous les joueurs ou ceux qu'elle nomme ; une section qui ne
  nomme personne est pour le meneur seul, pour qu'aucune édition ne montre un secret par erreur.
- **Des éditions versionnées** : chaque édition est numérotée à son tour et ne change plus une fois publiée ; une
  édition qui ne change rien, ou datée d'avant celle en vigueur, est refusée.
- **Ce qui a changé pour moi** : depuis la dernière édition qu'un joueur a lue, les sections ajoutées, révisées et
  retirées, parmi celles qu'il peut lire seulement : une section cachée qui a changé n'apparaît jamais.
- **Un lien vers une section** : le meneur envoie un joueur droit à une règle ; qui peut la lire est revérifié chaque
  fois, et une section cachée ressemble à une section qui n'existe pas.
- **Des sources créditées** : une section tirée d'une autre œuvre porte sa source et sa licence ; la vue d'un joueur
  liste les attributions des sections qu'il lit, pour la page des crédits.
- **Borné et vérifié** : 200 sections par édition, 20 000 octets par section, 100 joueurs nommés par section, 10 000
  éditions ; aucun caractère de contrôle ni bidirectionnel dans le texte ; un magasin qui ne publie une édition que
  juste après la dernière qu'il garde ; passé au fuzz.

## État

| Partie | État |
|---|---|
| `SectionKind`, `Audience`, `Attribution`, `Section`, `Edition` : les valeurs | Implémenté et testé |
| `PlayerView`, `Changes`, `Change`, `ChangeKind` : ce qu'un joueur lit et ce qui a changé | Implémenté et testé |
| `PlayerHandbook` : publication, lecture, liens vers une section, changements, dernière lecture | Implémenté et testé, passé au fuzz |
| `Store\InMemoryHandbookStore` : le magasin des tests | Implémenté et testé |
| Le bundle : un magasin Doctrine, le manuel à l'écran, son PDF | Pas commencé |

## Documentation

| Document | Contenu |
|---|---|
| [Installation](doc/fr/installation.md) | Les prérequis et l'installation. |
| [Le manuel](doc/fr/handbook.md) | Sections, publics, éditions, ce qu'un joueur lit et ce qui a changé. |
| [Points d'extension](doc/fr/extension-points.md) | Ce qu'une application peut remplacer ou ajouter, et quand c'est stable. |
| [Exceptions](doc/fr/exceptions.md) | Les exceptions et leurs messages. |
| [Tests](doc/fr/testing.md) | Les tests et la cible de fuzz. |
| [Référence](doc/fr/reference.md) | Chaque type public, avec son rôle. |

## Démarrage rapide

```sh
composer require tilttek/player-handbook
```

```php
use Tilttek\PlayerHandbook\Audience;
use Tilttek\PlayerHandbook\PlayerHandbook;
use Tilttek\PlayerHandbook\Section;
use Tilttek\PlayerHandbook\SectionKind;

$handbook = new PlayerHandbook($store);

$handbook->publish('campaign-1', [
    new Section('rest', SectionKind::HouseRules, 'Resting', 'A long rest takes a week in town.', Audience::everyone()),
    new Section('vault', SectionKind::Setting, 'The vault', 'What Ana found behind the door.', Audience::players(['ana'])),
    new Section('twist', SectionKind::Setting, 'The twist', 'The duke is the dragon.'), // the game master only
], 'gm', $clock->now());

$view = $handbook->readFor('campaign-1', 'bob'); // "Resting" only
$handbook->markRead('campaign-1', 'bob', $view->edition);
$handbook->changesFor('campaign-1', 'bob'); // what the next edition changes for Bob
```

## Prérequis

PHP 8.5 ou une version plus récente.

## Contribuer

Les contributions sont les bienvenues sur le monodépôt de PHIL : lisez le [guide de contribution](CONTRIBUTING.md) et
le [code de conduite](CODE_OF_CONDUCT.md), en anglais. Signalez une vulnérabilité en privé, comme l'explique la
[politique de sécurité](SECURITY.md), jamais dans un ticket public.

## Licence

MIT, © Philippe Gamache, doing business as Le Gnome Archiviste; a Tilttek project. Voir [LICENSE](LICENSE).
