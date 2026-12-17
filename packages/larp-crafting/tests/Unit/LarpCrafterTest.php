<?php

declare(strict_types=1);

namespace Tilttek\LarpCrafting\Tests\Unit;

use DateTimeImmutable;
use Override;
use Phil\Resource\ResourceReference;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Symfony\Component\Clock\MockClock;
use Tilttek\Crafting\Contract\Inventory;
use Tilttek\Crafting\Craft;
use Tilttek\Crafting\Exception\CraftRefused;
use Tilttek\Crafting\Exception\InvalidRecipe;
use Tilttek\Crafting\Holding;
use Tilttek\Crafting\ItemQuantity;
use Tilttek\Crafting\Selection;
use Tilttek\LarpCrafting\CraftingContext;
use Tilttek\LarpCrafting\Eligibility;
use Tilttek\LarpCrafting\Event\CraftFinished;
use Tilttek\LarpCrafting\Event\CraftInterrupted;
use Tilttek\LarpCrafting\Event\CraftStarted;
use Tilttek\LarpCrafting\Exception\InvalidLarpCrafting;
use Tilttek\LarpCrafting\Exception\JobConflict;
use Tilttek\LarpCrafting\Exception\LarpCraftRefused;
use Tilttek\LarpCrafting\Job;
use Tilttek\LarpCrafting\JobState;
use Tilttek\LarpCrafting\LarpCrafter;
use Tilttek\LarpCrafting\LarpPlan;
use Tilttek\LarpCrafting\Skills;
use Tilttek\LarpCrafting\Tests\Unit\Fixture\Books;
use Tilttek\LarpCrafting\Tests\Unit\Fixture\RecordingDispatcher;
use Tilttek\LarpCrafting\Tests\Unit\Fixture\ScriptedInventory;
use Tilttek\LarpCrafting\Tests\Unit\Fixture\ScriptedJobStore;

#[CoversClass(LarpCrafter::class)]
#[CoversClass(LarpPlan::class)]
#[CoversClass(CraftStarted::class)]
#[CoversClass(CraftFinished::class)]
#[CoversClass(CraftInterrupted::class)]
final class LarpCrafterTest extends TestCase
{
    private ScriptedInventory $inventory;

    private ScriptedJobStore $jobs;

    private RecordingDispatcher $events;

    private MockClock $clock;

    private LarpCrafter $crafter;

    private ResourceReference $smith;

    private Skills $skills;

    private CraftingContext $forge;

    #[Override]
    protected function setUp(): void
    {
        $this->inventory = new ScriptedInventory();
        $this->jobs = new ScriptedJobStore();
        $this->events = new RecordingDispatcher();
        $this->clock = new MockClock('2027-07-14 10:00:00 UTC');
        $this->crafter = new LarpCrafter(Books::book(), $this->inventory, $this->jobs, $this->events, $this->clock);
        $this->smith = ResourceReference::of('character', '7');
        $this->skills = Skills::of(['smithing' => 3]);
        $this->forge = CraftingContext::onField('forge');
        $this->put(['iron' => 4, 'anvil' => 1, 'red-herb' => 2, 'parchment' => 1, 'whetstone' => 1]);
    }

    public function testAPreviewTellsWhatACraftTakesWhetherTheCharacterMayAndHowLong(): void
    {
        self::assertSame(30, $this->crafter->preview($this->smith, 'iron-sword', $this->skills, $this->forge)->minutes());
        $plan = $this->crafter->preview($this->smith, 'iron-sword', $this->skills, $this->forge, 2);

        self::assertTrue($plan->isStartable());
        self::assertTrue($plan->plan->isCraftable());
        self::assertSame(60, $plan->minutes());
        self::assertSame(30, $plan->rules->minutes);
        self::assertEquals([new ItemQuantity('iron', 4)], $plan->plan->consumed());

        $tooMany = $this->crafter->preview($this->smith, 'iron-sword', $this->skills, $this->forge, 3);
        self::assertFalse($tooMany->isStartable());
        self::assertTrue($tooMany->eligibility->isEligible());

        $elsewhere = $this->crafter->preview($this->smith, 'iron-sword', Skills::none(), CraftingContext::onField());
        self::assertTrue($elsewhere->plan->isCraftable());
        self::assertFalse($elsewhere->isStartable());
        self::assertCount(2, $elsewhere->eligibility->reasons);
    }

