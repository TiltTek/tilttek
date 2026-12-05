<?php

declare(strict_types=1);

namespace Tilttek\LarpCrafting\Tests\Unit;

use DateTimeImmutable;
use Phil\Resource\InvalidResource;
use Phil\Resource\ResourceReference;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tilttek\Crafting\Exception\InvalidRecipe;
use Tilttek\Crafting\ItemQuantity;
use Tilttek\LarpCrafting\Exception\InvalidLarpCrafting;
use Tilttek\LarpCrafting\Exception\LarpCraftRefused;
use Tilttek\LarpCrafting\Job;
use Tilttek\LarpCrafting\JobState;

#[CoversClass(Job::class)]
#[CoversClass(JobState::class)]
final class JobTest extends TestCase
{
    public function testARunningCraftIsReadyOnceItsGameTimeHasPassed(): void
    {
        $job = self::running();

        self::assertTrue($job->isRunning());
        self::assertFalse($job->isInstant());
        self::assertFalse($job->isReady(new DateTimeImmutable('2027-07-14 10:29:59.999999 UTC')));
        self::assertTrue($job->isReady(new DateTimeImmutable('2027-07-14 10:30:00 UTC')));
        self::assertTrue($job->isFor(ResourceReference::of('character', '7'), 'iron-sword', 1));
        self::assertFalse($job->isFor(ResourceReference::of('character', '8'), 'iron-sword', 1));
        self::assertFalse($job->isFor(ResourceReference::of('character', '7'), 'scroll', 1));
        self::assertFalse($job->isFor(ResourceReference::of('character', '7'), 'iron-sword', 2));
    }

    public function testAFinishedCraftIsOneVersionLaterAndNoLongerRunning(): void
    {
        $at = new DateTimeImmutable('2027-07-14 11:00:00 UTC');
        $finished = self::running()->finish($at);

        self::assertSame(JobState::Finished, $finished->state);
        self::assertSame(2, $finished->version);
        self::assertEquals($at, $finished->endedAt);
        self::assertFalse($finished->isRunning());
        self::assertFalse($finished->isReady($at));
        self::assertEquals(self::running()->produced, $finished->produced);
        self::assertSame('sharp-blade', $finished->evolved);
    }

    public function testACraftIsNotFinishedBeforeItIsReady(): void
    {
        $this->expectExceptionObject(LarpCraftRefused::because('The craft "k1" is ready at 2027-07-14T10:30:00+00:00.'));
        self::running()->finish(new DateTimeImmutable('2027-07-14 10:10:00 UTC'));
    }

    public function testAnEndedCraftEndsOnce(): void
    {
        $at = new DateTimeImmutable('2027-07-14 11:00:00 UTC');

        foreach ([static fn (): Job => self::running()->finish($at)->finish($at), static fn (): Job => self::running()->interrupt($at)->interrupt($at), static fn (): Job => self::running()->finish($at)->interrupt($at)] as $twice) {
            try {
                $twice();
                self::fail('An ended craft ends once.');
            } catch (LarpCraftRefused $refused) {
                self::assertMatchesRegularExpression('/^The craft "k1" is (finished|interrupted) already\.$/', $refused->getMessage());
            }
        }
    }

    public function testAnInterruptedCraftEndsWhenInterrupted(): void
    {
        $interrupted = self::running()->interrupt(new DateTimeImmutable('2027-07-14 10:05:00 UTC'));

        self::assertSame(JobState::Interrupted, $interrupted->state);
        self::assertSame(2, $interrupted->version);
        self::assertEquals(new DateTimeImmutable('2027-07-14 10:05:00 UTC'), $interrupted->endedAt);
    }

    public function testAnEndIsNeverBeforeTheStartEvenWhenTheClockWentBack(): void
    {
        $interrupted = self::running()->interrupt(new DateTimeImmutable('2027-07-14 09:00:00 UTC'));

        self::assertEquals(new DateTimeImmutable('2027-07-14 10:00:00 UTC'), $interrupted->endedAt);
    }

    public function testACraftThatTakesNoTimeIsInstant(): void
    {
        $at = new DateTimeImmutable('2027-07-14 10:00:00 UTC');

        self::assertTrue(new Job('k2', ResourceReference::of('character', '7'), 'healing-potion', 1, JobState::Finished, [], [], [], [new ItemQuantity('healing-potion')], $at, $at, $at)->isInstant());
    }

