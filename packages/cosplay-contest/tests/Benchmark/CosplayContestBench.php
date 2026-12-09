<?php

declare(strict_types=1);

namespace Tilttek\CosplayContest\Tests\Benchmark;

use DateTimeImmutable;
use Phil\ProposalReview\Standing;
use Tilttek\CosplayContest\Awards;
use Tilttek\CosplayContest\Contest;
use Tilttek\CosplayContest\ContestCodec;
use Tilttek\CosplayContest\Division;
use Tilttek\CosplayContest\Entry;
use Tilttek\CosplayContest\PublicVote;
use Tilttek\CosplayContest\Registrations;
use Tilttek\CosplayContest\RunningOrder;
use Tilttek\CosplayContest\Status;
use Tilttek\CosplayContest\Vote;

/**
 * What the hot paths cost on a full contest: 5 000 entries in 20 divisions, groups of four for one in five; read back
 * from the stored form, one more entry registered, the running order drawn and its slots computed, and the awards; and
 * the count of 20 000 public votes on a ballot of the 100 entries of a division that went on stage.
 */
final readonly class CosplayContestBench
{
    private Registrations $registrations;

    /** @var array<mixed> */
    private array $stored;

    /** @var array<string, list<Standing>> */
    private array $standings;

    private PublicVote $vote;

    /** @var list<Vote> */
    private array $votes;

    public function __construct()
    {
        $divisions = array_map(static fn (int $d): Division => new Division('d'.$d, 'Division '.$d, maxStageSeconds: 240), range(0, 19));
        $contest = new Contest('bench', 'Bench', $divisions, new DateTimeImmutable('2027-01-01T00:00:00+00:00'), new DateTimeImmutable('2028-01-01T00:00:00+00:00'), 10);
        $entries = [];
        $standings = [];

        for ($i = 0; $i < 4_999; ++$i) {
            $people = 0 === $i % 5 ? ['p'.$i, 'p'.($i + 1), 'p'.($i + 2), 'p'.($i + 3)] : ['p'.$i];
            $entry = Entry::of('e'.$i, 'd'.($i % 20), $people, 'Character '.$i, 'Work '.$i)->withStageSeconds(60 + $i % 120)->withMusic('upload-'.$i);
            $entries[] = [$entry, Status::Registered];
            $standings[$entry->division][] = new Standing($entry->id, 3, ($i % 97) / 96, true, null);
        }

        $this->standings = $standings;
        $this->registrations = Registrations::restore($contest, $entries);
        $this->stored = new ContestCodec()->toArray($this->registrations);
        // The first 100 entries of the first division went on stage.
        $this->vote = PublicVote::onStage(RunningOrder::of($this->registrations, array_map(static fn (int $k): string => 'e'.(20 * $k), range(0, 99))));
        $this->votes = array_map(static fn (int $i): Vote => new Vote('badge-'.$i, 'e'.(20 * ($i * 7 % 100))), range(0, 19_999));
    }

    public function benchReadBack(): void
    {
        new ContestCodec()->fromArray($this->stored);
    }

    public function benchRegisterInAFullContest(): void
    {
        $this->registrations->register(Entry::of('last', 'd0', ['p-last'], 'Last', 'Work'), new DateTimeImmutable('2027-06-01T00:00:00+00:00'));
    }

    public function benchDrawAndSlots(): int
    {
        return \count(RunningOrder::draw($this->registrations, 'bench')->slots());
    }

    public function benchAwards(): void
    {
        Awards::decide($this->registrations, $this->standings);
    }

    public function benchCountPublicVotes(): void
    {
        $this->vote->count($this->votes);
    }
}
