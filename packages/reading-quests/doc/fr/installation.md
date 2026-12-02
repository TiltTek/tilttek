<!-- phil-dev source-sha256=84e4edcc689a1b6f85be08f02d33a6f6595a7741913cd178499bcc66e26889ff -->
# Installation

```sh
composer require tilttek/reading-quests
```

Le paquet exige PHP 8.5 ou une version plus récente, avec l'extension `mbstring` dont `phil/reading-progress` se sert
pour lire le texte. Il dépend de `phil/reading-progress`, qui mesure jusqu'où un lecteur est allé ; de
`tilttek/activity`, le journal où il consigne la lecture ; de `tilttek/quests`, dont il construit les étapes ; de
`phil/resource`, la référence d'un lecteur et d'un livre ; et de `psr/clock`, l'horloge sur laquelle un objectif annuel
se lit.

## Une première quête de lecture

```php
use Symfony\Component\Clock\NativeClock;
use Tilttek\Activity\Journal;
use Tilttek\Activity\Log\InMemoryActivityLog;
use Tilttek\ReadingQuests\InMemoryBookShelf;
use Tilttek\ReadingQuests\ReadingActivities;
use Tilttek\ReadingQuests\ReadingMeasure;
use Tilttek\ReadingQuests\ReadingRecorder;

$journal = new Journal(new InMemoryActivityLog(), new NativeClock());
$shelf = InMemoryBookShelf::fromArray([
    'core-rulebook' => ['pages' => 320, 'facts' => ['system' => 'dnd5e', 'supplement' => false]],
]);
$recorder = new ReadingRecorder($journal, $shelf, new ReadingActivities(ReadingMeasure::pages()));

$result = $recorder->record($before, $document, 'member:44', $position, $clock->now());
$row->progress = $result->update->progress->toString();
```

L'application garde les documents, les progressions stockées et les objectifs ; la bibliothèque ne garde rien. Les
quêtes lisent le journal par `tilttek/quests`, comme le montre [Quêtes](quests.md).
