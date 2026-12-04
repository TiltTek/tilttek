<?php

declare(strict_types=1);

namespace Tilttek\Flashcards\Tests\Unit\Fixture;

use Tilttek\Flashcards\CardKind;
use Tilttek\Flashcards\Flashcard;
use Tilttek\ReferenceTables\Cell;
use Tilttek\ReferenceTables\Column;
use Tilttek\ReferenceTables\ColumnKind;
use Tilttek\ReferenceTables\Lookup;
use Tilttek\ReferenceTables\Range;
use Tilttek\ReferenceTables\ReferenceTable;
use Tilttek\ReferenceTables\Row;
use Tilttek\RpgSystems\Attribute;
use Tilttek\RpgSystems\DiceExpression;
use Tilttek\RpgSystems\GameSystem;
use Tilttek\RpgSystems\Licence;
use Tilttek\RpgSystems\Provenance;
use Tilttek\RpgSystems\Term;
use Tilttek\RpgSystems\Translations;

/**
 * The material the tests draw cards from, built in code.
 */
final class Material
{
    public static function source(string $title = 'Lanterns'): Provenance
    {
        return new Provenance($title, Licence::Owned);
    }

    public static function text(string $en, ?string $fr = null): Translations
    {
        return Translations::of(null === $fr ? ['en' => $en] : ['en' => $en, 'fr' => $fr]);
    }

    public static function card(string $id = 'custom/prone', string $front = 'Prone', string $back = 'Lying on the ground.', ?string $category = null, ?Provenance $source = null): Flashcard
    {
        return new Flashcard($id, CardKind::Custom, self::text($front), self::text($back), $source ?? self::source(), $category);
    }

    public static function system(): GameSystem
    {
        return new GameSystem(
            'lanterns',
            self::text('Lanterns'),
            self::source(),
            '1.0',
            attributes: [new Attribute('strength', self::text('Strength', 'Force'), self::source(), descriptions: self::text('Raw power.', 'Puissance brute.'))],
            dice: [new DiceExpression('check', '1d20', self::text('Check', 'Test'), self::source())],
            terms: [
                new Term('condition.prone', self::text('Prone', 'À terre'), self::source(), 'condition', self::text('Lying on the ground.', 'Allongé au sol.')),
                new Term('condition.blinded', self::text('Blinded'), self::source(), 'condition', self::text('Cannot see.')),
                new Term('skill.stealth', self::text('Stealth'), self::source(), 'skill', self::text('Moving unseen.')),
                new Term('trait.bare', self::text('Bare'), self::source(), 'trait'),
            ],
        );
    }

    /**
     * A table of armours looked up by key: a name column in two languages, a number column and a text column only one
     * row fills; the shield row has no name.
     */
    public static function armor(?string $system = 'lanterns'): ReferenceTable
    {
        return new ReferenceTable(
            'armor',
            self::text('Armor', 'Armure'),
            self::source('Armory'),
            [
                new Column('name', self::text('Name')),
                new Column('ac', self::text('Armor class'), ColumnKind::Number),
                new Column('note', self::text('Note')),
            ],
            Lookup::Key,
            [
                Row::keyed('padded', ['name' => Cell::text(self::text('Padded', 'Matelassée')), 'ac' => Cell::number(11), 'note' => Cell::text(self::text('Noisy', 'Bruyante'))]),
                Row::keyed('plate', ['name' => Cell::text(self::text('Plate')), 'ac' => Cell::number(18)]),
                Row::keyed('shield', ['ac' => Cell::number(2)]),
            ],
            system: $system,
            category: 'equipment',
            page: 'p. 145',
        );
    }

    /**
     * A table of reactions looked up by range, rolled on 2d6, with a dice column only the first row fills.
     */
    public static function reaction(): ReferenceTable
    {
        return new ReferenceTable(
            'reaction',
            self::text('Reaction'),
            self::source(),
            [new Column('result', self::text('Result')), new Column('dice', self::text('Appearing'), ColumnKind::Dice)],
            Lookup::Range,
            [
                Row::ranged(new Range(2, 5), ['result' => Cell::text(self::text('Hostile', 'Hostile')), 'dice' => Cell::dice('d4+1')]),
                Row::ranged(new Range(6, 12), ['result' => Cell::text(self::text('Friendly'))]),
            ],
            '2d6',
        );
    }
}
