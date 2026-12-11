<?php

declare(strict_types=1);

namespace Tilttek\Activity\Exception;

use DomainException;
use Tilttek\Activity\Activity;
use Tilttek\Activity\Source;

/**
 * A gesture its verb's rule refuses before it is written: sent by a source the verb does not trust, or with a quantity
 * outside the verb's bounds — a score a forged client inflated, a measure that went down or jumped.
 */
final class RefusedActivity extends DomainException implements ActivityException
{
    public static function untrusted(Activity $activity, Source $source): self
    {
        return new self(\sprintf('The verb "%s" is not recorded from a %s; "%s" is refused.', $activity->verb->value, $source->value, $activity->key->value));
    }

    public static function outOfBounds(Activity $activity, string $reason): self
    {
        return new self(\sprintf('The activity "%s" of the verb "%s" is refused: %s.', $activity->key->value, $activity->verb->value, $reason));
    }
}