    public function testAPreviewOutOfBoundsIsRefusedInTheLibrarysOwnExceptions(): void
    {
        try {
            $this->crafter->preview($this->smith, 'iron-sword', $this->skills, $this->forge, 101);
            self::fail('Too many repetitions are refused.');
        } catch (InvalidLarpCrafting $invalidLarpCrafting) {
            self::assertSame('The quantity of repetitions of a craft is 1 to 100; it is 101.', $invalidLarpCrafting->getMessage());
            self::assertInstanceOf(InvalidRecipe::class, $invalidLarpCrafting->getPrevious());
        }

        $this->expectExceptionObject(LarpCraftRefused::because('The recipe book holds no recipe "dragon".'));
        $this->crafter->preview($this->smith, 'dragon', $this->skills, $this->forge);
    }

    public function testTheRefusalsOfTheInventoryAreWrapped(): void
    {
        $twice = new class implements Inventory {
            #[Override]
            public function holdings(ResourceReference $holder): iterable
            {
                return [new Holding('iron', 1), new Holding('iron', 1)];
            }

            #[Override]
            public function find(string $key): ?Craft
            {
                return null;
            }

            #[Override]
            public function apply(Craft $craft): bool
            {
                return true;
            }
        };
        $crafter = new LarpCrafter(Books::book(), $twice, $this->jobs, $this->events, $this->clock);

        try {
            $crafter->startable($this->smith, $this->skills, $this->forge);
            self::fail('The refusal of the inventory is wrapped.');
        } catch (LarpCraftRefused $larpCraftRefused) {
            self::assertSame('The inventory gives one holding per item; "iron" came twice.', $larpCraftRefused->getMessage());
            self::assertInstanceOf(CraftRefused::class, $larpCraftRefused->getPrevious());
        }
    }

    public function testTheStartableRecipesAreThoseHeldAndAllowedHere(): void
    {
        $codes = static fn (array $plans): array => array_map(static fn (LarpPlan $plan): string => $plan->plan->recipe->code, $plans);

        self::assertSame(['iron-sword', 'healing-potion'], $codes($this->crafter->startable($this->smith, $this->skills, $this->forge)));
        self::assertSame(['healing-potion'], $codes($this->crafter->startable($this->smith, Skills::none(), $this->forge)));
        self::assertSame(['scroll'], $codes($this->crafter->startable($this->smith, $this->skills, CraftingContext::downtime())));

        $plan = $this->crafter->startable($this->smith, $this->skills, $this->forge)[0];
        self::assertEquals(Eligibility::of($plan->rules, $this->skills, $this->forge), $plan->eligibility);
        self::assertSame('iron-sword', $plan->rules->recipe);
    }

    public function testARecipeThatTakesNoTimeIsCraftedAndFinishedAtOnce(): void
    {
        $job = $this->crafter->start($this->smith, 'healing-potion', 'k1', $this->skills, $this->forge);

        self::assertSame(JobState::Finished, $job->state);
        self::assertTrue($job->isInstant());
        self::assertSame(1, $job->version);
        self::assertEquals(new DateTimeImmutable('2027-07-14 10:00:00 UTC'), $job->endedAt);
        self::assertEquals([new ItemQuantity('red-herb', 2)], $job->consumed);
        self::assertEquals([new ItemQuantity('healing-potion'), new ItemQuantity('herb-dust', 2)], $job->produced);
        self::assertSame(1, $this->held('healing-potion'));
        self::assertSame(0, $this->held('red-herb'));
        self::assertSame($job, $this->jobs->find('k1'));
        self::assertEquals([new CraftStarted('character:7', 'healing-potion', 'k1'), new CraftFinished('character:7', 'healing-potion', 'k1')], $this->events->events);
        self::assertSame(['k1/craft'], $this->inventory->applied);

        self::assertSame($job, $this->crafter->start($this->smith, 'healing-potion', 'k1', Skills::none(), CraftingContext::downtime()));
        self::assertSame($job, $this->crafter->collect('k1'));
        self::assertSame(['k1/craft'], $this->inventory->applied);
        self::assertCount(2, $this->events->events);
        self::assertSame([], $this->crafter->running($this->smith));
    }

