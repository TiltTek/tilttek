<?php

declare(strict_types=1);

namespace Tilttek\DiceTowerBundle\Tests\Unit\Domain;

use Doctrine\ORM\Mapping\Column;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use ReflectionProperty;
use Tilttek\DiceTowerBundle\Domain\Model\TowerCursor;
use Tilttek\DiceTowerBundle\Domain\Model\TowerDrop;
use Tilttek\DiceTowerBundle\Tests\Unit\Fixture\Tower;

#[CoversClass(TowerCursor::class)]
final class TowerCursorTest extends TestCase
{
    public function testTheCursorAdvancesItsPositionAndItsGenerationApart(): void
    {
        $cursor = TowerCursor::of(Tower::table());
        $advanced = $cursor->advanced()->advanced();
        $renewed = $advanced->renewed();

        self::assertSame([0, 0], [$cursor->lastPosition(), $cursor->generation()]);
        self::assertSame([2, 0], [$advanced->lastPosition(), $advanced->generation()]);
        self::assertSame([2, 1], [$renewed->lastPosition(), $renewed->generation()]);
        $kept = TowerCursor::of(Tower::table(), 3, 2)->advanced()->renewed();
        self::assertSame([4, 3], [$kept->lastPosition(), $kept->generation()]);

        // A table's reference is kept as long as in the drops.
        $column = static fn (string $class): mixed => new ReflectionProperty($class, 'table')->getAttributes(Column::class)[0]->newInstance()->length;

        self::assertSame(320, $column(TowerCursor::class));
        self::assertSame($column(TowerDrop::class), $column(TowerCursor::class));
    }
}
