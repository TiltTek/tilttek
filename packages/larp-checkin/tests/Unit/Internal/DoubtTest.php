<?php

declare(strict_types=1);

namespace Tilttek\LarpCheckin\Tests\Unit\Internal;

use Phil\Checkin\Attendance;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Tilttek\LarpCheckin\Internal\Doubt;

#[CoversClass(Doubt::class)]
final class DoubtTest extends TestCase
{
    public function testTheDoubtOfTheLedgerIsReadWhereItSaysIt(): void
    {
        self::assertTrue(Doubt::about((object) ['inside' => false, 'toVerify' => true]));
        self::assertFalse(Doubt::about((object) ['inside' => true, 'toVerify' => false]));
        self::assertFalse(Doubt::about((object) ['inside' => true]));
        self::assertFalse(Doubt::about(Attendance::none()));
    }
}
