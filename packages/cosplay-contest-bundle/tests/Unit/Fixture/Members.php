<?php

declare(strict_types=1);

namespace Tilttek\CosplayContestBundle\Tests\Unit\Fixture;

use Override;
use Tilttek\CosplayContestBundle\Application\Contract\ContestantDirectory;

/**
 * The members of the tests; a closed account loses its name and is offered no more.
 */
final class Members implements ContestantDirectory
{
    /** @var array<array-key, string> */
    public array $names = ['ada' => 'Ada <b>', 'bob' => 'Bob', 'cleo' => 'Cleo', 'dan' => 'Dan', '42' => 'Forty-two', 'jo' => 'Jo', 'kim' => 'Kim', 'lou' => 'Lou', 'tess' => 'Tess'];

    /** @var list<string> those a member blocked: no longer offered, still named */
    public array $blocked = [];

    #[Override]
    public function names(array $members): array
    {
        return array_intersect_key($this->names, array_flip($members));
    }

    #[Override]
    public function companions(string $member): array
    {
        return array_diff_key($this->names, array_flip([$member, 'jo', 'kim', 'lou', 'tess', ...$this->blocked]));
    }

    #[Override]
    public function judges(string $contest): array
    {
        return array_intersect_key($this->names, array_flip(['jo', 'kim', 'lou', '42']));
    }
}
