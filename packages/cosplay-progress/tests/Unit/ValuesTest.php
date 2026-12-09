<?php

declare(strict_types=1);

namespace Tilttek\CosplayProgress\Tests\Unit;

use Closure;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tilttek\CosplayProgress\Budget;
use Tilttek\CosplayProgress\Exception\InvalidCosplayProgress;
use Tilttek\CosplayProgress\Expense;
use Tilttek\CosplayProgress\Material;
use Tilttek\CosplayProgress\MaterialUse;
use Tilttek\CosplayProgress\Photo;
use Tilttek\CosplayProgress\Progress;
use Tilttek\CosplayProgress\Target;
use Tilttek\CosplayProgress\Tests\Unit\Fixture\Workshop;

#[CoversClass(Budget::class)]
#[CoversClass(Expense::class)]
#[CoversClass(Material::class)]
#[CoversClass(MaterialUse::class)]
#[CoversClass(Photo::class)]
#[CoversClass(Progress::class)]
#[CoversClass(Target::class)]
final class ValuesTest extends TestCase
{
    public function testAPhotoKeepsItsUploadItsInstantInUtcAndItsCaption(): void
    {
        $photo = new Photo('upload-12', Workshop::at('2027-03-20 17:55'), 'Painted');

        self::assertSame('upload-12', $photo->upload);
        self::assertSame('2027-03-20T21:55:00+00:00', $photo->takenAt->format(\DATE_ATOM));
        self::assertSame('Painted', $photo->caption);
        self::assertNull(new Photo('upload-12', Workshop::at('2027-03-20 17:55'))->caption);
        self::assertSame(str_repeat('u', 255), new Photo(str_repeat('u', 255), Workshop::at('2027-03-20'), str_repeat('c', 200))->upload);
    }

    public function testABudgetKeepsItsCurrencyAndItsAmountPlanned(): void
    {
        $budget = new Budget('CAD', 45_000);

        self::assertSame('CAD', $budget->currency);
        self::assertSame(45_000, $budget->planned);
        self::assertNull(new Budget('EUR')->planned);
        self::assertSame(0, new Budget('EUR', 0)->planned);
        self::assertSame(Budget::MAX_AMOUNT, new Budget('EUR', 10_000_000_000)->planned);
    }

    public function testAnExpenseKeepsItsValues(): void
    {
        $expense = new Expense('x1', 'EVA foam', 3_999, Workshop::at('2027-03-01 10:00'), 'bow');

        self::assertSame('x1', $expense->id);
        self::assertSame('EVA foam', $expense->label);
        self::assertSame(3_999, $expense->amount);
        self::assertSame('2027-03-01T15:00:00+00:00', $expense->spentAt->format(\DATE_ATOM));
        self::assertSame('bow', $expense->step);
        self::assertNull(new Expense('x1', 'EVA foam', 1, Workshop::at('2027-03-01'))->step);
        self::assertSame(10_000_000_000, new Expense('x1', str_repeat('l', 200), 10_000_000_000, Workshop::at('2027-03-01'))->amount);
    }

    public function testATargetKeepsItsConventionAndItsDeadlineInUtc(): void
    {
        $target = Workshop::target();

        self::assertSame('otakuthon-2027', $target->convention);
        self::assertSame('Otakuthon 2027', $target->name);
        self::assertSame('2027-08-06T14:00:00+00:00', $target->deadline->format(\DATE_ATOM));
        self::assertSame(str_repeat('n', 200), new Target('c', str_repeat('n', 200), Workshop::at('2027-08-06'))->name);
    }

    public function testTheDaysLeftAreWholeDaysRoundedDown(): void
    {
        $target = Workshop::target();

        self::assertSame(0, $target->daysLeft(Workshop::at('2027-08-06 10:00')));
        self::assertSame(0, $target->daysLeft(Workshop::at('2027-08-06 09:59:59')));
        self::assertSame(1, $target->daysLeft(Workshop::at('2027-08-05 10:00')));
        self::assertSame(1, $target->daysLeft(Workshop::at('2027-08-04 10:00:01')));
        self::assertSame(2, $target->daysLeft(Workshop::at('2027-08-04 10:00')));
        self::assertSame(-1, $target->daysLeft(Workshop::at('2027-08-06 10:00:01')));
        self::assertSame(-2, $target->daysLeft(Workshop::at('2027-08-07 10:00:01')));
    }

