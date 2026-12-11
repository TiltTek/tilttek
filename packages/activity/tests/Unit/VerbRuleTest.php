<?php

declare(strict_types=1);

namespace Tilttek\Activity\Tests\Unit;

use ArrayIterator;
use DateTimeImmutable;
use Override;
use Phil\Resource\ResourceReference;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tilttek\Activity\Activity;
use Tilttek\Activity\Contract\OutOfPlay;
use Tilttek\Activity\Exception\InvalidActivity;
use Tilttek\Activity\Exception\RefusedActivity;
use Tilttek\Activity\OutOfPlayMembers;
use Tilttek\Activity\Source;
use Tilttek\Activity\Verb;
use Tilttek\Activity\VerbPattern;
use Tilttek\Activity\VerbRule;
use Tilttek\Activity\Verbs;

#[CoversClass(VerbRule::class)]
#[CoversClass(Verbs::class)]
#[CoversClass(RefusedActivity::class)]
#[CoversClass(OutOfPlayMembers::class)]
final class VerbRuleTest extends TestCase
{
    public function testAVerbWithoutARuleIsRecordedByTheServerOnlyInAnyQuantity(): void
    {
        $rule = new Verbs()->ruleFor(Verb::fromString('game.played'));

        self::assertSame('game.played', $rule->pattern->value);
        self::assertSame(['source' => 'server', 'min' => 1, 'max' => Activity::MAX_QUANTITY, 'measure' => false, 'max_step' => null], $rule->toArray());
        self::assertTrue($rule->trusts(Source::Server));
        self::assertFalse($rule->trusts(Source::Client));
        $rule->admit($this->activity(Activity::MAX_QUANTITY), Source::Server);
        $rule->admitReading($this->activity(1), 5);
    }

    public function testAClientRuleTrustsBothSources(): void
    {
        $rule = new VerbRule(VerbPattern::fromString('game.*'), Source::Client);

        self::assertTrue($rule->trusts(Source::Server));
        self::assertTrue($rule->trusts(Source::Client));
    }

    public function testTheMostSpecificRuleApplies(): void
    {
        $verbs = Verbs::of(['news.read'], [
            '*' => ['max' => 10],
            'game.*' => ['max' => 20],
            'game.won.*' => ['max' => 30],
            'game.won.flawless' => ['max' => 40],
        ]);

        self::assertSame(40, $verbs->ruleFor(Verb::fromString('game.won.flawless'))->max);
        self::assertSame(30, $verbs->ruleFor(Verb::fromString('game.won.again'))->max);
        self::assertSame(20, $verbs->ruleFor(Verb::fromString('game.won'))->max);
        self::assertSame(10, $verbs->ruleFor(Verb::fromString('news.read'))->max);
        self::assertSame(\PHP_INT_MAX, $verbs->ruleFor(Verb::fromString('game.won.flawless'))->specificity());
        self::assertSame(0, $verbs->ruleFor(Verb::fromString('news.read'))->specificity());
        self::assertSame(\strlen('game.won.'), $verbs->ruleFor(Verb::fromString('game.won.again'))->specificity());
    }

    public function testTheFirstMatchingRuleIsKeptAmongRulesOfTheSameSpecificity(): void
    {
        $verbs = new Verbs(new VerbRule(VerbPattern::fromString('game.*'), max: 5), new VerbRule(VerbPattern::fromString('gamf.*'), max: 6));

        self::assertSame(5, $verbs->ruleFor(Verb::fromString('game.played'))->max);
        self::assertSame(6, $verbs->ruleFor(Verb::fromString('gamf.played'))->max);
    }

    public function testARuleDeclaresItsVerbs(): void
    {
        $verbs = Verbs::of(['news.*', 'game.played'], ['game.played' => ['source' => 'client'], 'level.reached' => ['measure' => true, 'max_step' => 3]]);

        self::assertTrue($verbs->allows(Verb::fromString('level.reached')));
        self::assertFalse($verbs->allows(Verb::fromString('quest.done')));
        self::assertSame([
            'verbs' => ['news.*'],
            'rules' => [
                'game.played' => ['source' => 'client', 'min' => 1, 'max' => Activity::MAX_QUANTITY, 'measure' => false, 'max_step' => null],
                'level.reached' => ['source' => 'server', 'min' => 1, 'max' => Activity::MAX_QUANTITY, 'measure' => true, 'max_step' => 3],
            ],
        ], $verbs->toArray());
        self::assertEquals($verbs, Verbs::of($verbs->toArray()['verbs'], $verbs->toArray()['rules']));
        self::assertSame(['verbs' => [], 'rules' => []], new Verbs()->toArray());
    }

    public function testAVerbHasOneRule(): void
    {
        $this->expectException(InvalidActivity::class);
        $this->expectExceptionMessageIsOrContains('The verb "game.*" has two rules.');

        new Verbs(new VerbRule(VerbPattern::fromString('game.*')), new VerbRule(VerbPattern::fromString('game.*')));
    }

