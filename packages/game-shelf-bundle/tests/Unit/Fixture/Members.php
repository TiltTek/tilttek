<?php

declare(strict_types=1);

namespace Tilttek\GameShelfBundle\Tests\Unit\Fixture;

use Override;
use Tilttek\GameShelfBundle\Application\Contract\MemberDirectory;

/**
 * A directory that remembers who read which names.
 */
final class Members implements MemberDirectory
{
    /** @var array<string, string> */
    public array $names = ['ada' => 'Ada <b>', 'bob' => 'Bob'];

    /** @var list<array{?string, list<string>}> the viewer and the members asked for, by call */
    public array $asked = [];

    #[Override]
    public function names(?string $viewer, array $members): array
    {
        $this->asked[] = [$viewer, $members];

        return array_intersect_key($this->names, array_flip($members));
    }
}