    public function testATimedCraftTakesItsIngredientsAtTheStartAndGivesItsItemsOnceReady(): void
    {
        $job = $this->crafter->start($this->smith, 'iron-sword', 'k1', $this->skills, $this->forge, 2);

        self::assertSame(JobState::Running, $job->state);
        self::assertEquals(new DateTimeImmutable('2027-07-14 11:00:00 UTC'), $job->readyAt);
        self::assertEquals([new ItemQuantity('iron', 4)], $job->consumed);
        self::assertEquals([new ItemQuantity('anvil')], $job->used);
        self::assertEquals([new ItemQuantity('slag', 2)], $job->returned);
        self::assertEquals([new ItemQuantity('iron-sword', 2)], $job->produced);
        self::assertNull($job->evolved);
        self::assertSame(0, $this->held('iron'));
        self::assertSame(1, $this->held('anvil'));
        self::assertSame(0, $this->held('iron-sword'));
        self::assertSame(['k1/start'], $this->inventory->applied);
        self::assertEquals([new CraftStarted('character:7', 'iron-sword', 'k1')], $this->events->events);
        self::assertEquals([$job], $this->crafter->running($this->smith));
        self::assertSame($job, $this->crafter->job('k1'));

        $this->clock->modify('+59 minutes');

        try {
            $this->crafter->collect('k1');
            self::fail('A craft is collected once ready.');
        } catch (LarpCraftRefused $larpCraftRefused) {
            self::assertSame('The craft "k1" is ready at 2027-07-14T11:00:00+00:00.', $larpCraftRefused->getMessage());
        }

        $this->clock->modify('+5 minutes');
        $finished = $this->crafter->collect('k1');

        self::assertSame(JobState::Finished, $finished->state);
        self::assertSame(2, $finished->version);
        self::assertEquals(new DateTimeImmutable('2027-07-14 11:04:00 UTC'), $finished->endedAt);
        self::assertSame(2, $this->held('iron-sword'));
        self::assertSame(2, $this->held('slag'));
        self::assertEquals(new DateTimeImmutable('2027-07-14 11:00:00 UTC'), $this->inventory->inventory->find('k1/finish')?->at);
        self::assertEquals(new CraftFinished('character:7', 'iron-sword', 'k1'), $this->events->events[1]);

        self::assertEquals($finished, $this->crafter->collect('k1'));
        self::assertSame(2, $this->held('iron-sword'));
        self::assertSame(['k1/start', 'k1/finish'], $this->inventory->applied);
        self::assertCount(2, $this->events->events);
        self::assertSame([], $this->crafter->running($this->smith));
    }

    public function testATimedEvolutionIsNamedWhenItsItemIsGiven(): void
    {
        $this->put(['iron-sword' => 1]);
        $job = $this->crafter->start($this->smith, 'sharp-blade', 'k1', Skills::none(), CraftingContext::downtime());

        self::assertSame('iron-sword', $job->evolved);
        self::assertSame(0, $this->held('iron-sword'));
        self::assertNull($this->inventory->inventory->find('k1/start')?->evolved);

        $this->clock->modify('+10 minutes');
        $this->crafter->collect('k1');

        self::assertSame('iron-sword', $this->inventory->inventory->find('k1/finish')?->evolved);
        self::assertSame(1, $this->held('sharp-blade'));
    }

    public function testTheItemsChosenForATagAreTaken(): void
    {
        $this->put(['steel' => 2]);
        $job = $this->crafter->start($this->smith, 'iron-sword', 'k1', $this->skills, $this->forge, 1, new Selection([0 => ['steel' => 2]]));

        self::assertEquals([new ItemQuantity('steel', 2)], $job->consumed);
        self::assertSame(4, $this->held('iron'));

        $this->expectException(InvalidLarpCrafting::class);
        $this->crafter->start($this->smith, 'iron-sword', 'k2', $this->skills, $this->forge, 1, new Selection([1 => ['anvil' => 1]]));
    }

