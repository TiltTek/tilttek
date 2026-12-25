<?php

declare(strict_types=1);

namespace Tilttek\LookingForGroupBundle\Tests\Benchmark;

use DateTimeImmutable;
use DateTimeZone;
use Phil\Listings\Contract\BlockList;
use Phil\Listings\Contract\MemberAges;
use Phil\Listings\KindPolicies;
use Phil\Listings\KindPolicy;
use Phil\Listings\ListingId;
use Phil\Listings\ListingKind;
use Phil\Listings\Location;
use Phil\Listings\MemberId;
use Phil\Listings\Responder;
use Phil\Listings\Title;
use Phil\MatchmakingBundle\Application\Matchmaking;
use Phil\MatchmakingBundle\Domain\Contract\Participation;
use Phil\MatchmakingBundle\Domain\PlacePreference;
use Phil\MatchmakingBundle\Infrastructure\Memory\InMemoryPartnerListings;
use Phil\MatchmakingBundle\Infrastructure\Memory\InMemoryResponses;
use Psr\EventDispatcher\EventDispatcherInterface;
use Symfony\Component\Clock\MockClock;
use Tilttek\LookingForGroup\Availability;
use Tilttek\LookingForGroup\Memory\InMemoryApplicationMessages;
use Tilttek\LookingForGroup\Memory\InMemoryTableDetails;
use Tilttek\LookingForGroup\PostKind;
use Tilttek\LookingForGroup\SafetyToolPolicy;
use Tilttek\LookingForGroup\Seats;
use Tilttek\LookingForGroup\TableDetails;
use Tilttek\LookingForGroup\WeeklySlot;
use Tilttek\LookingForGroupBundle\Application\LookingForGroup;
use Tilttek\LookingForGroupBundle\Application\PostRecords;
use Tilttek\LookingForGroupBundle\Domain\TableMatches;
use Tilttek\LookingForGroupBundle\Domain\TableSearch;
use Tilttek\LookingForGroupBundle\Infrastructure\Memory\InMemoryLedger;
use Tilttek\RpgSystems\GameSystem;
use Tilttek\RpgSystems\Licence;
use Tilttek\RpgSystems\Provenance;
use Tilttek\RpgSystems\Systems;
use Tilttek\RpgSystems\Translations;

/**
 * What the hot path costs: a search with an availability among 1 000 posts in memory, every one with a week of 28
 * slots compared with the searcher's.
 */
final readonly class LookingForGroupBench
{
    private LookingForGroup $lookingForGroup;

    private TableSearch $search;

    public function __construct()
    {
        $clock = new MockClock('2026-12-09T12:00:00Z');
        $policy = KindPolicy::of(ListingKind::of('lfg'));
        $members = new class implements BlockList, EventDispatcherInterface, MemberAges, Participation {
            public function isBlocked(MemberId $one, MemberId $other): bool
            {
                return false;
            }

            public function ageOf(MemberId $member, DateTimeImmutable $at): int
            {
                return 30;
            }

            public function allows(MemberId $member): bool
            {
                return true;
            }

            public function dispatch(object $event): object
            {
                return $event;
            }
        };
        $listings = new InMemoryPartnerListings();
        $details = new InMemoryTableDetails();
        $messages = new InMemoryApplicationMessages();
        $matchmaking = new Matchmaking($listings, $policy, new Responder(new KindPolicies([$policy]), $members, $members, new InMemoryResponses(), $clock), $members, $members, $members, $members, $clock, records: $listings);
        $this->lookingForGroup = new LookingForGroup($matchmaking, $details, $messages, new Systems(new GameSystem('srd-5.2', Translations::of(['en' => 'SRD 5.2']), new Provenance('Bench', Licence::Owned))), $clock, SafetyToolPolicy::Recommended, new PostRecords($details, $messages, new InMemoryLedger(), $listings, $clock));
        $week = Availability::in(new DateTimeZone('America/Toronto'), $this->slots());

        for ($post = 1; $post <= 1_000; ++$post) {
            $id = ListingId::of('T-'.$post);
            $this->lookingForGroup->post($id, MemberId::of('gm-'.$post), Title::of('A table'), new TableDetails(PostKind::Table, ['srd-5.2'], ['fr'], Seats::of(4), false, [], $week), Location::online());
            $matchmaking->submit($id);
        }

        $this->search = new TableSearch(PostKind::Table, PlacePreference::online(), ['srd-5.2'], ['fr'], Seats::of(2), availability: Availability::in(new DateTimeZone('Europe/Paris'), $this->slots()));
    }

    public function benchSearchWithAnAvailability(): TableMatches
    {
        return $this->lookingForGroup->search(MemberId::of('me'), $this->search);
    }

    /**
     * @return list<WeeklySlot>
     */
    private function slots(): array
    {
        $slots = [];

        foreach (range(1, 7) as $day) {
            foreach (['08:00', '12:00', '16:00', '20:00'] as $start) {
                $slots[] = WeeklySlot::on($day, $start, \sprintf('%02d:00', (int) $start + 3));
            }
        }

        return $slots;
    }
}
