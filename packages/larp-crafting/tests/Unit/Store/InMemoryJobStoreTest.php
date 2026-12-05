<?php

declare(strict_types=1);

namespace Tilttek\LarpCrafting\Tests\Unit\Store;

use DateTimeImmutable;
use Phil\Resource\ResourceReference;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Tilttek\LarpCrafting\Exception\JobConflict;
use Tilttek\LarpCrafting\Job;
use Tilttek\LarpCrafting\JobState;
use Tilttek\LarpCrafting\Store\InMemoryJobStore;

#[CoversClass(InMemoryJobStore::class)]
#[CoversClass(JobConflict::class)]
final class InMemoryJobStoreTest extends TestCase
{
    public function testACraftIsSavedOverTheVersionItCameFrom(): void
    {
        $store = new InMemoryJobStore();
        $job = $this->job('k1', '7', '10:30');

        self::assertNull($store->find('k1'));
        $store->save($job);
        self::assertSame($job, $store->find('k1'));

        $finished = $job->finish(new DateTimeImmutable('2027-07-14 11:00:00 UTC'));
        $store->save($finished);
        self::assertSame($finished, $store->find('k1'));
    }

    public function testASaveOverAnotherVersionIsAConflict(): void
    {
        $store = new InMemoryJobStore();
        $store->save($this->job('k1', '7', '10:30'));

        $this->expectExceptionObject(JobConflict::at('k1', 0, 1));
        $store->save($this->job('k1', '7', '10:30'));
    }

    public function testANewCraftIsSavedAtVersion1(): void
    {
        $finished = $this->job('k1', '7', '10:30')->finish(new DateTimeImmutable('2027-07-14 11:00:00 UTC'));

        $this->expectExceptionObject(new JobConflict('The craft "k1" is at version 0, not 1.'));
        new InMemoryJobStore()->save($finished);
    }

    public function testTheRunningCraftsOfAHolderComeTheEarliestReadyFirst(): void
    {
        $store = new InMemoryJobStore();
        $store->save($this->job('late', '7', '12:00'));
        $store->save($this->job('early', '7', '10:15'));
        $store->save($this->job('other', '8', '10:00'));

        $done = $this->job('done', '7', '10:00');
        $store->save($done);
        $store->save($done->finish(new DateTimeImmutable('2027-07-14 11:00:00 UTC')));
        $store->save($this->job('middle', '7', '11:00'));

        self::assertSame(['early', 'middle', 'late'], array_map(static fn (Job $job): string => $job->key, $store->running(ResourceReference::of('character', '7'))));
        self::assertSame([], $store->running(ResourceReference::of('character', '9')));
    }

    private function job(string $key, string $character, string $ready): Job
    {
        return new Job($key, ResourceReference::of('character', $character), 'iron-sword', 1, JobState::Running, [], [], [], [], new DateTimeImmutable('2027-07-14 10:00:00 UTC'), new DateTimeImmutable('2027-07-14 '.$ready.':00 UTC'));
    }
}
