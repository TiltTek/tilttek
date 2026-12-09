<?php

declare(strict_types=1);

namespace Tilttek\LarpCheckin\Tests\Unit\Fixture;

use Override;
use Tilttek\LarpCheckin\Contract\Roster;
use Tilttek\LarpCheckin\Participant;

/**
 * A roster read from a list, as a generator: whatever it holds, twice or too many.
 */
final readonly class ListRoster implements Roster
{
    /**
     * @param list<Participant> $participants
     */
    public function __construct(private array $participants)
    {
    }

    #[Override]
    public function find(string $credentialId): ?Participant
    {
        return null;
    }

    #[Override]
    public function all(): iterable
    {
        yield from $this->participants;
    }
}
