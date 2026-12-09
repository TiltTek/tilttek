<?php

declare(strict_types=1);

namespace Tilttek\LarpCheckin\Tests\Unit\Fixture;

use Override;
use Phil\Checkin\Attendance;
use Phil\Checkin\CheckIn;
use Phil\Checkin\Contract\CheckInLedger;
use Phil\Checkin\ScanId;

/**
 * A ledger where nobody came, that counts the credentials it is asked about at once.
 */
final class CountingLedger implements CheckInLedger
{
    /** @var list<int> */
    public array $asked = [];

    /** @var list<ScanId> */
    public array $found = [];

    #[Override]
    public function attendance(string $credentialId): Attendance
    {
        return Attendance::none();
    }

    #[Override]
    public function attendances(array $credentialIds): array
    {
        $this->asked[] = \count($credentialIds);

        return [];
    }

    #[Override]
    public function find(ScanId $id): ?CheckIn
    {
        $this->found[] = $id;

        return null;
    }

    #[Override]
    public function append(CheckIn $checkIn): bool
    {
        return false;
    }
}