    public function testAMaterialKeepsItsValues(): void
    {
        $material = new Material('eva-10mm', 'EVA foam 10 mm', 'sheet', 3);
        $more = $material->withQuantity(Material::MAX_QUANTITY);

        self::assertSame('eva-10mm', $material->id);
        self::assertSame('EVA foam 10 mm', $material->name);
        self::assertSame('sheet', $material->unit);
        self::assertSame(3, $material->quantity);
        self::assertSame(1_000_000_000, $more->quantity);
        self::assertSame('eva-10mm', $more->id);
        self::assertSame('EVA foam 10 mm', $more->name);
        self::assertSame('sheet', $more->unit);
        self::assertSame(0, new Material('m', str_repeat('n', 200), str_repeat('u', 20))->quantity);
    }

    public function testAUseOfMaterialKeepsItsValues(): void
    {
        $use = new MaterialUse('eva-10mm', 'bow', 2);

        self::assertSame('eva-10mm', $use->material);
        self::assertSame('bow', $use->step);
        self::assertSame(2, $use->quantity);
        self::assertSame(1, new MaterialUse('m', 's', 1)->quantity);
        self::assertSame(1_000_000_000, new MaterialUse('m', 's', 1_000_000_000)->quantity);
    }

    public function testProgressIsTheShareOfTheStepsDoneRoundedDown(): void
    {
        self::assertSame(0, new Progress(0, 0, 0)->percent());
        self::assertSame(33, new Progress(1, 1, 3)->percent());
        self::assertSame(66, new Progress(2, 0, 3)->percent());
        self::assertSame(99, new Progress(199, 0, 200)->percent());
        self::assertSame(100, new Progress(3, 0, 3)->percent());
        self::assertFalse(new Progress(0, 0, 0)->isComplete());
        self::assertFalse(new Progress(2, 1, 3)->isComplete());
        self::assertTrue(new Progress(3, 0, 3)->isComplete());
        self::assertTrue(new Progress(1, 0, 1)->isComplete());
        self::assertSame(1, new Progress(2, 1, 3)->inProgress);
    }

