<?php

declare(strict_types=1);

namespace Tilttek\ReadingQuests;

use Tilttek\Quests\Exception\InvalidQuest;
use Tilttek\Quests\Scope;
use Tilttek\Quests\Step;
use Tilttek\Quests\StepMeasure;
use Tilttek\ReadingQuests\Exception\InvalidReadingQuest;

/**
 * The steps of a reading quest of `tilttek/quests`, on the verbs the library records: open a book, finish books,
 * read an amount — each among the books whose facts match, such as a genre or where the author comes from.
 */
final class ReadingSteps
{
    private function __construct()
    {
    }

    /**
     * Open a book: the first position recorded in a reading.
     *
     * @param array<string, bool|int|string> $facts the facts the book must hold, compared strictly
     *
     * @throws InvalidReadingQuest when the facts are out of shape
     * @throws InvalidQuest        when the code or the target is out of the shape of a step
     */
    public static function start(string $code, array $facts = []): Step
    {
        return new Step($code, self::scope(ReadingVerbs::STARTED, $facts, $code));
    }

    /**
     * Finish `$books` books, a book read again counting again.
     *
     * @param array<string, bool|int|string> $facts the facts each book must hold, compared strictly
     *
     * @throws InvalidReadingQuest when the facts are out of shape
     * @throws InvalidQuest        when the code or the target is out of the shape of a step
     */
    public static function finish(string $code, int $books = 1, array $facts = []): Step
    {
        return new Step($code, self::scope(ReadingVerbs::FINISHED, $facts, $code), $books);
    }

    /**
     * Read `$amount` pages or minutes, in any number of books; only the activities of the same unit count.
     *
     * @param array<string, bool|int|string> $facts the facts each book must hold, compared strictly
     *
     * @throws InvalidReadingQuest when the facts are out of shape
     * @throws InvalidQuest        when the code or the target is out of the shape of a step
     */
    public static function read(string $code, int $amount, ReadingUnit $unit, array $facts = []): Step
    {
        Book::checkFacts($facts, \sprintf('The step "%s"', $code));

        return new Step($code, new Scope([ReadingVerbs::READ], [...$facts, Book::UNIT_FACT => $unit->value]), $amount, StepMeasure::Total);
    }

    /**
     * @param array<string, bool|int|string> $facts
     */
    private static function scope(string $verb, array $facts, string $code): Scope
    {
        Book::checkFacts($facts, \sprintf('The step "%s"', $code));

        return new Scope([$verb], $facts);
    }
}
