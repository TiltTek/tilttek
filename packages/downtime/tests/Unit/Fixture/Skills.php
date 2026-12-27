<?php

declare(strict_types=1);

namespace Tilttek\Downtime\Tests\Unit\Fixture;

use Override;
use Tilttek\Downtime\Contract\Measures;

/**
 * The measures of the tests, by campaign, character and key.
 */
final class Skills implements Measures
{
    /**
     * @param array<string, int> $values by `campaign character measure`
     */
    public function __construct(public array $values = [])
    {
    }

    #[Override]
    public function measure(string $campaign, string $character, string $measure): int
    {
        return $this->values[$campaign.' '.$character.' '.$measure] ?? 0;
    }
}
