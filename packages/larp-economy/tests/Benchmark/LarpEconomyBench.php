<?php

declare(strict_types=1);

namespace Tilttek\LarpEconomy\Tests\Benchmark;

use DateTimeImmutable;
use Phil\Resource\ResourceReference;
use Psr\Clock\ClockInterface;
use Psr\EventDispatcher\EventDispatcherInterface;
use Tilttek\LarpEconomy\CoinSystem;
use Tilttek\LarpEconomy\Donation\LotMatcher;
use Tilttek\LarpEconomy\Donation\Pledge;
use Tilttek\LarpEconomy\Economy;
use Tilttek\LarpEconomy\Holder;
use Tilttek\Points\Ledger\InMemoryLedger;

/**
 * What the hot paths cost: the largest match (200 pledges of 1 000 lots, 10 000 units), a coin system read and an
 * amount split, coins struck then paid, and a pledge read back from its stored form.
 */
final class LarpEconomyBench
{
    /** @var list<Pledge> */
    private readonly array $pledges;

    /** @var array<string, mixed> */
    private readonly array $stored;

    private readonly Economy $economy;

    private readonly Holder $aria;

    private readonly Holder $merchant;

    private int $movement = 0;

    public function __construct()
    {
        $pledges = [];
        $at = new DateTimeImmutable('2027-07-01 10:00:00 UTC');

        for ($i = 0; $i < LotMatcher::MAX_PLEDGES; ++$i) {
            // Lots of 13 to 37 units: the match fills one row per pledge whatever it finds.
            $pledges[] = new Pledge('p'.$i, 'ribbons', ResourceReference::of('character', (string) $i), 13 + $i % 25, 1000, false, $at->modify('+'.$i.' minutes'));
        }

        $this->pledges = $pledges;
        $this->stored = $pledges[0]->accept(13)->toArray();
        $clock = new class implements ClockInterface {
            public function now(): DateTimeImmutable
            {
                return new DateTimeImmutable('2027-07-14 10:00:00 UTC');
            }
        };
        $dispatcher = new class implements EventDispatcherInterface {
            public function dispatch(object $event): object
            {
                return $event;
            }
        };
        $this->economy = new Economy(new InMemoryLedger(), $clock, $dispatcher, $this->system());
        $this->aria = Holder::character(ResourceReference::of('character', '7'));
        $this->merchant = Holder::npc('merchant');
    }

    public function benchLargestMatch(): void
    {
        new LotMatcher()->match(10_000, ...$this->pledges);
    }

    public function benchReadSystemAndSplit(): void
    {
        $this->system()->split(987_654_321);
    }

    public function benchMintAndPay(): void
    {
        $key = 'm'.++$this->movement;
        $this->economy->mint($this->aria, 100, $key.'/mint');
        $this->economy->pay($this->aria, $this->merchant, 30, $key.'/pay');
    }

    public function benchReadStoredPledge(): void
    {
        Pledge::fromArray($this->stored);
    }

    private function system(): CoinSystem
    {
        return CoinSystem::fromArray(['currency' => 'crowns', 'coins' => ['platinum' => 1000, 'gold' => 100, 'silver' => 10, 'copper' => 1]]);
    }
}
