<?php

declare(strict_types=1);

namespace Tilttek\Badges\Tests\Unit\Fixture;

use Override;
use Phil\Resource\ResourceReference;
use Tilttek\Badges\Contract\Wallet;

/**
 * A wallet of the points the test gives each member, that spends once per key.
 */
final class Purse implements Wallet
{
    /**
     * @var array<string, int>
     */
    public array $balances = [];

    /**
     * @var array<string, int>
     */
    public array $earned = [];

    /**
     * @var array<string, array{string, int, string, ?string}>
     */
    public array $spent = [];

    public function balance(string $member): int
    {
        return $this->balances[$member] ?? 0;
    }

    #[Override]
    public function earned(ResourceReference $member, ?string $currency): int
    {
        return $this->earned[$member->toString().'/'.($currency ?? 'points')] ?? 0;
    }

    #[Override]
    public function spend(ResourceReference $member, int $amount, string $key, string $redemption, ?string $currency): bool
    {
        if (isset($this->spent[$key])) {
            return true;
        }

        $balance = $this->balances[$member->toString()] ?? 0;

        if ($balance < $amount) {
            return false;
        }

        $this->balances[$member->toString()] = $balance - $amount;
        $this->spent[$key] = [$member->toString(), $amount, $redemption, $currency];

        return true;
    }
}
