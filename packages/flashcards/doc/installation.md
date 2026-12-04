# Installation

```sh
composer require tilttek/flashcards
```

The package needs PHP 8.5 or later, with the `intl` and `mbstring` extensions. It requires `phil/spaced-repetition`
for the schedules, `tilttek/rpg-systems` for the texts by locale and the sources, `tilttek/rules-lookup` for the rules
and `tilttek/reference-tables` for the tables.

## A first session

```php
use Phil\SpacedRepetition\Rating;
use Tilttek\Flashcards\CardsFromRules;
use Tilttek\Flashcards\CardsFromTables;
use Tilttek\Flashcards\Deck;
use Tilttek\Flashcards\Study;
use Tilttek\RpgSystems\Translations;

$cards = [
    ...new CardsFromRules()->fromSystem($system, category: 'condition'),
    ...new CardsFromTables()->cards($armorTable, answer: 'ac', label: 'name'),
];
$deck = new Deck('basics', Translations::of(['en' => 'The basics']), $cards);

$study = new Study();
$now = new DateTimeImmutable();
$session = $study->session($deck, $scheduleStore->of($learner, 'basics'), $now);

foreach ($session as $item) {
    // Show $item->flashcard->front($locale), then its back; the learner answers.
    $outcome = $study->answer($item, Rating::Good, new DateTimeImmutable());
    $scheduleStore->save($learner, $outcome->card, $outcome->log);
}
```

`$scheduleStore` stands for the application's own storage of schedules: [Studying](studying.md#the-schedules-to-keep)
says what it keeps.
