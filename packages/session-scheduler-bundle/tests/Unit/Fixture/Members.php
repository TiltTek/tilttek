<?php

declare(strict_types=1);

namespace Tilttek\SessionSchedulerBundle\Tests\Unit\Fixture;

use Override;
use Tilttek\SessionSchedulerBundle\Application\Contract\MemberDirectory;

/**
 * The names of a few members, and how often they were asked.
 */
final class Members implements MemberDirectory
{
    /** @var array<string, string> */
    public array $names = ['gm' => 'Greta', 'ada' => 'Ada', 'bob' => 'Bob', 'sub' => 'Suzie', 'other' => 'Otto', 'eve' => 'Eve'];

    public int $asked = 0;

    /** @var array<mixed> what was asked last */
    public array $last = [];

    #[Override]
    public function names(array $members): array
    {
        ++$this->asked;
        $this->last = $members;

        return array_intersect_key($this->names, array_flip($members));
    }
}
