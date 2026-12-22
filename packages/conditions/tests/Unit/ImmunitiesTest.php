<?php

declare(strict_types=1);

namespace Tilttek\Conditions\Tests\Unit;

use Override;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Clock\MockClock;
use Tilttek\Conditions\ActiveCondition;
use Tilttek\Conditions\ConditionCatalogue;
use Tilttek\Conditions\ConditionDefinition;
use Tilttek\Conditions\Conditions;
use Tilttek\Conditions\Contract\ImmunityProvider;
use Tilttek\Conditions\Decay;
use Tilttek\Conditions\Duration;
use Tilttek\Conditions\Effect\AppliedModifier;
use Tilttek\Conditions\Exception\ConditionRefused;
use Tilttek\Conditions\Exception\InvalidCondition;
use Tilttek\Conditions\Internal\Standing;
use Tilttek\Conditions\Modifier;
use Tilttek\Conditions\Stacking;
use Tilttek\Conditions\Store\InMemoryConditionStore;
use Tilttek\Conditions\Tests\Unit\Fixture\Observed;
use Tilttek\Conditions\View\ConditionState;
use Tilttek\Conditions\View\ConditionsView;

#[CoversClass(Conditions::class)]
#[CoversClass(Standing::class)]
#[CoversClass(ConditionState::class)]
#[CoversClass(ConditionsView::class)]
final class ImmunitiesTest extends TestCase
{
    private Observed $observed;

    private InMemoryConditionStore $store;

    private MockClock $clock;

    private Conditions $conditions;

    protected function setUp(): void
    {
        $this->observed = new Observed();
        $this->store = new InMemoryConditionStore();
        $this->clock = new MockClock('2027-01-01 12:00:00 UTC');
        $this->conditions = $this->conditionsOf([]);
    }

    public function testAConditionIsRefusedWhileAnotherGivesTheImmunity(): void
    {
        $this->conditions->apply('ada', 'petrified', duration: Duration::realTime(60_000));
        $this->observed->take();

        self::assertSame(['poisoned' => ['petrified'], 'diseased' => ['petrified']], $this->conditions->immunities('ada'));
        $this->assertImmune('ada', 'poisoned');
        self::assertSame([], $this->observed->take());
        self::assertSame(1, $this->conditions->conditions('ada')->version);
        self::assertSame([], $this->conditions->immunities('bo'));

        $this->clock->sleep(60);
        self::assertSame([], $this->conditions->immunities('ada'));
        self::assertCount(1, $this->conditions->apply('ada', 'poisoned')->active);
    }

    public function testAnImmunitySuspendsWhatIsInPlaceUntilItEnds(): void
    {
        $this->conditions->apply('ada', 'poisoned', duration: Duration::gameTime(100));
        $this->conditions->apply('ada', 'frightened', 3);
        $this->conditions->apply('ada', 'petrified');

        self::assertFalse($this->conditions->has('ada', 'poisoned'));
        self::assertFalse($this->conditions->has('ada', 'weakened'), 'What a suspended condition brings is not brought.');
        self::assertTrue($this->conditions->has('ada', 'frightened'));
        self::assertSame(['frightened', 'petrified'], $this->modifying('ada'));

        $view = $this->conditions->view('ada');
        self::assertSame(['poisoned' => ['petrified'], 'frightened' => null, 'petrified' => null], array_column(array_map(static fn (ConditionState $state): array => [$state->condition, $state->suspendedBy], $view->conditions), 1, 0));
        self::assertSame([true, false, false], array_map(static fn (ConditionState $state): bool => $state->isSuspended(), $view->conditions));
        self::assertSame(['petrified'], $view->toArray()['conditions'][0]['suspendedBy']);
        self::assertFalse($view->has('poisoned'));
        self::assertTrue($view->has('frightened'));

        $this->conditions->advanceTime('rest', 60, ['ada']);
        $this->conditions->removeCondition('ada', 'petrified');

        self::assertTrue($this->conditions->has('ada', 'poisoned'));
        self::assertTrue($this->conditions->has('ada', 'weakened'));
        self::assertSame(40, $this->conditions->view('ada')->conditions[0]->remaining?->amount, 'A suspended duration runs down all the same.');
    }

    public function testACharacterIsImmuneByNature(): void
    {
        $this->conditions->apply('golem', 'poisoned');
        $this->conditions->apply('golem', 'dying');

        $golem = $this->conditionsOf(['golem' => ['poisoned', 'unconscious', 'of-another-system']]);

        self::assertSame(['poisoned' => [], 'unconscious' => [], 'of-another-system' => []], $golem->immunities('golem'));
        self::assertSame([], $golem->immunities('ada'));
        $this->assertImmune('golem', 'poisoned', $golem);
        self::assertSame([[], null], array_map(static fn (ConditionState $state): ?array => $state->suspendedBy, $golem->view('golem')->conditions));
        self::assertFalse($golem->has('golem', 'unconscious'));
        self::assertFalse($golem->has('golem', 'blinded'), 'What an immunity keeps away brings nothing either.');
        self::assertTrue($this->conditions->has('golem', 'blinded'));

        $golem->apply('golem', 'petrified');
        self::assertSame(['petrified'], $golem->immunities('golem')['poisoned']);
    }

