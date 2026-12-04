<!-- phil-dev source-sha256=39bc6e626179f19a2928992779cb64e5f92c8f0629b539d1c3d630be2267cd49 -->
# Installation

```sh
composer require tilttek/flashcards
```

Le paquet exige PHP 8.5 ou une version plus récente, avec les extensions `intl` et `mbstring`. Il exige
`phil/spaced-repetition` pour les horaires, `tilttek/rpg-systems` pour les textes par locale et les sources,
`tilttek/rules-lookup` pour les règles et `tilttek/reference-tables` pour les tables.

## Une première session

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

`$scheduleStore` représente le stockage des horaires propre à l'application : [Étude](studying.md#les-horaires-à-garder)
dit ce qu'il garde.
