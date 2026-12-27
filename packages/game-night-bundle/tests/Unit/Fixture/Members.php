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

    /** @var array<string, list<string>> the members a viewer blocked, by viewer */
    public array $blocked = [];

    /** @var list<list<string>> the members asked for, by call */
    public array $asked = [];

    #[Override]
    public function names(array $members, string $viewer): array
    {
        $this->asked[] = $members;

        return array_diff_key(array_intersect_key($this->names + $this->hosts, array_flip($members)), array_flip($this->blocked[$viewer] ?? []));
    }

    #[Override]
    public function hosts(): array
    {
        return $this->hosts;
    }
}