    public function testACharacterWhoMayNotCraftHereIsRefusedWithEveryReason(): void
    {
        $this->expectExceptionObject(LarpCraftRefused::because('The recipe "iron-sword" is crafted at the workshop "forge". The recipe "iron-sword" asks for the skill "smithing" at level 3; the character has level 0.'));

        try {
            $this->crafter->start($this->smith, 'iron-sword', 'k1', Skills::none(), CraftingContext::onField());
        } finally {
            self::assertSame(4, $this->held('iron'));
            self::assertNull($this->jobs->find('k1'));
        }
    }

    public function testACharacterWhoMayNotCraftAnInstantRecipeHereIsRefused(): void
    {
        $this->expectExceptionObject(LarpCraftRefused::because('The recipe "healing-potion" is crafted on the field, during a game.'));

        try {
            $this->crafter->start($this->smith, 'healing-potion', 'k1', $this->skills, CraftingContext::downtime());
        } finally {
            self::assertSame(2, $this->held('red-herb'));
        }
    }

    public function testMissingItemsAreNamed(): void
    {
        $this->expectExceptionObject(LarpCraftRefused::because('The recipe "iron-sword" cannot be crafted: 2 × #metal missing.'));

        try {
            $this->crafter->start($this->smith, 'iron-sword', 'k1', $this->skills, $this->forge, 3);
        } finally {
            self::assertSame([], $this->inventory->applied);
        }
    }

    public function testMissingItemsOfAnInstantRecipeAreRefused(): void
    {
        $this->expectExceptionObject(LarpCraftRefused::because('The recipe "healing-potion" cannot be crafted: 2 × red-herb missing.'));
        $this->crafter->start($this->smith, 'healing-potion', 'k1', $this->skills, $this->forge, 2);
    }

    public function testACharacterHas20CraftsUnderWayAtMost(): void
    {
        $this->put(['iron' => 38]);

        for ($i = 1; $i <= 20; ++$i) {
            $this->crafter->start($this->smith, 'iron-sword', 'k'.$i, $this->skills, $this->forge);
        }

        self::assertCount(20, $this->crafter->running($this->smith));
        self::assertSame('k1', $this->crafter->start($this->smith, 'iron-sword', 'k1', $this->skills, $this->forge)->key);
        self::assertSame(JobState::Finished, $this->crafter->start($this->smith, 'healing-potion', 'potion', $this->skills, $this->forge)->state);
        $scribe = ResourceReference::of('character', '8');
        $this->inventory->inventory->put($scribe, 'parchment');
        self::assertSame(JobState::Running, $this->crafter->start($scribe, 'scroll', 'other', $this->skills, CraftingContext::downtime())->state);

        try {
            $this->crafter->start($this->smith, 'iron-sword', 'k21', $this->skills, $this->forge);
            self::fail('A 21st craft under way is refused.');
        } catch (LarpCraftRefused $larpCraftRefused) {
            self::assertSame('A character has at most 20 crafts under way.', $larpCraftRefused->getMessage());
        }

        $this->crafter->interrupt('k1');
        self::assertSame(JobState::Running, $this->crafter->start($this->smith, 'iron-sword', 'k21', $this->skills, $this->forge)->state);
    }

    public function testAKeyMakesOneCraft(): void
    {
        $this->crafter->start($this->smith, 'iron-sword', 'k1', $this->skills, $this->forge);

        foreach ([[$this->smith, 'healing-potion', 1], [ResourceReference::of('character', '8'), 'iron-sword', 1], [$this->smith, 'iron-sword', 2]] as [$holder, $recipe, $times]) {
            try {
                $this->crafter->start($holder, $recipe, 'k1', $this->skills, $this->forge, $times);
                self::fail('A key makes one craft.');
            } catch (LarpCraftRefused $refused) {
                self::assertSame('The key "k1" already made another craft.', $refused->getMessage());
            }
        }

        $this->expectExceptionObject(InvalidLarpCrafting::because('The key of a craft is 1 to 184 visible ASCII characters, without spaces.'));
        $this->crafter->start($this->smith, 'iron-sword', 'a key', $this->skills, $this->forge);
    }

