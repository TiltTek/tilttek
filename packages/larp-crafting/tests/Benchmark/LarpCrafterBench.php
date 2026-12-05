<?php

declare(strict_types=1);

namespace Tilttek\LarpCrafting\Tests\Benchmark;

use DateTimeImmutable;
use Phil\Resource\ResourceReference;
use Psr\Clock\ClockInterface;
use Psr\EventDispatcher\EventDispatcherInterface;
use Tilttek\Crafting\Store\InMemoryInventory;
use Tilttek\LarpCrafting\CardSigner;
use Tilttek\LarpCrafting\CraftingContext;
use Tilttek\LarpCrafting\Job;
use Tilttek\LarpCrafting\LarpCrafter;
use Tilttek\LarpCrafting\LarpRecipeBook;
use Tilttek\LarpCrafting\Skills;
use Tilttek\LarpCrafting\Store\InMemoryJobStore;

/**
 * What the hot paths cost: a book of 1 000 recipes read with their rules, a timed craft of 500 items started and
 * collected, the recipes startable from a book of 1 000, a craft read back from its stored form, and a card signed and
 * checked.
 */
final class LarpCrafterBench
{
    /** @var array{recipes: array<string, array<string, mixed>>} */
    private readonly array $definition;

    private readonly LarpRecipeBook $book;

    /** @var array<string, mixed> */
    private readonly array $stored;

    private readonly CardSigner $signer;

    private readonly ClockInterface $clock;

    private int $craft = 0;

    public function __construct()
    {
        $recipes = [];

        for ($i = 0; $i < 1000; ++$i) {
            $recipes['recipe-'.$i] = [
                'ingredients' => [['tag' => 'metal', 'quantity' => 2], ['item' => 'ore-'.($i % 50)], ['item' => 'anvil', 'consumed' => false]],
                'outputs' => [['item' => 'item-'.$i, 'quantity' => 500]],
                'skills' => ['smithing' => 1 + $i % 20],
                'workshop' => 'forge',
                'minutes' => 1 + $i % 60,
            ];
        }

        $this->definition = ['recipes' => $recipes];
        $this->book = LarpRecipeBook::fromArray($this->definition);
        $this->clock = new class implements ClockInterface {
            public DateTimeImmutable $now;

            public function __construct()
            {
                $this->now = new DateTimeImmutable('2027-07-14 10:00:00 UTC');
            }

            public function now(): DateTimeImmutable
            {
                return $this->now;
            }
        };
        $this->stored = $this->job()->toArray();
        $this->signer = new CardSigner(str_repeat('s', 32));
    }

    public function benchReadBook(): void
    {
        LarpRecipeBook::fromArray($this->definition);
    }

    public function benchStartAndCollect(): void
    {
        $inventory = new InMemoryInventory(['iron' => ['metal']]);
        $holder = ResourceReference::of('character', (string) ++$this->craft);
        $inventory->put($holder, 'iron', 2);
        $inventory->put($holder, 'ore-0');
        $inventory->put($holder, 'anvil');

        $crafter = $this->crafter($inventory, new InMemoryJobStore());
        $job = $crafter->start($holder, 'recipe-0', 'k', Skills::of(['smithing' => 20]), CraftingContext::onField('forge'));
        $this->clock->now = $job->readyAt;
        $crafter->collect('k');
    }

    public function benchStartable(): void
    {
        $inventory = new InMemoryInventory(['iron' => ['metal']]);
        $holder = ResourceReference::of('character', '1');
        $inventory->put($holder, 'iron', 2);
        $inventory->put($holder, 'anvil');

        for ($i = 0; $i < 50; ++$i) {
            $inventory->put($holder, 'ore-'.$i);
        }

        $this->crafter($inventory, new InMemoryJobStore())->startable($holder, Skills::of(['smithing' => 10]), CraftingContext::onField('forge'));
    }

    public function benchReadStoredJob(): void
    {
        Job::fromArray($this->stored);
    }

    public function benchSignAndCheckACard(): void
    {
        $code = $this->signer->sign('0123456789AB', 'item-1');
        $this->signer->check('0123456789AB', 'item-1', null, $code, $this->clock->now());
    }

    private function crafter(InMemoryInventory $inventory, InMemoryJobStore $jobs): LarpCrafter
    {
        return new LarpCrafter($this->book, $inventory, $jobs, new class implements EventDispatcherInterface {
            public function dispatch(object $event): object
            {
                return $event;
            }
        }, $this->clock);
    }

    private function job(): Job
    {
        $at = new DateTimeImmutable('2027-07-14 10:00:00 UTC');

        return Job::fromArray([
            'key' => 'k1', 'holder' => 'character:7', 'recipe' => 'recipe-0', 'times' => 1, 'state' => 'running',
            'consumed' => [['item' => 'iron', 'quantity' => 2], ['item' => 'ore-0', 'quantity' => 1]], 'used' => [['item' => 'anvil', 'quantity' => 1]],
            'returned' => [], 'produced' => [['item' => 'item-0', 'quantity' => 500]],
            'started_at' => $at->format(Job::DATE_FORMAT), 'ready_at' => $at->modify('+1 minute')->format(Job::DATE_FORMAT), 'ended_at' => null,
            'evolved' => null, 'version' => 1,
        ]);
    }
}
