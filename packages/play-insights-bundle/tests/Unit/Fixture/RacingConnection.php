<?php

declare(strict_types=1);

namespace Tilttek\PlayInsightsBundle\Tests\Unit\Fixture;

use Doctrine\DBAL\Connection;
use Override;

/**
 * A connection on which another request inserts the row of the counts right after an update that found none: the
 * race between two first counts of the same key on the same day.
 */
final class RacingConnection extends Connection
{
    public int $racedTotal = 0;

    #[Override]
    public function executeStatement(string $sql, array $params = [], array $types = []): int|string
    {
        $affected = parent::executeStatement($sql, $params, $types);

        if (0 < $this->racedTotal && 0 === $affected && str_starts_with($sql, 'UPDATE ')) {
            [, $kind, $day, $name, $part, $outcome] = $params;
            $raced = $this->racedTotal;
            $this->racedTotal = 0;
            parent::executeStatement('INSERT INTO tilttek_play_insights_tally (kind, day, name, part, outcome, total) VALUES (?, ?, ?, ?, ?, ?)', [$kind, $day, $name, $part, $outcome, $raced]);
        }

        return $affected;
    }
}
