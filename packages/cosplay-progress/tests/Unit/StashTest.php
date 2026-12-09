<?php

declare(strict_types=1);

namespace Tilttek\CosplayProgress\Tests\Unit;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Tilttek\CosplayProgress\Exception\InvalidCosplayProgress;
use Tilttek\CosplayProgress\Exception\ProgressRefused;
use Tilttek\CosplayProgress\Exception\UnknownItem;
use Tilttek\CosplayProgress\Material;
use Tilttek\CosplayProgress\Stash;
use Tilttek\CosplayProgress\Tests\Unit\Fixture\Workshop;

#[CoversClass(Stash::class)]
final class StashTest extends TestCase
{
    public function testAStashHoldsTheMaterialsOfItsOwner(): void
    {
        $stash = Workshop::stash();

        self::assertSame('u-201', $stash->owner);
        self::assertSame(['eva-10mm', 'worbla'], array_map(static fn (Material $material): string => $material->id, $stash->materials));
        self::assertSame(1, $stash->material('worbla')->quantity);
        self::assertSame([], new Stash('u-201')->materials);
    }

    public function testAMaterialNotHeldIsUnknown(): void
    {
        $this->expectException(UnknownItem::class);
        $this->expectExceptionMessageIsOrContains('The stash of "u-201" holds no material "thread".');

        Workshop::stash()->material('thread');
    }

    public function testAMaterialIsAddedAfterTheOthers(): void
    {
        $stash = Workshop::stash()->add(new Material('thread', 'Thread', 'm', 100));

        self::assertSame(['eva-10mm', 'worbla', 'thread'], array_map(static fn (Material $material): string => $material->id, $stash->materials));
        self::assertSame('u-201', $stash->owner);
        self::assertCount(2, Workshop::stash()->materials);
    }

    public function testAMaterialIsNotAddedTwice(): void
    {
        $this->expectException(ProgressRefused::class);
        $this->expectExceptionMessageIsOrContains('The stash of "u-201" already holds the material "worbla".');

        Workshop::stash()->add(new Material('worbla', 'Worbla', 'sheet'));
    }

    public function testRestockingAddsToOneMaterialAndKeepsTheOthers(): void
    {
        $stash = Workshop::stash()->restock('worbla', 2);

        self::assertSame(3, $stash->material('worbla')->quantity);
        self::assertSame(3, $stash->material('eva-10mm')->quantity);
        self::assertSame(['eva-10mm', 'worbla'], array_map(static fn (Material $material): string => $material->id, $stash->materials));
        self::assertSame('u-201', $stash->owner);
        self::assertSame(2, Workshop::stash()->restock('worbla', 1)->material('worbla')->quantity);
    }

    public function testTakingRemovesFromOneMaterialAndKeepsTheOthers(): void
    {
        $stash = Workshop::stash()->take('eva-10mm', 2);

        self::assertSame(1, $stash->material('eva-10mm')->quantity);
        self::assertSame(1, $stash->material('worbla')->quantity);
        self::assertSame(['eva-10mm', 'worbla'], array_map(static fn (Material $material): string => $material->id, $stash->materials));
        self::assertSame(0, Workshop::stash()->take('eva-10mm', 3)->material('eva-10mm')->quantity);
        self::assertSame(2, Workshop::stash()->take('eva-10mm', 1)->material('eva-10mm')->quantity);
    }

    public function testMoreThanTheStashHoldsIsNotTaken(): void
    {
        $this->expectException(ProgressRefused::class);
        $this->expectExceptionMessageIsOrContains('The stash of "u-201" holds 3 sheet of "eva-10mm", not 4.');

        Workshop::stash()->take('eva-10mm', 4);
    }

    public function testNothingIsTaken(): void
    {
        $this->expectException(InvalidCosplayProgress::class);
        $this->expectExceptionMessageIsOrContains('A quantity restocked or taken is at least 1, not 0.');

        Workshop::stash()->take('eva-10mm', 0);
    }

    public function testNothingIsRestocked(): void
    {
        $this->expectException(InvalidCosplayProgress::class);
        $this->expectExceptionMessageIsOrContains('A quantity restocked or taken is at least 1, not -1.');

        Workshop::stash()->restock('eva-10mm', -1);
    }

    public function testAMaterialIsNotRestockedPastItsBound(): void
    {
        $this->expectException(InvalidCosplayProgress::class);
        $this->expectExceptionMessageIsOrContains('Material "eva-10mm" holds 0 to 1000000000 sheet.');

        Workshop::stash()->restock('eva-10mm', Material::MAX_QUANTITY - 2);
    }

    public function testAMaterialNotHeldIsNeitherRestockedNorTaken(): void
    {
        $this->expectException(UnknownItem::class);

        Workshop::stash()->take('thread', 1);
    }

    public function testAMaterialNotHeldIsNotRestocked(): void
    {
        $this->expectException(UnknownItem::class);

        Workshop::stash()->restock('thread', 1);
    }

    public function testAStashHoldsAThousandMaterialsAtMost(): void
    {
        $materials = array_map(static fn (int $i): Material => new Material('m'.$i, 'M', 'g'), range(1, 1_000));
        $stash = new Stash('u-201', $materials);

        self::assertCount(1_000, $stash->materials);

        $this->expectException(InvalidCosplayProgress::class);
        $this->expectExceptionMessageIsOrContains('The stash of "u-201" holds 1000 materials at most.');

        $stash->add(new Material('m0', 'M', 'g'));
    }

    public function testAStashHoldsEachMaterialOnce(): void
    {
        $this->expectException(InvalidCosplayProgress::class);
        $this->expectExceptionMessageIsOrContains('The stash of "u-201" holds the material "m" twice.');

        new Stash('u-201', [new Material('m', 'M', 'g'), new Material('n', 'N', 'g'), new Material('m', 'M', 'g')]);
    }

    public function testAStashOfABadOwnerIsRefused(): void
    {
        $this->expectException(InvalidCosplayProgress::class);
        $this->expectExceptionMessageIsOrContains('A member identifier is 1 to 64 ASCII letters');

        new Stash('-u');
    }
}
