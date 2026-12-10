<?php

declare(strict_types=1);

namespace Tilttek\CampaignStats\Store;

use DateTimeImmutable;
use Tilttek\CampaignStats\Contract\CampaignSource;
use Tilttek\CampaignStats\Guard;
use Tilttek\CampaignStats\Milestone;
use Tilttek\CampaignStats\Period;
use Tilttek\CampaignStats\Roll;
use Tilttek\CampaignStats\Session;

/**
 * The source of the tests and the examples: a campaign kept in memory.
 *
 * A roll carries no date, so it is given with the moment it was rolled at, for the period to filter it.
 */
final class InMemoryCampaignSource implements CampaignSource
{
    /** @var array<string, list<Session>> */
    private array $sessions = [];

    /** @var array<string, list<Milestone>> */
    private array $milestones = [];

    /** @var array<string, list<array{DateTimeImmutable, Roll}>> */
    private array $rolls = [];

    public function addSession(string $campaign, Session $session): self
    {
        $this->sessions[Guard::identifier($campaign, 'A campaign')][] = $session;

        return $this;
    }

    public function addMilestone(string $campaign, Milestone $milestone): self
    {
        $this->milestones[Guard::identifier($campaign, 'A campaign')][] = $milestone;

        return $this;
    }

    public function addRoll(string $campaign, DateTimeImmutable $at, Roll $roll): self
    {
        $this->rolls[Guard::identifier($campaign, 'A campaign')][] = [$at, $roll];

        return $this;
    }

    public function sessions(string $campaign, ?Period $period): iterable
    {
        foreach ($this->sessions[$campaign] ?? [] as $session) {
            if (!$period instanceof Period || $period->contains($session->on)) {
                yield $session;
            }
        }
    }

    public function milestones(string $campaign, ?Period $period): iterable
    {
        foreach ($this->milestones[$campaign] ?? [] as $milestone) {
            if (!$period instanceof Period || $period->contains($milestone->on)) {
                yield $milestone;
            }
        }
    }

    public function rolls(string $campaign, ?Period $period): iterable
    {
        foreach ($this->rolls[$campaign] ?? [] as [$at, $roll]) {
            if (!$period instanceof Period || $period->contains($at)) {
                yield $roll;
            }
        }
    }
}
