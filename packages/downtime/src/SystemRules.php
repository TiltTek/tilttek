<?php

declare(strict_types=1);

namespace Tilttek\Downtime;

use Tilttek\Downtime\Exception\InvalidDowntime;
use Tilttek\Downtime\Internal\Identifier;

/**
 * The activities the rules of one game system declare, each key once, in the order given. An activity requires only
 * activities and outcomes the same rules declare, never itself through a chain: no character could begin it.
 */
final readonly class SystemRules
{
    /** The most activities of one system. */
    public const int MAX_ACTIVITIES = 64;

    /** @var array<string, Activity> by key, in the order given */
    private array $byKey;

    /**
     * @param string         $system     the identifier of the game system
     * @param list<Activity> $activities 1 to `MAX_ACTIVITIES`, each key once
     *
     * @throws InvalidDowntime when the identifier is not one, the activities are none or too many, a key comes twice,
     *                         or a requirement names an activity or an outcome not declared, or closes a circle
     */
    public function __construct(public string $system, array $activities)
    {
        Identifier::check($system, 'a system');

        if ([] === $activities || \count($activities) > self::MAX_ACTIVITIES) {
            throw InvalidDowntime::because(\sprintf('The rules of a system declare 1 to %d activities.', self::MAX_ACTIVITIES));
        }

        $byKey = [];

        foreach ($activities as $activity) {
            if (isset($byKey[$activity->key])) {
                throw InvalidDowntime::because(\sprintf('The activity %s comes twice in the rules of the system %s.', $activity->key, $system));
            }

            $byKey[$activity->key] = $activity;
        }

        $this->byKey = $byKey;

        foreach ($activities as $activity) {
            $this->checkRequirements($activity);
        }

        $this->checkChains();
    }

    public function activity(string $key): ?Activity
    {
        return $this->byKey[$key] ?? null;
    }

    /**
     * @return list<Activity> in the order given
     */
    public function activities(): array
    {
        return array_values($this->byKey);
    }

    /**
     * The activities that require this one: the next steps to offer once it is completed.
     *
     * @return list<Activity> in the order given
     */
    public function following(string $activity): array
    {
        return array_values(array_filter(
            $this->byKey,
            static fn (Activity $next): bool => array_any($next->requirements, static fn (Requirement $requirement): bool => $requirement->activity === $activity),
        ));
    }

    /**
     * @throws InvalidDowntime
     */
    private function checkRequirements(Activity $activity): void
    {
        foreach ($activity->requirements as $requirement) {
            if (null === $requirement->activity) {
                continue;
            }

            $required = $this->activity($requirement->activity) ?? throw InvalidDowntime::because(\sprintf('The activity %s requires the activity %s, which the rules of the system %s do not declare.', $activity->key, $requirement->activity, $this->system));

            foreach ($requirement->outcomes as $outcome) {
                if (!$required->outcome($outcome) instanceof Outcome) {
                    throw InvalidDowntime::because(\sprintf('The activity %s requires the outcome %s, which the activity %s does not declare.', $activity->key, $outcome, $required->key));
                }
            }
        }
    }

    /**
     * Sets aside the activities whose requirements are all set aside already, until none is left; those that remain
     * wait for one another.
     *
     * @throws InvalidDowntime
     */
    private function checkChains(): void
    {
        $waiting = $this->byKey;

        do {
            $before = \count($waiting);
            $waiting = array_filter(
                $waiting,
                static fn (Activity $activity): bool => array_any($activity->requirements, static fn (Requirement $requirement): bool => isset($waiting[$requirement->activity ?? ''])),
            );
        } while (\count($waiting) < $before);

        $first = array_key_first($waiting);

        if (null !== $first) {
            throw InvalidDowntime::because(\sprintf('The requirements of the activity %s close a circle in the rules of the system %s.', $first, $this->system));
        }
    }
}
