<?php

declare(strict_types=1);

namespace Tilttek\GameNightBundle\Tests\Unit\Fixture;

use Override;
use Tilttek\GameNightBundle\Application\Contract\MemberDirectory;

/**
 * A directory that counts what it is asked.
 */
final class Members implements MemberDirectory
{
    /** @var array<string, string> */
    public array $names = ['ada' => 'Ada', 'bob' => 'Bob', 'cleo' => 'Cléo', 'dan' => 'Dan'];

    /** @var array<string, string> */
    public array $hosts = ['hal' => 'Hal', 'ivy' => 'Ivy'];

    /** @var list<list<string>> the members asked for, by call */
    public array $asked = [];

    #[Override]
    public function names(array $members): array
    {
        $this->asked[] = $members;

        return array_intersect_key($this->names + $this->hosts, array_flip($members));
    }

    #[Override]
    public function hosts(): array
    {
        return $this->hosts;
    }
}