    /**
     * @return iterable<string, array{array<array-key, mixed>, string}>
     */
    public static function invalidRules(): iterable
    {
        yield 'min below 1' => [['min' => 0], 'The bounds of the verb "game.*" are 1 ≤ min ≤ max ≤ 1000000000; 0 to 1000000000 are not.'];
        yield 'max above the quantity' => [['max' => Activity::MAX_QUANTITY + 1], 'are 1 ≤ min ≤ max ≤ 1000000000; 1 to 1000000001 are not.'];
        yield 'min above max' => [['min' => 5, 'max' => 4], '5 to 4 are not.'];
        yield 'step without measure' => [['max_step' => 3], 'A maximal step bounds the rise of a measure, by at least 1; the verb "game.*" cannot have one of 3 without being a measure.'];
        yield 'step below 1' => [['measure' => true, 'max_step' => 0], 'the verb "game.*" cannot have one of 0.'];
        yield 'unknown setting' => [['source' => 'client', 'limit' => 3, 'step' => 1], 'The rule of the verb "game.*" has no setting "limit", "step".'];
        yield 'unknown source' => [['source' => 'browser'], 'The rule of the verb "game.*" takes a source "server" or "client", integers min, max and max_step, and a boolean measure.'];
        yield 'source not a string' => [['source' => 1], 'takes a source'];
        yield 'min not an integer' => [['min' => '2'], 'takes a source'];
        yield 'max not an integer' => [['max' => '2'], 'takes a source'];
        yield 'measure not a boolean' => [['measure' => 1], 'takes a source'];
        yield 'step not an integer' => [['measure' => true, 'max_step' => '2'], 'takes a source'];
    }

    /**
     * @param array<array-key, mixed> $values
     */
    #[DataProvider('invalidRules')]
    public function testAnInvalidRuleIsRefused(array $values, string $message): void
    {
        $this->expectException(InvalidActivity::class);
        $this->expectExceptionMessageIsOrContains($message);

        VerbRule::fromArray('game.*', $values);
    }

    public function testTheBoundsAreInclusive(): void
    {
        $rule = VerbRule::fromArray('game.*', ['min' => 3, 'max' => 3, 'measure' => true, 'max_step' => 2]);

        self::assertSame(['source' => 'server', 'min' => 3, 'max' => 3, 'measure' => true, 'max_step' => 2], $rule->toArray());
        $rule->admit($this->activity(3), Source::Server);
        $rule->admitReading($this->activity(5), 3);
        $rule->admitReading($this->activity(3), 3);
        $rule->admitReading($this->activity(2), null);
        $this->expectException(RefusedActivity::class);
        $this->expectExceptionMessageIsOrContains('The activity "k" of the verb "game.played" is refused: a reading rises by 2 at most, from 0 to 3 here.');

        $rule->admitReading($this->activity(3), null);
    }

    /**
     * @return iterable<string, array{int, non-empty-string}>
     */
    public static function quantitiesOutOfBounds(): iterable
    {
        yield 'below min' => [1, 'its quantity is 2 to 4, not 1.'];
        yield 'above max' => [5, 'its quantity is 2 to 4, not 5.'];
    }

    /**
     * @param non-empty-string $message
     */
    #[DataProvider('quantitiesOutOfBounds')]
    public function testAQuantityOutOfBoundsIsRefused(int $quantity, string $message): void
    {
        $this->expectException(RefusedActivity::class);
        $this->expectExceptionMessageIsOrContains($message);

        VerbRule::fromArray('game.*', ['min' => 2, 'max' => 4])->admit($this->activity($quantity), Source::Server);
    }

    public function testAMeasureNeverGoesDown(): void
    {
        $this->expectException(RefusedActivity::class);
        $this->expectExceptionMessageIsOrContains('a measure only goes up, and the highest reading is 3, not 2.');

        VerbRule::fromArray('game.*', ['measure' => true])->admitReading($this->activity(2), 3);
    }

    public function testAReadingRisesFromTheHighestByTheStepAtMost(): void
    {
        $rule = VerbRule::fromArray('game.*', ['measure' => true, 'max_step' => 1]);
        $rule->admitReading($this->activity(4), 3);

        $this->expectException(RefusedActivity::class);
        $this->expectExceptionMessageIsOrContains('a reading rises by 1 at most, from 3 to 5 here.');

        $rule->admitReading($this->activity(5), 3);
    }

    public function testTheVerbsWithoutARuleAreAList(): void
    {
        self::assertSame(['b.x', 'c.x'], Verbs::of(['a.x', 'b.x', 'c.x'], ['a.x' => []])->toArray()['verbs']);
    }

    public function testMembersOutOfPlayAreNamedOrAnsweredByTheApplication(): void
    {
        $robots = new class implements OutOfPlay {
            #[Override]
            public function excludes(ResourceReference $member): bool
            {
                return 'robot' === $member->key;
            }
        };
        $outOfPlay = new OutOfPlayMembers([ResourceReference::of('member', 'staff')], new ArrayIterator([$robots]));

        self::assertTrue($outOfPlay->excludes(ResourceReference::of('member', 'staff')));
        self::assertTrue($outOfPlay->excludes(ResourceReference::of('robot', '1')));
        self::assertFalse($outOfPlay->excludes(ResourceReference::of('member', '1')));
        self::assertFalse(new OutOfPlayMembers()->excludes(ResourceReference::of('member', 'staff')));
        self::assertTrue(OutOfPlayMembers::of(['member:staff'])->excludes(ResourceReference::of('member', 'staff')));
    }

    private function activity(int $quantity): Activity
    {
        return Activity::of('k', 'member:1', 'game.played', new DateTimeImmutable('2026-11-07 10:00:00 UTC'), quantity: $quantity);
    }
}