    public function testATimedCraftCutAfterItsIngredientsWereTakenResumesWithoutTakingThemTwice(): void
    {
        $this->jobs->beforeSave = static fn (): never => throw new RuntimeException('Cut.');

        try {
            $this->crafter->start($this->smith, 'iron-sword', 'k1', $this->skills, $this->forge);
            self::fail('The cut stops the start.');
        } catch (RuntimeException) {
        }

        self::assertSame(2, $this->held('iron'));
        $this->clock->modify('+5 minutes');
        $job = $this->crafter->start($this->smith, 'iron-sword', 'k1', Skills::none(), CraftingContext::onField());

        self::assertSame(2, $this->held('iron'));
        self::assertEquals(new DateTimeImmutable('2027-07-14 10:00:00 UTC'), $job->startedAt);
        self::assertEquals(new DateTimeImmutable('2027-07-14 10:30:00 UTC'), $job->readyAt);
        self::assertEquals([new ItemQuantity('iron', 2)], $job->consumed);
        self::assertSame(['k1/start'], $this->inventory->applied);
    }

    public function testIngredientsTakenForAnotherCraftUnderTheKeyAreNotResumed(): void
    {
        $this->inventory->inventory->apply(new Craft('k2/start', $this->smith, 'iron-sword', 1, [new ItemQuantity('iron', 2)], [], [], [], new DateTimeImmutable('2027-07-14 09:50:00 UTC')));

        $this->expectExceptionObject(LarpCraftRefused::because('The key "k2" already made another craft.'));
        $this->crafter->start($this->smith, 'scroll', 'k2', $this->skills, CraftingContext::downtime());
    }

    public function testAnInstantCraftCutBeforeItWasKeptResumesWithoutCraftingTwice(): void
    {
        $this->jobs->beforeSave = static fn (): never => throw new RuntimeException('Cut.');

        try {
            $this->crafter->start($this->smith, 'healing-potion', 'k1', $this->skills, $this->forge);
            self::fail('The cut stops the start.');
        } catch (RuntimeException) {
        }

        $job = $this->crafter->start($this->smith, 'healing-potion', 'k1', $this->skills, $this->forge);

        self::assertSame(1, $this->held('healing-potion'));
        self::assertSame(JobState::Finished, $job->state);
        self::assertSame(['k1/craft'], $this->inventory->applied);
    }

    public function testAStartRacingAnotherWithTheSameKeyReturnsTheCraftKeptFirst(): void
    {
        $first = null;
        $this->jobs->beforeSave = function (Job $job) use (&$first): void {
            $first = $job;
            $this->jobs->store->save($job);
        };

        $job = $this->crafter->start($this->smith, 'iron-sword', 'k1', $this->skills, $this->forge);

        self::assertSame($first, $job);
        self::assertSame([], $this->events->events);
        self::assertSame(2, $this->held('iron'));
    }

    public function testAStartRacingAnotherCraftUnderTheSameKeyIsRefused(): void
    {
        $this->jobs->beforeSave = function (Job $job): void {
            $this->jobs->store->save(new Job('k1', ResourceReference::of('character', '8'), 'scroll', 1, JobState::Running, [], [], [], [], $job->startedAt, $job->readyAt));
        };

        $this->expectExceptionObject(LarpCraftRefused::because('The key "k1" already made another craft.'));
        $this->crafter->start($this->smith, 'iron-sword', 'k1', $this->skills, $this->forge);
    }

    public function testAConflictThatCannotBeReadIsRefused(): void
    {
        $this->jobs->beforeSave = function (Job $job): void {
            $this->jobs->store->save($job);
            $this->jobs->blind = true;
        };

        try {
            $this->crafter->start($this->smith, 'iron-sword', 'k1', $this->skills, $this->forge);
            self::fail('A conflict that cannot be read is refused.');
        } catch (LarpCraftRefused $larpCraftRefused) {
            self::assertSame('The craft "k1" is in conflict, yet cannot be read.', $larpCraftRefused->getMessage());
            self::assertInstanceOf(JobConflict::class, $larpCraftRefused->getPrevious());
        }
    }

