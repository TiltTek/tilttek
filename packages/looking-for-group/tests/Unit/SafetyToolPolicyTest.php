<?php

declare(strict_types=1);

namespace Tilttek\LookingForGroup\Tests\Unit;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\DoesNotPerformAssertions;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;
use Tilttek\LookingForGroup\Exception\SafetyToolRequired;
use Tilttek\LookingForGroup\PostKind;
use Tilttek\LookingForGroup\SafetyToolPolicy;
use Tilttek\LookingForGroup\Seats;
use Tilttek\LookingForGroup\TableDetails;
use Tilttek\LookingForGroup\Values;
use Tilttek\TableSafety\SafetyTool;

#[CoversClass(SafetyToolPolicy::class)]
#[CoversClass(SafetyToolRequired::class)]
#[UsesClass(TableDetails::class)]
#[UsesClass(Values::class)]
#[UsesClass(Seats::class)]
#[UsesClass(PostKind::class)]
final class SafetyToolPolicyTest extends TestCase
{
    /**
     * @return iterable<string, array{SafetyToolPolicy, PostKind, list<SafetyTool>, bool}>
     */
    public static function suggestions(): iterable
    {
        yield 'optional, a table without a tool' => [SafetyToolPolicy::Optional, PostKind::Table, [], false];
        yield 'recommended, a table without a tool' => [SafetyToolPolicy::Recommended, PostKind::Table, [], true];
        yield 'required, a table without a tool' => [SafetyToolPolicy::Required, PostKind::Table, [], true];
        yield 'recommended, a table with a tool' => [SafetyToolPolicy::Recommended, PostKind::Table, [SafetyTool::XCard], false];
        yield 'recommended, players without a tool' => [SafetyToolPolicy::Recommended, PostKind::Players, [], false];
    }

    /**
     * @param list<SafetyTool> $tools
     */
    #[DataProvider('suggestions')]
    public function testThePolicySuggestsAToolToTablesThatNameNone(SafetyToolPolicy $policy, PostKind $kind, array $tools, bool $suggested): void
    {
        self::assertSame($suggested, $policy->suggests(new TableDetails($kind, ['fate-core'], ['fr'], Seats::of(2), safetyTools: $tools)));
    }

    public function testARequiredToolRefusesATableThatNamesNone(): void
    {
        $this->expectException(SafetyToolRequired::class);
        $this->expectExceptionMessageIsOrContains('This site asks every table to name at least one safety tool.');

        SafetyToolPolicy::Required->expect(new TableDetails(PostKind::Table, ['fate-core'], ['fr'], Seats::of(2)));
    }

    #[DoesNotPerformAssertions]
    public function testARequiredToolAdmitsATableThatNamesOneAndPlayers(): void
    {
        SafetyToolPolicy::Required->expect(new TableDetails(PostKind::Table, ['fate-core'], ['fr'], Seats::of(2), safetyTools: [SafetyTool::XCard]));
        SafetyToolPolicy::Required->expect(new TableDetails(PostKind::Players, ['fate-core'], ['fr'], Seats::of(2)));

        SafetyToolPolicy::Recommended->expect(new TableDetails(PostKind::Table, ['fate-core'], ['fr'], Seats::of(2)));
    }
}
