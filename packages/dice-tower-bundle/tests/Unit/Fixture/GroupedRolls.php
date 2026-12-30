<?php

declare(strict_types=1);

namespace Tilttek\DiceTowerBundle\Tests\Unit\Fixture;

use Tilttek\DiceTowerBundle\Application\RollSummary;

/**
 * The rolls of `groups.json`, read by the tests of the page's script too: the summary of each, and what the page shows
 * of it, which the template and the script must write alike.
 *
 * @phpstan-import-type Instruction from RollSummary
 */
final class GroupedRolls
{
    /**
     * What the journal gives of each roll, and its summary.
     *
     * @return iterable<string, array{string, Instruction}>
     */
    public static function summaries(): iterable
    {
        foreach (self::read() as $example) {
            yield $example['notation'] => [$example['notation'], $example['entry']];
        }
    }

    /**
     * @return iterable<string, array{Instruction, array<string, mixed>}>
     */
    public static function views(): iterable
    {
        foreach (self::read() as $example) {
            yield $example['notation'] => [$example['entry'], $example['view']];
        }
    }

    /**
     * @return iterable<string, array{array<string, mixed>, string}>
     */
    public static function markups(): iterable
    {
        foreach (self::read() as $example) {
            yield $example['notation'] => [$example['view'], $example['html']];
        }
    }

    /**
     * @return list<array{notation: string, entry: Instruction, view: array<string, mixed>, html: string, text: string}>
     */
    private static function read(): array
    {
        /** @var list<array{notation: string, entry: Instruction, view: array<string, mixed>, html: string, text: string}> $examples */
        $examples = json_decode((string) file_get_contents(__DIR__.'/groups.json'), true, 512, \JSON_THROW_ON_ERROR);

        return $examples;
    }
}
