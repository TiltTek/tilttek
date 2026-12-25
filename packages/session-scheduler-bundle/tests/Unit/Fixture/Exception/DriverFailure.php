<?php

declare(strict_types=1);

namespace Tilttek\SessionSchedulerBundle\Tests\Unit\Fixture\Exception;

use Doctrine\DBAL\Driver\Exception;
use Exception as BaseException;
use Override;

/**
 * What a driver throws, to make the exceptions of Doctrine that SQLite never raises.
 */
final class DriverFailure extends BaseException implements Exception
{
    #[Override]
    public function getSQLState(): ?string
    {
        return null;
    }
}
