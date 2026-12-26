<?php

declare(strict_types=1);

namespace Tilttek\PlayLogBundle\Tests\Unit\Fixture;

use Override;
use Tilttek\PlayLogBundle\Application\Contract\PlayerDirectory;

/**
 * A directory where members block each other and close their account.
 */
final class Players implements PlayerDirectory
{
    /** @var array<string, string> */
    public array $names = ['ada' => 'Ada', 'bob' => 'Bob', 'cleo' => 'Cléo', 'dan' => 'Dan'];

    /** @var list<array{string, string}> the pairs of members who do not see each other */
    public array $blocked = [];

    /** @var list<list<string>> the members asked for, by call */
    public array $asked = [];

    #[Override]
    public function names(array $members, string $viewer): array
    {
        $this->asked[] = $members;

        return array_filter(array_intersect_key($this->names, array_flip($members)), fn (string $member): bool => !$this->blocks($member, $viewer), \ARRAY_FILTER_USE_KEY);
    }

    #[Override]
    public function companions(string $member): array
    {
        return array_filter($this->names, fn (string $other): bool => $other !== $member && !$this->blocks($other, $member), \ARRAY_FILTER_USE_KEY);
    }

    private function blocks(string $member, string $other): bool
    {
        return \in_array([$member, $other], $this->blocked, true) || \in_array([$other, $member], $this->blocked, true);
    }
}