    /**
     * @return iterable<string, array{Closure(): mixed, string}>
     */
    public static function refusals(): iterable
    {
        $at = Workshop::at('2027-03-01');

        yield 'a photo without upload' => [static fn (): Photo => new Photo(' ', $at), 'The upload of a photo is one line of 1 to 255 characters, not blank.'];
        yield 'a photo of a too long upload' => [static fn (): Photo => new Photo(str_repeat('u', 256), $at), 'The upload of a photo is one line of 1 to 255 characters, not blank.'];
        yield 'a photo of a too long caption' => [static fn (): Photo => new Photo('u', $at, str_repeat('c', 201)), 'The caption of a photo is one line of 1 to 200 characters, not blank.'];
        yield 'a currency in small letters' => [static fn (): Budget => new Budget('cad'), 'A currency is three capital letters, as CAD; "cad" is not.'];
        yield 'a currency of two letters' => [static fn (): Budget => new Budget('CA'), 'A currency is three capital letters, as CAD; "CA" is not.'];
        yield 'a currency of four letters' => [static fn (): Budget => new Budget('CADX'), 'A currency is three capital letters, as CAD; "CADX" is not.'];
        yield 'a currency and a line break' => [static fn (): Budget => new Budget("CAD\n"), "A currency is three capital letters, as CAD; \"CAD\n\" is not."];
        yield 'a negative amount planned' => [static fn (): Budget => new Budget('CAD', -1), 'The amount planned is 0 to 10000000000 in the minor unit of the currency.'];
        yield 'a too large amount planned' => [static fn (): Budget => new Budget('CAD', 10_000_000_001), 'The amount planned is 0 to 10000000000 in the minor unit of the currency.'];
        yield 'an expense of nothing' => [static fn (): Expense => new Expense('x1', 'Foam', 0, $at), 'Expense "x1" is 1 to 10000000000 in the minor unit of the currency.'];
        yield 'a too large expense' => [static fn (): Expense => new Expense('x1', 'Foam', 10_000_000_001, $at), 'Expense "x1" is 1 to 10000000000 in the minor unit of the currency.'];
        yield 'an expense of a too long label' => [static fn (): Expense => new Expense('x1', str_repeat('l', 201), 1, $at), 'The label of an expense is one line of 1 to 200 characters, not blank.'];
        yield 'an expense of a bad identifier' => [static fn (): Expense => new Expense('-x', 'Foam', 1, $at), 'An expense identifier is 1 to 64 ASCII letters, digits, ".", "_" or "-", from a letter or a digit; "-x" is not.'];
        yield 'an expense to a bad step' => [static fn (): Expense => new Expense('x1', 'Foam', 1, $at, '-s'), 'A step identifier is 1 to 64 ASCII letters, digits, ".", "_" or "-", from a letter or a digit; "-s" is not.'];
        yield 'a target of a bad convention' => [static fn (): Target => new Target('-c', 'C', $at), 'A convention identifier is 1 to 64 ASCII letters, digits, ".", "_" or "-", from a letter or a digit; "-c" is not.'];
        yield 'a target of a too long name' => [static fn (): Target => new Target('c', str_repeat('n', 201), $at), 'The name of a convention is one line of 1 to 200 characters, not blank.'];
        yield 'a material of a bad identifier' => [static fn (): Material => new Material('-m', 'M', 'g'), 'A material identifier is 1 to 64 ASCII letters, digits, ".", "_" or "-", from a letter or a digit; "-m" is not.'];
        yield 'a material of a too long name' => [static fn (): Material => new Material('m', str_repeat('n', 201), 'g'), 'The name of a material is one line of 1 to 200 characters, not blank.'];
        yield 'a material of a too long unit' => [static fn (): Material => new Material('m', 'M', str_repeat('u', 21)), 'The unit of a material is one line of 1 to 20 characters, not blank.'];
        yield 'a material of a negative quantity' => [static fn (): Material => new Material('m', 'M', 'g', -1), 'Material "m" holds 0 to 1000000000 g.'];
        yield 'a material of a too large quantity' => [static fn (): Material => new Material('m', 'M', 'g', 1_000_000_001), 'Material "m" holds 0 to 1000000000 g.'];
        yield 'a material given a too large quantity' => [static fn (): Material => new Material('m', 'M', 'g')->withQuantity(1_000_000_001), 'Material "m" holds 0 to 1000000000 g.'];
        yield 'a use of no material' => [static fn (): MaterialUse => new MaterialUse('m', 's', 0), 'A use of material "m" takes 1 to 1000000000 units.'];
        yield 'a use of too much material' => [static fn (): MaterialUse => new MaterialUse('m', 's', 1_000_000_001), 'A use of material "m" takes 1 to 1000000000 units.'];
        yield 'a use of a bad material' => [static fn (): MaterialUse => new MaterialUse('-m', 's', 1), 'A material identifier is 1 to 64 ASCII letters, digits, ".", "_" or "-", from a letter or a digit; "-m" is not.'];
        yield 'a use in a bad step' => [static fn (): MaterialUse => new MaterialUse('m', '-s', 1), 'A step identifier is 1 to 64 ASCII letters, digits, ".", "_" or "-", from a letter or a digit; "-s" is not.'];
    }

    /**
     * @param Closure(): mixed $build
     */
    #[DataProvider('refusals')]
    public function testAValueOutOfItsShapeIsRefused(Closure $build, string $message): void
    {
        $this->expectException(InvalidCosplayProgress::class);
        $this->expectExceptionMessageIsOrContains($message);

        $build();
    }
}
