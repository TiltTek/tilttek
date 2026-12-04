<?php

declare(strict_types=1);

namespace Tilttek\Flashcards;

use Tilttek\Flashcards\Exception\InvalidFlashcard;
use Tilttek\ReferenceTables\Cell;
use Tilttek\ReferenceTables\ColumnKind;
use Tilttek\ReferenceTables\Range;
use Tilttek\ReferenceTables\ReferenceTable;
use Tilttek\ReferenceTables\Row;
use Tilttek\RpgSystems\Exception\InvalidRecord;
use Tilttek\RpgSystems\Translations;

/**
 * Cards drawn from a reference table of `tilttek/reference-tables`, one a row: the table's name and the row on the
 * front — `Armor — Plate` —, the cell of one column on the back — `18` —, the table's source, system, category and
 * page kept. The row is named by the cell of a label column when one is given, by its key or its range otherwise. A
 * row without a cell in the column asked, or without a label, gives no card. Keeps nothing between two calls.
 */
final readonly class CardsFromTables
{
    /** What begins the identifier of a card drawn from a table. */
    public const string PREFIX = 'table/';

    /** What joins the table's name and the row's label on the front. */
    public const string SEPARATOR = ' — ';

    /**
     * @param string  $answer the key of the column whose cell the back shows
     * @param ?string $label  the key of the column whose cell names the row, another than `$answer`
     *
     * @return list<Flashcard> in the order of the rows, the reverse card right after its forward card
     *
     * @throws InvalidFlashcard when a column is unknown, or the label column is the answer column
     */
    public function cards(ReferenceTable $table, string $answer, ?string $label = null, Direction $direction = Direction::Forward): array
    {
        if (!$table->hasColumn($answer)) {
            throw InvalidFlashcard::because(\sprintf('The table "%s" has no column "%s".', $table->key, $answer));
        }

        if (null !== $label && (!$table->hasColumn($label) || $label === $answer)) {
            throw InvalidFlashcard::because(\sprintf('The label column "%s" of the table "%s" must be one of its columns, other than "%s".', $label, $table->key, $answer));
        }

        $locales = $table->names->locales();
        $cards = [];

        foreach ($table->rows as $row) {
            $back = $row->cells[$answer] ?? null;
            $named = null === $label ? null : $row->cells[$label] ?? null;

            if (!$back instanceof Cell || (null !== $label && !$named instanceof Cell)) {
                continue;
            }

            $name = $named instanceof Cell ? $this->cellTexts($named, $locales) : $this->rowLabel($row, $locales);

            $card = new Flashcard(
                self::PREFIX.($table->system ?? '-').'/'.$table->key.'/'.$this->rowReference($row).'/'.$answer,
                CardKind::TableRow,
                $this->front($table, $name),
                $this->cellTexts($back, $locales),
                $table->provenance,
                $table->category,
                $table->system,
                $table->page,
            );

            if ($direction->includesForward()) {
                $cards[] = $card;
            }

            if ($direction->includesReverse()) {
                $cards[] = $card->reversed();
            }
        }

        return $cards;
    }

    /**
     * @param list<string> $locales
     */
    private function rowLabel(Row $row, array $locales): Translations
    {
        return Translations::of(array_fill_keys($locales, $row->label()));
    }

    /**
     * The texts of a cell by locale: those of a text cell, the number or the notation in the table's locales otherwise.
     *
     * @param list<string> $locales
     */
    private function cellTexts(Cell $cell, array $locales): Translations
    {
        return ColumnKind::Text === $cell->kind ? $cell->translations() : Translations::of(array_fill_keys($locales, $cell->display()));
    }

    private function front(ReferenceTable $table, Translations $name): Translations
    {
        $texts = [];

        foreach ([...$table->names->locales(), ...$name->locales()] as $locale) {
            $texts[$locale] = $table->names->in($locale).self::SEPARATOR.$name->in($locale);
        }

        try {
            return Translations::of($texts, \sprintf('The front of a card of the table "%s"', $table->key));
        } catch (InvalidRecord $invalidRecord) {
            throw InvalidFlashcard::because($invalidRecord->getMessage(), $invalidRecord);
        }
    }

    private function rowReference(Row $row): string
    {
        return $row->range instanceof Range ? $row->range->min.'..'.$row->range->max : (string) $row->key;
    }
}
