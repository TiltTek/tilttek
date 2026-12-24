<?php

declare(strict_types=1);

namespace Tilttek\Generator\Tests\Unit\Import;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Tilttek\Generator\Exception\InvalidDefinition;
use Tilttek\Generator\Import\Budget;

#[CoversClass(Budget::class)]
final class BudgetTest extends TestCase
{
    public function testTheWholeBudgetMayBeSpent(): void
    {
        $budget = new Budget(5, 'too much');
        $budget->spend(2, 'here');
        self::assertSame('abc', $budget->write('abc', 'here'));
        $budget->spend(0, 'here');

        $this->expectExceptionObject(InvalidDefinition::at('there', 'too much'));

        $budget->spend(1, 'there');
    }

    public function testATextTooLongIsRefused(): void
    {
        $this->expectExceptionObject(InvalidDefinition::at('there', 'too much'));

        new Budget(2, 'too much')->write('abc', 'there');
    }
}