    public function testIngredientsTakenFirstByAnotherRequestAreNotTakenTwice(): void
    {
        $this->inventory->blindFinds = 1;
        $this->inventory->inventory->apply(new Craft('k1/start', $this->smith, 'iron-sword', 1, [new ItemQuantity('iron', 2)], [new ItemQuantity('anvil')], [], [], new DateTimeImmutable('2027-07-14 09:50:00 UTC')));

        $job = $this->crafter->start($this->smith, 'iron-sword', 'k1', $this->skills, $this->forge);

        self::assertSame(2, $this->held('iron'));
        self::assertEquals(new DateTimeImmutable('2027-07-14 09:50:00 UTC'), $job->startedAt);
        self::assertSame([], $this->inventory->applied);
    }

    public function testIngredientsTakenThatCannotBeReadAreRefused(): void
    {
        $this->inventory->blindFinds = 2;
        $this->inventory->inventory->apply(new Craft('k1/start', $this->smith, 'iron-sword', 1, [new ItemQuantity('iron', 2)], [], [], [], new DateTimeImmutable('2027-07-14 09:50:00 UTC')));

        $this->expectExceptionObject(LarpCraftRefused::because('The key "k1/start" is recorded, yet its craft cannot be read.'));
        $this->crafter->start($this->smith, 'iron-sword', 'k1', $this->skills, $this->forge);
    }

    public function testIngredientsGoneBeforeTheyAreTakenAreRefusedInTheLibrarysOwnException(): void
    {
        $vanishing = new readonly class($this->inventory) implements Inventory {
            public function __construct(
                private Inventory $inner,
            ) {
            }

            #[Override]
            public function holdings(ResourceReference $holder): iterable
            {
                return $this->inner->holdings($holder);
            }

            #[Override]
            public function find(string $key): ?Craft
            {
                return null;
            }

            #[Override]
            public function apply(Craft $craft): bool
            {
                throw CraftRefused::because('Gone.');
            }
        };

        try {
            new LarpCrafter(Books::book(), $vanishing, $this->jobs, $this->events, $this->clock)->start($this->smith, 'iron-sword', 'k1', $this->skills, $this->forge);
            self::fail('Items gone are refused.');
        } catch (LarpCraftRefused $larpCraftRefused) {
            self::assertSame('Gone.', $larpCraftRefused->getMessage());
            self::assertInstanceOf(CraftRefused::class, $larpCraftRefused->getPrevious());
        }
    }

    public function testACollectRacingAnotherGivesTheItemsOnce(): void
    {
        $this->crafter->start($this->smith, 'iron-sword', 'k1', $this->skills, $this->forge);
        $this->clock->modify('+30 minutes');
        $other = null;
        $this->jobs->beforeSave = function (Job $job) use (&$other): void {
            $other = $job;
            $this->jobs->store->save($job);
        };

        $job = $this->crafter->collect('k1');

        self::assertSame($other, $job);
        self::assertSame(1, $this->held('iron-sword'));
        self::assertEquals(new CraftFinished('character:7', 'iron-sword', 'k1'), $this->events->events[1]);

        $this->crafter->collect('k1');

        self::assertSame(1, $this->held('iron-sword'));
        self::assertCount(2, $this->events->events);
    }

    public function testAKeyNeverNamesTheStepOfAnotherCraft(): void
    {
        $this->crafter->start($this->smith, 'iron-sword', 'k1', $this->skills, $this->forge);
        $this->crafter->start($this->smith, 'healing-potion', 'k1/finish', $this->skills, $this->forge);

        $this->clock->modify('+30 minutes');

        $job = $this->crafter->collect('k1');

        self::assertSame(JobState::Finished, $job->state);
        self::assertSame(1, $this->held('iron-sword'));
        self::assertSame(['k1/start', 'k1/finish/craft', 'k1/finish'], $this->inventory->applied);
    }