    public function testTheStoredFormIsReadBackToTheSameCraft(): void
    {
        $job = self::running();
        $stored = $job->toArray();

        self::assertSame([
            'key' => 'k1',
            'holder' => 'character:7',
            'recipe' => 'iron-sword',
            'times' => 1,
            'state' => 'running',
            'consumed' => [['item' => 'iron', 'quantity' => 2]],
            'used' => [['item' => 'anvil', 'quantity' => 1]],
            'returned' => [['item' => 'slag', 'quantity' => 1]],
            'produced' => [['item' => 'iron-sword', 'quantity' => 1]],
            'started_at' => '2027-07-14T10:00:00.000000+00:00',
            'ready_at' => '2027-07-14T10:30:00.000000+00:00',
            'ended_at' => null,
            'evolved' => 'sharp-blade',
            'version' => 1,
        ], $stored);
        self::assertEquals($job, Job::fromArray($stored));

        $many = ['consumed' => [['item' => 'iron', 'quantity' => 2], ['item' => 'wood', 'quantity' => 1]]] + $stored;
        self::assertSame($many['consumed'], Job::fromArray($many)->toArray()['consumed']);

        $finished = $job->finish(new DateTimeImmutable('2027-07-14 13:00:00.123456+02:00'));
        self::assertSame('2027-07-14T13:00:00.123456+02:00', $finished->toArray()['ended_at']);
        self::assertEquals($finished, Job::fromArray($finished->toArray()));
        self::assertSame($finished->toArray(), Job::fromArray(array_reverse($finished->toArray(), true))->toArray());
    }

    /**
     * @return iterable<string, array{array<string, mixed>, string}>
     */
    public static function storedForms(): iterable
    {
        $stored = self::running()->toArray();
        $shape = 'A stored craft names its key, holder and recipe in texts, its repetitions and version in integers, and its state "running", "finished" or "interrupted".';
        $items = 'The items of a stored craft are lists of items and quantities.';
        $dates = 'The dates of a stored craft are RFC 3339 with microseconds, as 2027-07-14T16:30:00.000000+02:00.';

        yield 'a key missing' => [array_diff_key($stored, ['evolved' => true]), 'A stored craft has exactly the keys key, holder, recipe, times, state, consumed, used, returned, produced, started_at, ready_at, ended_at, evolved, version.'];
        yield 'a key more' => [[...$stored, 'extra' => 1], 'A stored craft has exactly the keys key, holder, recipe, times, state, consumed, used, returned, produced, started_at, ready_at, ended_at, evolved, version.'];
        yield 'key as number' => [['key' => 1] + $stored, $shape];
        yield 'holder as number' => [['holder' => 1] + $stored, $shape];
        yield 'recipe as number' => [['recipe' => 1] + $stored, $shape];
        yield 'times as text' => [['times' => '1'] + $stored, $shape];
        yield 'unknown state' => [['state' => 'paused'] + $stored, $shape];
        yield 'state as number' => [['state' => 1] + $stored, $shape];
        yield 'evolved as number' => [['evolved' => 1] + $stored, $shape];
        yield 'version as text' => [['version' => '1'] + $stored, $shape];
        yield 'items not a list' => [['consumed' => ['a' => ['item' => 'iron', 'quantity' => 1]]] + $stored, $items];
        yield 'items as text' => [['used' => 'anvil'] + $stored, $items];
        yield 'an item as text' => [['returned' => ['slag']] + $stored, $items];
        yield 'an item key more' => [['produced' => [['item' => 'x', 'quantity' => 1, 'tag' => 'y']]] + $stored, $items];
        yield 'an item keys swapped' => [['produced' => [['quantity' => 1, 'item' => 'x']]] + $stored, $items];
        yield 'an item as number' => [['produced' => [['item' => 1, 'quantity' => 1]]] + $stored, $items];
        yield 'a quantity as text' => [['produced' => [['item' => 'x', 'quantity' => '1']]] + $stored, $items];
        yield 'a quantity of zero' => [['produced' => [['item' => 'x', 'quantity' => 0]]] + $stored, 'The quantity of "x" is 1 to 99900; it is 0.'];
        yield 'a date without microseconds' => [['started_at' => '2027-07-14T10:00:00+00:00'] + $stored, $dates];
        yield 'a date as number' => [['ready_at' => 1] + $stored, $dates];
        yield 'a date that overflows' => [['ready_at' => '2027-02-30T10:00:00.000000+00:00'] + $stored, $dates];
        yield 'an end as text' => [['ended_at' => 'soon'] + $stored, $dates];
        yield 'a holder without kind' => [['holder' => '7'] + $stored, '"7" is not a resource reference of the form "kind:identifier".'];
    }

    /**
     * @param array<string, mixed> $stored
     */
    #[DataProvider('storedForms')]
    public function testAStoredFormOutOfItsShapeIsRefused(array $stored, string $refusal): void
    {
        $this->expectExceptionObject(InvalidLarpCrafting::because($refusal));
        Job::fromArray($stored);
    }

