<?php

declare(strict_types=1);

namespace Tilttek\FanAwards\Tests\Unit\Fixture;

use Closure;
use LogicException;
use Tilttek\FanAwards\Contract\AwardStore;
use Tilttek\FanAwards\Edition;
use Tilttek\FanAwards\Nominee;
use Tilttek\FanAwards\Phase;
use Tilttek\FanAwards\PhaseCount;

/**
 * A store another request reaches while a work runs: the rival given runs once, right after the ballots are read for a
 * count, right before a ballot is written, or right before a nominee is. A lock already held refuses the rival, where
 * one of a database would make it wait.
 */
final class RivalAwardStore implements AwardStore
{
    /**
     * @var array<string, Closure(): void> by method
     */
    private array $rivals = [];

    /**
     * @var array<string, true> by edition
     */
    private array $held = [];

    public function __construct(
        private readonly AwardStore $store,
    ) {
    }

    /**
     * @param 'ballots'|'saveBallot'|'addCandidate' $method
     * @param Closure(): void                       $rival
     */
    public function racing(string $method, Closure $rival): void
    {
        $this->rivals[$method] = $rival;
    }

    public function exclusively(string $edition, Closure $work): mixed
    {
        if (isset($this->held[$edition])) {
            throw new LogicException(\sprintf('A work of the edition "%s" is already running.', $edition));
        }

        $this->held[$edition] = true;

        try {
            return $this->store->exclusively($edition, $work);
        } finally {
            unset($this->held[$edition]);
        }
    }

    public function edition(string $key): ?Edition
    {
        return $this->store->edition($key);
    }

    public function saveEdition(Edition $edition): void
    {
        $this->store->saveEdition($edition);
    }

    public function candidates(string $edition, string $category, Phase $phase): array
    {
        return $this->store->candidates($edition, $category, $phase);
    }

    public function addCandidate(string $edition, string $category, Phase $phase, Nominee $nominee): void
    {
        $this->race('addCandidate');
        $this->store->addCandidate($edition, $category, $phase, $nominee);
    }

    public function replaceCandidate(string $edition, string $category, Nominee $nominee): void
    {
        $this->store->replaceCandidate($edition, $category, $nominee);
    }

    public function ballot(string $edition, string $category, Phase $phase, string $voter): ?array
    {
        return $this->store->ballot($edition, $category, $phase, $voter);
    }

    public function saveBallot(string $edition, string $category, Phase $phase, string $voter, array $choices): void
    {
        $this->race('saveBallot');
        $this->store->saveBallot($edition, $category, $phase, $voter, $choices);
    }

    public function ballots(string $edition, string $category, Phase $phase): iterable
    {
        $ballots = [];

        foreach ($this->store->ballots($edition, $category, $phase) as $ballot) {
            $ballots[] = $ballot;
        }

        $this->race('ballots');

        return $ballots;
    }

    public function saveCount(string $edition, string $category, PhaseCount $count): void
    {
        $this->store->saveCount($edition, $category, $count);
    }

    public function counts(string $edition, string $category): array
    {
        return $this->store->counts($edition, $category);
    }

    public function forget(string $voter): void
    {
        $this->store->forget($voter);
    }

    private function race(string $method): void
    {
        $rival = $this->rivals[$method] ?? null;
        unset($this->rivals[$method]);

        if ($rival instanceof Closure) {
            $rival();
        }
    }
}
