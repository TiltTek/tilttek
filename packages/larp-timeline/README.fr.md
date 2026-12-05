<!-- phil-dev source-sha256=75bf10963e7ece607e29a274033b3a15042c72e58303ffbabe22204d38b6c24f -->
# tilttek/larp-timeline

**Dater les événements du monde d'un GN au jour près ou seulement au siècle, distinguer une fin ouverte d'une fin
inconnue, et révéler chaque entrée à ses joueurs à une heure fixée.**

tilttek/larp-timeline est une bibliothèque PHP simple sur `tilttek/fantasy-calendar`. Elle tient l'histoire du monde
d'un GN — ses guerres, ses règnes et ses trêves, les événements du jeu — datée dans le calendrier inventé du monde, avec
la précision que les organisateurs connaissent, et montre à chaque joueur ce que sa faction, sa guilde ou son
personnage a appris, à partir d'un moment réel.

- **Des dates aussi précises que ce qu'on sait** : un jour, un mois, une année, une décennie ou un siècle, peut-être
  approximatifs, peut-être incertains, écrits dans l'esprit d'EDTF — `1420-03-15`, `142X~`, `14XX?`. Les jours qu'une
  date couvre se lisent dans le calendrier du monde, ses mois bissextiles compris, et la lecture passe au fuzzing.
- **Bornes ouvertes et inconnues distinctes** : une trêve commencée en 1420 et toujours en vigueur a une fin ouverte ;
  un règne de 1412 dont la fin n'est pas connue a une fin inconnue. Dater cette fin plus tard ne change que cette
  entrée, et la forme stockée garde la différence.
- **Sept statuts un jour donné** : pas commencée, peut-être commencée, en cours, peut-être finie, finie, début inconnu,
  fin inconnue.
- **L'ordre du monde, les plages, les intrigues et les personnages** : entrées listées dans l'ordre du monde, trouvées
  par une plage de jours ou par un lien vers une intrigue ou un personnage.
- **Audiences et heures réelles de révélation** : tous, l'équipe, ou les clés d'une faction, d'une guilde, d'un
  personnage ; une révélation fixée en heure murale dans le fuseau de l'événement, une heure sautée refusée, une heure
  vue deux fois prise la première.
- **Une frise en rangées** : les entrées d'une fenêtre placées dans la plus basse rangée libre, leurs bords coupés et
  flous signalés, pour une frise en HTML et CSS maison.
- **Une forme stockée vérifiée** : versionnée, chaque clé vérifiée, le lieu de chaque refus nommé ; passée au fuzzing.
- **Sûr en worker** : valeurs immuables, services sans état, aucun message.

## État

| Partie | État |
|---|---|
| `WorldDate`, `Precision`, `Span` : dates du monde et jours qu'elles couvrent | Implémentés et testés, passés au fuzzing |
| `Bound`, `BoundKind` : bornes connues, inconnues et ouvertes | Implémentés et testés |
| `Entry`, `Link` : événements et périodes, liés aux intrigues et aux personnages | Implémentés et testés |
| `Audience`, `Viewer`, `RevealTime` : qui lit une entrée, et à partir de quand | Implémentés et testés |
| `Timeline`, `Status` : ordre du monde, statuts, plages, liens, ce qu'un lecteur voit | Implémentés et testés |
| `Layout`, `Placement` : rangées d'une frise | Implémentés et testés |
| `TimelineReader` : les révélations selon une horloge | Implémenté et testé |
| `TimelineCodec` : la forme stockée | Implémenté et testé, passé au fuzzing |
| Le bundle : magasin, frise Twig, révélations planifiées | Prévu, dans `larp-timeline-bundle` |

## Documentation

| Document | Ce qu'il couvre |
|---|---|
| [Installation](doc/fr/installation.md) | Prérequis, installation et câblage. |
| [Dates du monde](doc/fr/dates.md) | Précisions, dates approximatives et incertaines, leur texte, les jours qu'elles couvrent, bornes. |
| [La ligne du temps](doc/fr/timeline.md) | Entrées, liens, ordre du monde, statuts, plages. |
| [Révélations](doc/fr/reveals.md) | Audiences, lecteurs, heures de révélation et leur fuseau, le lecteur. |
| [La frise](doc/fr/frieze.md) | Rangées, bords coupés et bords flous. |
| [La forme stockée](doc/fr/storage.md) | Les valeurs simples où se garde une ligne du temps, et leur vérification. |
| [Points d'extension](doc/fr/extension-points.md) | Ce qu'une application peut remplacer ou ajouter, et ce qui est stable. |
| [Exceptions](doc/fr/exceptions.md) | Les exceptions et leurs messages. |
| [Tests](doc/fr/testing.md) | Les tests, les cibles de fuzzing et le banc. |
| [Référence](doc/fr/reference.md) | Chaque type public, avec son rôle. |

## Démarrage rapide

```sh
composer require tilttek/larp-timeline
```

```php
use Tilttek\LarpTimeline\Audience;
use Tilttek\LarpTimeline\Bound;
use Tilttek\LarpTimeline\Entry;
use Tilttek\LarpTimeline\RevealTime;
use Tilttek\LarpTimeline\Timeline;
use Tilttek\LarpTimeline\Viewer;
use Tilttek\LarpTimeline\WorldDate;

$timeline = Timeline::of(
    $calendar,                                                    // a Calendar of tilttek/fantasy-calendar
    Entry::period('truce', 'The truce of the passes', Bound::fromString('1420-03-15'), Bound::open()),
    Entry::period('reign', 'The reign of Aldric', Bound::fromString('1412'), Bound::unknown()),
    Entry::event('pact', 'The secret pact', WorldDate::fromString('142X~'))
        ->withAudience(Audience::keys('faction:north'))
        ->withRevealAt(RevealTime::at('2027-07-17 21:00', 'America/Toronto')),
);

$timeline->statusOn('truce', $calendar->day(1424, 1, 1));         // Status::Ongoing
$timeline->statusOn('reign', $calendar->day(1424, 1, 1));         // Status::EndUnknown
$timeline->seenBy(Viewer::player('faction:north'), $now);         // the pact, once 21:00 has struck
```

## Prérequis

PHP 8.5 ou plus récent avec `ext-mbstring` ; `tilttek/fantasy-calendar` pour le calendrier du monde et `psr/clock`.

## Contribuer

Les contributions sont les bienvenues sur le monodépôt de PHIL : lisez le [guide de contribution](CONTRIBUTING.md) et
le [code de conduite](CODE_OF_CONDUCT.md), en anglais. Signalez une vulnérabilité en privé, comme l'explique la
[politique de sécurité](SECURITY.md), jamais dans un ticket public.

## Licence

MIT, © Philippe Gamache, doing business as Le Gnome Archiviste; a Tilttek project. Voir [LICENSE](LICENSE).
