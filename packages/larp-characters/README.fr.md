<!-- phil-dev source-sha256=97be8dd1f4d2d37692059fb7c4be5842a553cae3056b5b592ffde4263edc4bfe -->
# tilttek/larp-characters

[![OpenSSF
Scorecard](https://api.scorecard.dev/projects/github.com/TiltTek/larp-characters/badge)](https://scorecard.dev/viewer/?uri=github.com/TiltTek/larp-characters)

**Fiches de personnages de GN dont chaque jeu déclare les champs, assemblées et imprimées en lot avant l'événement.**

tilttek/larp-characters est une bibliothèque PHP simple. Chaque GN déclare la fiche de ses personnages — ses sections,
ses champs, ceux qui sont requis, ceux que seule l'équipe lit — plutôt que de remplir un schéma fixe, comme articy:draft
type ses entités. Les organisateurs remplissent les fiches, la bibliothèque vérifie chaque valeur à l'écriture, et
imprime toute la distribution ensemble la semaine précédant l'événement : la copie des joueurs ou celle de l'équipe, en
enveloppes par faction, les fiches incomplètes retenues.

- **Des champs déclarés par le jeu** : une ligne de texte, un texte long, un nombre entier entre deux bornes, un choix,
  des choix, oui ou non, une liste de lignes ; chacun requis ou non, lu par le joueur ou par l'équipe seulement.
- **Des valeurs vérifiées à l'écriture** : une valeur n'est jamais vide, un nombre reste dans ses bornes, un choix est
  une des options, les choix sont gardés dans l'ordre des options.
- **Des choix qui en exigent un autre** : tel sort demande telle classe ; une fiche incohérente est refusée à
  l'écriture.
- **Des fiches complètes** : une fiche est complète quand chaque champ requis a sa valeur ; le lot retient les autres
  à moins qu'on lui dise de les imprimer.
- **De nouvelles versions d'un gabarit** : un personnage passé à une autre version garde les valeurs que le gabarit
  accepte et met les autres de côté, avec leur raison, jamais perdues sans qu'on le voie.
- **Imprimées en lot** : la copie des joueurs laisse de côté les champs de l'équipe ; les fiches triées par nom, par
  joueur ou par un champ, en enveloppes selon un choix comme la faction, avec des lignes vides à remplir à la main au
  besoin.
- **Des fiches assemblées depuis d'autres sources** : les intrigues de tilttek/larp-plots, ou toute annexe, imprimées
  après chaque fiche ; les notes de l'équipe jamais sur la copie des joueurs.
- **Des noms dans la langue du jeu** : triés dans la collation Unicode de sa langue, sans tenir compte de la casse,
  accents gardés.
- **Régimes et sécurité pour les seuls responsables** : la cuisine lit les régimes, l'équipe de sécurité les notes de
  sécurité, par nom de personnage ; personne d'autre ne lit ni l'un ni l'autre, et la bibliothèque ne les garde jamais.
- **Des CV de GNiste consentis** : les jeux qu'un joueur a joués, organisés ou où il a tenu un personnage non joueur,
  lus par personne d'autre tant qu'il n'y consent pas, puis par les équipes qu'il nomme ou par tous ; les entrées
  cachées restent les siennes.
- **Du HTML simple pour un moteur paginé** : un seul fragment échappé, une page par fiche grâce à sa feuille de style,
  pour phil/paged-media ou tout outil HTML vers PDF.
- **Des formes stockées vérifiées** : versionnées, chaque clé vérifiée, le lieu de chaque refus nommé ; passées au
  fuzzing.
- **Sûr en worker** : valeurs immuables, services sans état.

## État

| Partie | État |
|---|---|
| `Field`, `FieldType`, `Visibility` : les champs qu'un jeu déclare | Implémentés et testés |
| `Section`, `SheetTemplate`, `Requirement` : la fiche d'un jeu | Implémentés et testés |
| `Character` : les valeurs d'un personnage, vérifiées ; fiches complètes | Implémenté et testé |
| `Rebase`, `SetAside` : un personnage passé à une autre version de son gabarit | Implémentés et testés |
| `Batch`, `Copy`, `Order`, `Group`, `Sheet`, `SheetSection`, `Line` : l'impression en lot | Implémentés et testés |
| `HtmlSheets`, `Words` : le fragment HTML et sa feuille de style | Implémentés et testés |
| `TemplateCodec`, `CharacterCodec` : les formes stockées | Implémentés et testés, passés au fuzzing |
| `Contract\Appendix`, `Insert` : des fiches assemblées depuis d'autres sources | Implémentés et testés |
| `Stewards`, `CareRoster`, `Contract\CareNotes` : régimes et sécurité | Implémentés et testés |
| `PlayHistory`, `PlayRecord`, `Reader`, `PlayHistoryCodec` : CV de GNiste | Implémentés et testés, passés au fuzzing |
| Le bundle : magasin, formulaires d'édition, PDF par phil/paged-media | Prévu, dans `larp-characters-bundle` |

## Documentation

| Document | Ce qu'il couvre |
|---|---|
| [Installation](doc/fr/installation.md) | Prérequis, installation et câblage. |
| [Gabarits de fiche](doc/fr/templates.md) | Champs, leurs types et leurs bornes, sections et gabarits. |
| [Personnages](doc/fr/characters.md) | Valeurs, fiches complètes, et passage à une autre version d'un gabarit. |
| [Impression](doc/fr/printing.md) | Lots, copies, ordres, enveloppes, lignes vides et fragment HTML. |
| [Régimes et sécurité](doc/fr/care.md) | La liste de soins de la cuisine et de l'équipe de sécurité, et d'où viennent ses notes. |
| [CV de GNiste](doc/fr/resumes.md) | Les jeux d'un joueur, et le consentement à les partager. |
| [Les formes stockées](doc/fr/storage.md) | Les valeurs simples où se gardent un gabarit, un personnage et un CV, et leur vérification. |
| [Points d'extension](doc/fr/extension-points.md) | Ce qu'une application peut remplacer ou ajouter, et ce qui est stable. |
| [Exceptions](doc/fr/exceptions.md) | Les exceptions et leurs messages. |
| [Tests](doc/fr/testing.md) | Les tests, les cibles de fuzzing et le banc. |
| [Référence](doc/fr/reference.md) | Chaque type public, avec son rôle. |

## Démarrage rapide

```sh
composer require tilttek/larp-characters
```

```php
use Tilttek\LarpCharacters\Batch;
use Tilttek\LarpCharacters\Copy;
use Tilttek\LarpCharacters\Field;
use Tilttek\LarpCharacters\HtmlSheets;
use Tilttek\LarpCharacters\Order;
use Tilttek\LarpCharacters\Section;
use Tilttek\LarpCharacters\SheetTemplate;

$template = SheetTemplate::of(
    'passes',
    1,
    Section::of(
        'identity',
        'Identity',
        Field::choice('faction', 'Faction', ['North', 'South'])->required(),
        Field::number('hit-points', 'Hit points', 1, 10)->required(),
    ),
    Section::of('story', 'Story', Field::longText('background', 'Background'), Field::longText('secret', 'Secret')->forTeam()),
);

$aldric = $template->character('aldric', 'Aldric the Grey', 'Marie')
    ->with('faction', 'North')
    ->with('hit-points', 3)
    ->with('secret', 'He sold the pass.');

$batch = Batch::of($template, Copy::Player, $aldric /* , ...the whole cast */)
    ->sortedBy(Order::Name)
    ->groupedBy('faction');

$batch->held();                                   // the incomplete sheets, not printed
$html = new HtmlSheets()->render($batch);         // one page per sheet, without the secret
```

## Prérequis

PHP 8.5 ou plus récent avec `ext-intl` et `ext-mbstring`.

## Contribuer

Les contributions sont les bienvenues sur le monodépôt de PHIL : lisez le [guide de contribution](CONTRIBUTING.md) et
le [code de conduite](CODE_OF_CONDUCT.md), en anglais. Signalez une vulnérabilité en privé, comme l'explique la
[politique de sécurité](SECURITY.md), jamais dans un ticket public.

## Licence

MIT, © Philippe Gamache, doing business as Le Gnome Archiviste; a Tilttek project. Voir [LICENSE](LICENSE).