    public function testItemsAreNotTakenAsGivenWhenAnotherCraftHoldsTheFinishKey(): void
    {
        $this->crafter->start($this->smith, 'iron-sword', 'k1', $this->skills, $this->forge);
        $this->inventory->inventory->apply(new Craft('k1/finish', $this->smith, 'iron-sword', 1, [], [], [], [new ItemQuantity('slag')], new DateTimeImmutable('2027-07-14 10:30:00 UTC')));
        $this->clock->modify('+30 minutes');

        try {
            $this->crafter->collect('k1');
            self::fail('Items not given are not taken as given.');
        } catch (LarpCraftRefused $larpCraftRefused) {
            self::assertSame('The key "k1/finish" holds another craft: the items of "k1" are not given.', $larpCraftRefused->getMessage());
        }

        self::assertSame(0, $this->held('iron-sword'));
        self::assertCount(1, $this->events->events);
    }

    public function testAFinishRecordedByAnotherRequestIsTakenAsGiven(): void
    {
        $this->crafter->start($this->smith, 'iron-sword', 'k1', $this->skills, $this->forge);
        $this->clock->modify('+30 minutes');
        $this->inventory->inventory->apply(new Craft('k1/finish', $this->smith, 'iron-sword', 1, [], [], [new ItemQuantity('slag')], [new ItemQuantity('iron-sword')], new DateTimeImmutable('2027-07-14 10:30:00 UTC')));

        self::assertSame(JobState::Finished, $this->crafter->collect('k1')->state);
        self::assertSame(1, $this->held('iron-sword'));
        self::assertCount(1, $this->events->events);
    }

    public function testAFinishThatCannotBeReadIsRefused(): void
    {
        $this->crafter->start($this->smith, 'iron-sword', 'k1', $this->skills, $this->forge);
        $this->clock->modify('+30 minutes');
        $this->inventory->inventory->apply(new Craft('k1/finish', $this->smith, 'iron-sword', 1, [], [], [new ItemQuantity('slag')], [new ItemQuantity('iron-sword')], new DateTimeImmutable('2027-07-14 10:30:00 UTC')));
        $this->inventory->blindFinds = 1;

        $this->expectExceptionObject(LarpCraftRefused::because('The key "k1/finish" is recorded, yet its craft cannot be read.'));
        $this->crafter->collect('k1');
    }

    public function testIngredientsTakenByACraftThatGaveItemsAreNotResumed(): void
    {
        $this->inventory->inventory->apply(new Craft('k1/start', $this->smith, 'iron-sword', 1, [new ItemQuantity('iron', 2)], [], [], [new ItemQuantity('iron-sword')], new DateTimeImmutable('2027-07-14 09:50:00 UTC')));

        $this->expectExceptionObject(LarpCraftRefused::because('The key "k1" already made another craft.'));
        $this->crafter->start($this->smith, 'iron-sword', 'k1', $this->skills, $this->forge);
    }

    public function testIngredientsTakenByACraftThatGaveBackItemsAreNotResumed(): void
    {
        $this->inventory->inventory->apply(new Craft('k1/start', $this->smith, 'iron-sword', 1, [new ItemQuantity('iron', 2)], [], [new ItemQuantity('slag')], [], new DateTimeImmutable('2027-07-14 09:50:00 UTC')));

        $this->expectExceptionObject(LarpCraftRefused::because('The key "k1" already made another craft.'));
        $this->crafter->start($this->smith, 'iron-sword', 'k1', $this->skills, $this->forge);
    }

    public function testACollectRacingAnInterruptionGivesNothing(): void
    {
        $this->crafter->start($this->smith, 'iron-sword', 'k1', $this->skills, $this->forge);
        $this->clock->modify('+30 minutes');
        $this->jobs->beforeSave = function (Job $job): void {
            $this->jobs->store->save($this->jobs->store->find('k1')?->interrupt($this->clock->now()) ?? $job);
        };

        try {
            $this->crafter->collect('k1');
            self::fail('An interrupted craft gives nothing.');
        } catch (LarpCraftRefused $larpCraftRefused) {
            self::assertSame('The craft "k1" is interrupted already.', $larpCraftRefused->getMessage());
            self::assertInstanceOf(JobConflict::class, $larpCraftRefused->getPrevious());
        }

        self::assertSame(0, $this->held('iron-sword'));
    }

