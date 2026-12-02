<?php

declare(strict_types=1);

namespace Tilttek\ReadingQuestsBundle\Tests\Unit\Fixture;

use Doctrine\DBAL\Driver\Result;
use Override;

/**
 * The result of a statement that touched no row.
 */
final class NoRow implements Result
{
    #[Override]
    public function fetchNumeric(): false
    {
        return false;
    }

    #[Override]
    public function fetchAssociative(): false
    {
        return false;
    }

    #[Override]
    public function fetchOne(): false
    {
        return false;
    }

    #[Override]
    public function fetchAllNumeric(): array
    {
        return [];
    }

    #[Override]
    public function fetchAllAssociative(): array
    {
        return [];
    }

    #[Override]
    public function fetchFirstColumn(): array
    {
        return [];
    }

    #[Override]
    public function rowCount(): int
    {
        return 0;
    }

    #[Override]
    public function columnCount(): int
    {
        return 0;
    }

    #[Override]
    public function free(): void
    {
    }
}