    public function testAConditionBroughtGivesItsImmunities(): void
    {
        $this->conditions->apply('ada', 'frightened', 1);
        $this->conditions->apply('ada', 'dying');

        self::assertSame(['frightened' => ['unconscious']], $this->conditions->immunities('ada'));
        self::assertFalse($this->conditions->has('ada', 'frightened'));
        $this->assertImmune('ada', 'frightened');
    }

    public function testASuspendedConditionGivesNoImmunity(): void
    {
        $this->conditions->apply('ada', 'poisoned');
        $this->conditions->apply('ada', 'petrified');
        self::assertFalse($this->conditions->has('ada', 'poisoned'));

        $this->conditions->apply('ada', 'freed');

        self::assertSame(['petrified' => ['freed']], $this->conditions->immunities('ada'));
        self::assertTrue($this->conditions->has('ada', 'poisoned'));
        self::assertSame(['poisoned', 'freed', 'weakened'], $this->modifying('ada'));
    }

    public function testEveryConditionGivingAnImmunityIsTold(): void
    {
        $this->conditions->apply('ada', 'petrified');
        $this->conditions->apply('ada', 'warded');

        self::assertSame(['poisoned' => ['petrified', 'warded'], 'diseased' => ['petrified']], $this->conditions->immunities('ada'));
    }

    public function testAConditionAppliedTwiceIsToldOnce(): void
    {
        $catalogue = new ConditionCatalogue([
            new ConditionDefinition('warded', Stacking::Separate, implies: ['glowing'], maxInstances: 2, immunities: ['frightened']),
            new ConditionDefinition('glowing'),
            new ConditionDefinition('frightened'),
        ]);
        $conditions = new Conditions($this->store, $catalogue, $this->clock);
        $conditions->apply('ada', 'warded');
        $conditions->apply('ada', 'warded');

        self::assertSame(['frightened' => ['warded']], $conditions->immunities('ada'));
        self::assertSame(['warded'], $conditions->view('ada')->conditions[2]->impliedBy);
    }

    public function testAnImmunityOfTheCharacterIsAnIdentifier(): void
    {
        $this->expectException(InvalidCondition::class);
        $this->expectExceptionMessageIsOrContains('The identifier of an immunity');

        $this->conditionsOf(['ada' => ['not one']])->view('ada');
    }

    public function testAConditionTheCatalogueLacksStaysWithoutImmunity(): void
    {
        $kept = $this->conditions->apply('ada', 'petrified');
        $this->store->save($kept->with([new ActiveCondition('i9', 'forgotten', null, null, Duration::untilRemoved(), $this->clock->now()), ...$kept->active], 9, null));

        self::assertSame(['poisoned' => ['petrified'], 'diseased' => ['petrified']], $this->conditions->immunities('ada'));
        self::assertTrue($this->conditions->has('ada', 'forgotten'));
    }

    private function assertImmune(string $character, string $condition, ?Conditions $conditions = null): void
    {
        try {
            ($conditions ?? $this->conditions)->apply($character, $condition, 'frightened' === $condition ? 1 : null);
            self::fail('The condition is refused.');
        } catch (ConditionRefused $conditionRefused) {
            self::assertSame(\sprintf('The character %s is immune to %s.', $character, $condition), $conditionRefused->getMessage());
        }
    }

    /**
     * @return list<string>
     */
    private function modifying(string $character): array
    {
        return array_map(static fn (AppliedModifier $modifier): string => $modifier->condition, $this->conditions->modifiers($character));
    }

    /**
     * @param array<string, list<string>> $own
     */
    private function conditionsOf(array $own): Conditions
    {
        $provider = new readonly class($own) implements ImmunityProvider {
            /**
             * @param array<string, list<string>> $own
             */
            public function __construct(private array $own)
            {
            }

            #[Override]
            public function immunities(string $character): array
            {
                return $this->own[$character] ?? [];
            }
        };

        return new Conditions($this->store, $this->catalogue(), $this->clock, $this->observed, immunities: [] === $own ? null : $provider);
    }

    private function catalogue(): ConditionCatalogue
    {
        $modifier = [Modifier::add('str', -1)];

        return new ConditionCatalogue([
            new ConditionDefinition('petrified', modifiers: $modifier, immunities: ['poisoned', 'diseased']),
            new ConditionDefinition('poisoned', Stacking::Separate, modifiers: $modifier, implies: ['weakened'], maxInstances: 3),
            new ConditionDefinition('diseased'),
            new ConditionDefinition('weakened', modifiers: $modifier),
            new ConditionDefinition('frightened', Stacking::Highest, 4, $modifier, decay: new Decay()),
            new ConditionDefinition('dying', implies: ['unconscious']),
            new ConditionDefinition('unconscious', implies: ['blinded'], immunities: ['frightened']),
            new ConditionDefinition('blinded'),
            new ConditionDefinition('freed', modifiers: $modifier, immunities: ['petrified']),
            new ConditionDefinition('warded', immunities: ['poisoned']),
        ]);
    }
}