    public function testAnInterruptedCraftLosesItsIngredientsAndGivesNothing(): void
    {
        $this->crafter->start($this->smith, 'iron-sword', 'k1', $this->skills, $this->forge);
        $this->clock->modify('+10 minutes');
        $interrupted = $this->crafter->interrupt('k1');

        self::assertSame(JobState::Interrupted, $interrupted->state);
        self::assertSame(2, $interrupted->version);
        self::assertEquals(new DateTimeImmutable('2027-07-14 10:10:00 UTC'), $interrupted->endedAt);
        self::assertSame($interrupted, $this->jobs->find('k1'));
        self::assertSame(2, $this->held('iron'));
        self::assertEquals(new CraftInterrupted('character:7', 'iron-sword', 'k1'), $this->events->events[1]);

        self::assertSame($interrupted, $this->crafter->interrupt('k1'));
        self::assertCount(2, $this->events->events);
        $this->clock->modify('+1 hour');

        try {
            $this->crafter->collect('k1');
            self::fail('An interrupted craft gives nothing.');
        } catch (LarpCraftRefused $larpCraftRefused) {
            self::assertSame('The craft "k1" was interrupted: it gives nothing.', $larpCraftRefused->getMessage());
        }

        self::assertSame(0, $this->held('iron-sword'));
        self::assertSame(['k1/start'], $this->inventory->applied);
    }

    public function testAFinishedCraftIsNotInterrupted(): void
    {
        $this->crafter->start($this->smith, 'healing-potion', 'k1', $this->skills, $this->forge);

        $this->expectExceptionObject(LarpCraftRefused::because('The craft "k1" is finished already.'));
        $this->crafter->interrupt('k1');
    }

    public function testAnInterruptionRacingAnotherReturnsTheCraftInterruptedFirst(): void
    {
        $this->crafter->start($this->smith, 'iron-sword', 'k1', $this->skills, $this->forge);
        $other = null;
        $this->jobs->beforeSave = function (Job $job) use (&$other): void {
            $other = $job;
            $this->jobs->store->save($job);
        };

        $job = $this->crafter->interrupt('k1');

        self::assertSame($other, $job);
        self::assertCount(1, $this->events->events);
    }

    public function testAnInterruptionRacingACollectIsRefused(): void
    {
        $this->crafter->start($this->smith, 'iron-sword', 'k1', $this->skills, $this->forge);
        $this->clock->modify('+30 minutes');
        $this->jobs->beforeSave = function (Job $job): void {
            $this->jobs->store->save($this->jobs->store->find('k1')?->finish($this->clock->now()) ?? $job);
        };

        try {
            $this->crafter->interrupt('k1');
            self::fail('A finished craft is not interrupted.');
        } catch (LarpCraftRefused $larpCraftRefused) {
            self::assertSame('The craft "k1" is finished already.', $larpCraftRefused->getMessage());
            self::assertInstanceOf(JobConflict::class, $larpCraftRefused->getPrevious());
        }
    }

    public function testAnUnknownCraftIsRefused(): void
    {
        foreach ([fn (): Job => $this->crafter->collect('nope'), fn (): Job => $this->crafter->interrupt('nope'), fn (): Job => $this->crafter->job('nope')] as $call) {
            try {
                $call();
                self::fail('An unknown craft is refused.');
            } catch (LarpCraftRefused $refused) {
                self::assertSame('No craft has the key "nope".', $refused->getMessage());
            }
        }
    }

    /**
     * @param array<string, int> $items
     */
    private function put(array $items): void
    {
        foreach ($items as $item => $quantity) {
            $this->inventory->inventory->put($this->smith, $item, $quantity);
        }
    }

    private function held(string $item): int
    {
        return $this->inventory->inventory->quantity($this->smith, $item);
    }
}