    public function testTheRefusalsOfTheStoredFormKeepTheirCause(): void
    {
        foreach ([[['holder' => 'x'] + self::running()->toArray(), InvalidResource::class], [['produced' => [['item' => 'X', 'quantity' => 1]]] + self::running()->toArray(), InvalidRecipe::class]] as [$stored, $cause]) {
            try {
                Job::fromArray($stored);
                self::fail('The stored form is refused.');
            } catch (InvalidLarpCrafting $invalid) {
                self::assertInstanceOf($cause, $invalid->getPrevious());
            }
        }
    }

    /**
     * @return iterable<string, array{callable(): Job, string}>
     */
    public static function bounds(): iterable
    {
        $holder = ResourceReference::of('character', '7');
        $at = new DateTimeImmutable('2027-07-14 10:00:00 UTC');
        $before = new DateTimeImmutable('2027-07-14 09:59:59 UTC');

        yield 'no repetition' => [static fn (): Job => new Job('k', $holder, 'r', 0, JobState::Running, [], [], [], [], $at, $at), 'A craft repeats its recipe 1 to 100 times; "k" repeats it 0 times.'];
        yield 'too many repetitions' => [static fn (): Job => new Job('k', $holder, 'r', 101, JobState::Running, [], [], [], [], $at, $at), 'A craft repeats its recipe 1 to 100 times; "k" repeats it 101 times.'];
        yield 'ready before it starts' => [static fn (): Job => new Job('k', $holder, 'r', 1, JobState::Running, [], [], [], [], $at, $before), 'The craft "k" is ready and ends after it starts.'];
        yield 'ended before it starts' => [static fn (): Job => new Job('k', $holder, 'r', 1, JobState::Finished, [], [], [], [], $at, $at, $before), 'The craft "k" is ready and ends after it starts.'];
        yield 'running with an end' => [static fn (): Job => new Job('k', $holder, 'r', 1, JobState::Running, [], [], [], [], $at, $at, $at), 'The craft "k" has an end once finished or interrupted, and only then.'];
        yield 'finished without an end' => [static fn (): Job => new Job('k', $holder, 'r', 1, JobState::Finished, [], [], [], [], $at, $at), 'The craft "k" has an end once finished or interrupted, and only then.'];
        yield 'version zero' => [static fn (): Job => new Job('k', $holder, 'r', 1, JobState::Running, [], [], [], [], $at, $at, version: 0), 'The version of the craft "k" is 1 or more; it is 0.'];
        yield 'evolved out of shape' => [static fn (): Job => new Job('k', $holder, 'r', 1, JobState::Running, [], [], [], [], $at, $at, evolved: 'X'), 'The code of an item is 1 to 96 lowercase letters, digits, "_", "-" or single dots between them, starting with a letter; "X" is not.'];
        yield 'recipe out of shape' => [static fn (): Job => new Job('k', $holder, 'R', 1, JobState::Running, [], [], [], [], $at, $at), 'The code of a recipe is 1 to 96 lowercase letters, digits, "_", "-" or single dots between them, starting with a letter; "R" is not.'];
        yield 'key out of shape' => [static fn (): Job => new Job('a key', $holder, 'r', 1, JobState::Running, [], [], [], [], $at, $at), 'The key of a craft is 1 to 184 visible ASCII characters, without spaces.'];
    }

    /**
     * @param callable(): Job $make
     */
    #[DataProvider('bounds')]
    public function testACraftOutOfItsBoundsIsRefused(callable $make, string $refusal): void
    {
        $this->expectExceptionObject(InvalidLarpCrafting::because($refusal));
        $make();
    }

    public function testTheBoundsThemselvesAreAccepted(): void
    {
        $holder = ResourceReference::of('character', '7');
        $at = new DateTimeImmutable('2027-07-14 10:00:00 UTC');

        self::assertSame(100, new Job('k', $holder, 'r', 100, JobState::Running, [], [], [], [], $at, $at)->times);
        self::assertSame(1, new Job('k', $holder, 'r', 1, JobState::Interrupted, [], [], [], [], $at, $at, $at)->times);
    }

    private static function running(): Job
    {
        return new Job(
            'k1',
            ResourceReference::of('character', '7'),
            'iron-sword',
            1,
            JobState::Running,
            [new ItemQuantity('iron', 2)],
            [new ItemQuantity('anvil')],
            [new ItemQuantity('slag')],
            [new ItemQuantity('iron-sword')],
            new DateTimeImmutable('2027-07-14 10:00:00 UTC'),
            new DateTimeImmutable('2027-07-14 10:30:00 UTC'),
            null,
            'sharp-blade',
        );
    }
}
