<?php

declare(strict_types=1);

namespace Tilttek\Sets\Tests\Unit;

use Closure;
use Phil\Resource\ResourceReference;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tilttek\Sets\Evaluation;
use Tilttek\Sets\Exception\DefinitionConflict;
use Tilttek\Sets\Exception\InvalidSet;
use Tilttek\Sets\Holdings;
use Tilttek\Sets\SetDefinition;
use Tilttek\Sets\Sets;
use Tilttek\Sets\Store\InMemoryCompletionStore;
use Tilttek\Sets\Store\InMemoryDefinitionStore;
use Tilttek\Sets\Tier;

#[CoversClass(SetDefinition::class)]
#[CoversClass(Evaluation::class)]
#[CoversClass(Sets::class)]
final class RetiredMemberTest extends TestCase
{
    public function testARetiredMemberIsShownToItsHolderAndRequiredOfNoOne(): void
    {
        $set = new SetDefinition('dice', 2, ['d4', 'd6', 'd8', 'd10'], retired: ['d8', 'd4']);

        $holder = $set->evaluate(Holdings::of(['d4', 'd6']));
        self::assertSame([['d6'], ['d10'], ['d4']], [$holder->owned, $holder->missing, $holder->retiredOwned]);
        self::assertSame([1, 2, 50], [$holder->ownedCount(), $holder->total(), $holder->percent()]);
        self::assertFalse($holder->isComplete());

        $other = $set->evaluate(Holdings::of(['d6', 'd10']));
        self::assertSame([[], []], [$other->missing, $other->retiredOwned]);
        self::assertTrue($other->isComplete());
        self::assertSame(100, $other->percent());

        $both = $set->evaluate(Holdings::withLevels(['d8' => 3, 'd4' => 1]));
        self::assertSame(['d4', 'd8'], $both->retiredOwned);
        self::assertSame(['d8'], $set->evaluate(Holdings::of(['d8']))->retiredOwned);
        self::assertSame(0, $both->percent());
        self::assertSame([['d4', 'd8'], 2], [$set->retired, $set->requiredCount()]);
    }

    public function testATierCountsTheMembersStillRequired(): void
    {
        $set = new SetDefinition('dice', 1, ['d4', 'd6', 'd8'], [new Tier('one', required: 1), new Tier('all'), new Tier('shiny', level: 2)], retired: ['d4']);

        self::assertSame([], $set->evaluate(Holdings::withLevels(['d4' => 2]))->tiersReached);
        self::assertTrue($set->evaluate(Holdings::of(['d6', 'd8']))->hasReached('all'));
        self::assertTrue($set->evaluate(Holdings::withLevels(['d6' => 2, 'd8' => 2]))->hasReached('shiny'));
    }

    public function testATierCannotRequireMoreThanTheMembersLeft(): void
    {
        $this->expectException(InvalidSet::class);
        $this->expectExceptionMessageIsOrContains('The tier "two" requires 2 members; the set "dice" has 1.');

        new SetDefinition('dice', 1, ['d4', 'd6'], [new Tier('two', required: 2)], retired: ['d4']);
    }

    public function testRetiringTheMissingMemberCompletesTheSetAtTheNextRecord(): void
    {
        $sets = new Sets(new InMemoryDefinitionStore(), new InMemoryCompletionStore());
        $holder = ResourceReference::of('member', '1');
        $sets->define(new SetDefinition('dice', 1, ['d4', 'd6']));
        self::assertFalse($sets->record('dice', $holder, Holdings::withLevels(['d6' => 1]))->completedOnce());

        $sets->define(new SetDefinition('dice', 2, ['d4', 'd6'], retired: ['d4']));

        self::assertCount(1, $sets->record('dice', $holder, Holdings::of(['d6']))->recorded);
    }

    public function testRetiringAMemberTakesANewVersion(): void
    {
        $sets = new Sets(new InMemoryDefinitionStore(), new InMemoryCompletionStore());
        $sets->define(new SetDefinition('dice', 1, ['d4', 'd6', 'd8'], retired: ['d6', 'd4']));
        self::assertFalse($sets->define(new SetDefinition('dice', 1, ['d4', 'd6', 'd8'], retired: ['d4', 'd6'])));

        $this->expectException(DefinitionConflict::class);
        $sets->define(new SetDefinition('dice', 1, ['d4', 'd6', 'd8'], retired: ['d4']));
    }

    public function testADefinitionReadsBackWithItsRetiredMembers(): void
    {
        $set = new SetDefinition('dice', 1, ['d4', 'd6'], retired: ['d4']);

        self::assertSame(['d4'], $set->toArray()['retired'] ?? null);
        self::assertSame(['d4'], SetDefinition::fromJson($set->toJson())->retired);
        self::assertTrue(SetDefinition::fromJson($set->toJson())->equals($set));
        self::assertArrayNotHasKey('retired', new SetDefinition('dice', 1, ['d4', 'd6'])->toArray());
        self::assertSame([], SetDefinition::fromArray(['code' => 'dice', 'version' => 1, 'members' => ['d4']])->retired);
    }

    /**
     * @param Closure(): mixed $build
     */
    #[DataProvider('refused')]
    public function testWhatIsRefused(Closure $build, string $message): void
    {
        $this->expectException(InvalidSet::class);
        $this->expectExceptionMessageIsOrContains($message);

        $build();
    }

    /**
     * @return iterable<string, array{Closure(): mixed, string}>
     */
    public static function refused(): iterable
    {
        yield 'a stranger' => [static fn (): SetDefinition => new SetDefinition('dice', 1, ['d4', 'd6'], retired: ['d20']), 'The set "dice" retires the member "d20", which it does not have, or retires twice.'];
        yield 'twice' => [static fn (): SetDefinition => new SetDefinition('dice', 1, ['d4', 'd6'], retired: ['d4', 'd4']), 'The set "dice" retires the member "d4", which it does not have, or retires twice.'];
        yield 'every member' => [static fn (): SetDefinition => new SetDefinition('dice', 1, ['d4'], retired: ['d4']), 'The set "dice" keeps at least one member that is not retired.'];
        yield 'not a string' => [static fn (): SetDefinition => SetDefinition::fromArray(['code' => 'dice', 'version' => 1, 'members' => ['d4', 'd6'], 'retired' => [4]]), 'A member of a set is a string.'];
        yield 'not a list' => [static fn (): SetDefinition => SetDefinition::fromArray(['code' => 'dice', 'version' => 1, 'members' => ['d4', 'd6'], 'retired' => 'd4']), 'The "retired" of a set is a list.'];
    }
}
