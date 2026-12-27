<?php

declare(strict_types=1);

namespace Tilttek\Downtime\Exception;

use DomainException;
use Tilttek\Downtime\Requirement;

/**
 * The character does not meet the requirements of the activity: it chooses it once it does, or the game master waives
 * them.
 */
final class RequirementsUnmet extends DomainException implements DowntimeException
{
    /**
     * @param list<Requirement> $requirements those not met
     */
    public function __construct(string $message, public readonly array $requirements)
    {
        parent::__construct($message);
    }

    /**
     * @param list<Requirement> $requirements those not met
     */
    public static function of(string $character, string $activity, array $requirements): self
    {
        $keys = array_map(static fn (Requirement $requirement): string => $requirement->activity ?? $requirement->measure.' '.$requirement->minimum, $requirements);

        return new self(\sprintf('The character %s does not meet what the activity %s requires: %s.', $character, $activity, implode(', ', $keys)), $requirements);
    }
}
