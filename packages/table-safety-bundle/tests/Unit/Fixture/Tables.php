<?php

declare(strict_types=1);

namespace Tilttek\TableSafetyBundle\Tests\Unit\Fixture;

use Override;
use Phil\Resource\ResourceReference;
use Tilttek\TableSafetyBundle\Application\Contract\TableAccess;
use Tilttek\TableSafetyBundle\Application\Contract\TableSessions;

/**
 * The tables of a test: the viewer takes part in `table:7` under the reference the test sets, and runs it when the
 * test says so; its sessions are those the test lists, and every participant took part in them.
 */
final class Tables implements TableAccess, TableSessions
{
    public ?string $participant = 'member:ana';

    /** @var list<string> */
    public array $sessions = ['s1'];

    public bool $gameMaster = false;

    #[Override]
    public function participant(ResourceReference $table): ?ResourceReference
    {
        return 'table:7' === $table->toString() && null !== $this->participant ? ResourceReference::fromString($this->participant) : null;
    }

    #[Override]
    public function isGameMaster(ResourceReference $table): bool
    {
        return 'table:7' === $table->toString() && $this->gameMaster;
    }

    #[Override]
    public function tookPart(ResourceReference $table, string $session, ResourceReference $participant): bool
    {
        return 'table:7' === $table->toString() && \in_array($session, $this->sessions, true);
    }
}
