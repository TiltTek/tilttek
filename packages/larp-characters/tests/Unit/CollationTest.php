<?php

declare(strict_types=1);

namespace Tilttek\LarpCharacters\Tests\Unit;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tilttek\LarpCharacters\Batch;
use Tilttek\LarpCharacters\Character;
use Tilttek\LarpCharacters\Collation;
use Tilttek\LarpCharacters\Copy;
use Tilttek\LarpCharacters\Exception\InvalidLarpCharacters;
use Tilttek\LarpCharacters\Order;
use Tilttek\LarpCharacters\Sheet;
use Tilttek\LarpCharacters\Tests\Unit\Fixture\Passes;

#[CoversClass(Collation::class)]
final class CollationTest extends TestCase
{
    public function testCaseIsIgnoredAndAccentsKept(): void
    {
        $collation = new Collation('fr-CA');

        self::assertSame('fr-CA', $collation->locale);
        self::assertSame(0, $collation->compare('Élise', 'élise'));
        self::assertSame(-1, $collation->compare('Elise', 'Élise'));
        self::assertSame(-1, $collation->compare('Élise', 'Fabien'));
        self::assertSame(1, $collation->compare('zoé', 'Zoe'));
    }

    public function testAMissingTextComesLast(): void
    {
        $collation = new Collation('und');

        self::assertSame(1, $collation->compare(null, 'a'));
        self::assertSame(-1, $collation->compare('a', null));
        self::assertSame(0, $collation->compare(null, null));
    }

    public function testABatchSortsTheNamesInTheLanguageOfTheGame(): void
    {
        $template = Passes::template();
        $cast = array_map(
            static fn (string $name, int $index): Character => $template->character('c'.$index, $name)->with('faction', 'North')->with('hit-points', 1),
            ['Zoé', 'Émile', 'eric', 'Ève', 'Daniel'],
            range(1, 5),
        );

        $names = static fn (Batch $batch): array => array_map(static fn (Sheet $sheet): string => $sheet->character->name, $batch->sheets());
        $batch = Batch::of($template, Copy::Team, ...$cast)->sortedBy(Order::Name);

        // Byte by byte, "Émile" and "Ève" would come after "Zoé".
        self::assertSame(['Daniel', 'Émile', 'eric', 'Ève', 'Zoé'], $names($batch));
        self::assertSame(['Daniel', 'Émile', 'eric', 'Ève', 'Zoé'], $names($batch->collatedIn('fr-CA')));
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function badLocales(): iterable
    {
        yield 'empty' => [''];
        yield 'one letter' => ['f'];
        yield 'a space' => ['fr CA'];
        yield 'a trailing line' => ["fr\n"];
        yield 'a subtag too long' => ['fr-abcdefghi'];
        yield 'too many subtags' => ['fr-a-b-c-d-e-f-g-h'];
        yield 'a leading digit' => ['1fr'];
    }

    #[DataProvider('badLocales')]
    public function testABadLocaleIsRefused(string $locale): void
    {
        $this->expectException(InvalidLarpCharacters::class);
        $this->expectExceptionMessageIsOrContains('is not a locale such as "fr-CA" or "und".');

        new Collation($locale);
    }

    public function testTheLongestLocaleIsAccepted(): void
    {
        self::assertSame('abcdefgh-a-b-c-d-e-f-12345678', new Collation('abcdefgh-a-b-c-d-e-f-12345678')->locale);
        self::assertSame('fr_CA', new Collation('fr_CA')->locale);
    }
}
