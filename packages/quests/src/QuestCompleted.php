<?php

declare(strict_types=1);

namespace Tilttek\Quests;

use DateTimeImmutable;
use Phil\Resource\ResourceReference;
use Tilttek\Quests\Reward\LargestRemainder;
use Tilttek\Quests\Reward\Share;
use Tilttek\Quests\Reward\Split;

/**
 * A quest accomplished, with the rewards it declares and the members they go to: the member, the winner of a duel,
 * the members of the team who still follow it, or every member whose activity counted towards a challenge of the
 * community. The application gives the rewards through the packages it has, each member their `shares()`.
 */
final readonly class QuestCompleted
{
    /**
     * @param list<ResourceReference>                                    $beneficiaries
     * @param array<string, array{value: int, since: DateTimeImmutable}> $contributors  what each member's activity
     *                                                                                  brought, by member, and when it
     *                                                                                  first counted
     */
    public function __construct(
        public Quest $quest,
        public Completion $completion,
        public array $beneficiaries,
        public array $contributors = [],
    ) {
    }

    /**
     * @return list<Reward>
     */
    public function rewards(): array
    {
        return $this->quest->rewards;
    }

    /**
     * What each beneficiary receives of the reward: its amount each, or, for a split reward, their part of the pot by
     * what their activity brought — a beneficiary whose activity brought nothing receives nothing, unless nobody's
     * did, and then the pot is shared equally.
     *
     * @return list<Share>
     */
    public function shares(Reward $reward): array
    {
        if (!$reward->split instanceof Split) {
            return array_map(static fn (ResourceReference $member): Share => new Share($member, $reward->amount, $reward->amount), $this->beneficiaries);
        }

        $weights = array_map(fn (ResourceReference $member): array => [
            'member' => $member,
            'weight' => $this->contributors[$member->toString()]['value'] ?? 0,
            'since' => $this->contributors[$member->toString()]['since'] ?? null,
        ], $this->beneficiaries);

        usort($weights, static fn (array $a, array $b): int => Split::Earliest === $reward->split
            ? [null === $a['since'], $a['since'], $a['member']->toString()] <=> [null === $b['since'], $b['since'], $b['member']->toString()]
            : $a['member']->toString() <=> $b['member']->toString());

        return LargestRemainder::share($reward->amount, $weights);
    }
}
