<?php

declare(strict_types=1);

namespace Tilttek\LookingForGroupBundle\Tests\Unit\Application;

use DateTimeZone;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Schema\Schema;
use Override;
use Phil\Listings\KindPolicies;
use Phil\Listings\KindPolicy;
use Phil\Listings\ListingId;
use Phil\Listings\ListingKind;
use Phil\Listings\Location;
use Phil\Listings\MemberId;
use Phil\Listings\Responder;
use Phil\Listings\ResponseId;
use Phil\Listings\ResponseStatus;
use Phil\Listings\Title;
use Phil\MatchmakingBundle\Application\Matchmaking;
use Phil\MatchmakingBundle\Domain\AcceptanceMode;
use Phil\MatchmakingBundle\Domain\MatchmakingTerms;
use Phil\MatchmakingBundle\Domain\PlacePreference;
use Phil\MatchmakingBundle\Infrastructure\Doctrine\DbalPartnerListings;
use Phil\MatchmakingBundle\Infrastructure\Doctrine\DbalResponseRecords;
use Phil\MatchmakingBundle\Infrastructure\Doctrine\DbalResponses;
use Phil\MatchmakingBundle\Infrastructure\Doctrine\MatchmakingTables;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Clock\MockClock;
use Tilttek\LookingForGroup\ApplicationMessage;
use Tilttek\LookingForGroup\Availability;
use Tilttek\LookingForGroup\GameFormat;
use Tilttek\LookingForGroup\PostKind;
use Tilttek\LookingForGroup\SafetyToolPolicy;
use Tilttek\LookingForGroup\Seats;
use Tilttek\LookingForGroup\TableDetails;
use Tilttek\LookingForGroup\WeeklySlot;
use Tilttek\LookingForGroupBundle\Application\LookingForGroup;
use Tilttek\LookingForGroupBundle\Application\PostRecords;
use Tilttek\LookingForGroupBundle\Domain\LedgerEntry;
use Tilttek\LookingForGroupBundle\Domain\TableMatch;
use Tilttek\LookingForGroupBundle\Domain\TableMatches;
use Tilttek\LookingForGroupBundle\Domain\TableSearch;
use Tilttek\LookingForGroupBundle\Infrastructure\Doctrine\DbalApplicationMessages;
use Tilttek\LookingForGroupBundle\Infrastructure\Doctrine\DbalRecordLedger;
use Tilttek\LookingForGroupBundle\Infrastructure\Doctrine\DbalTableDetails;
use Tilttek\LookingForGroupBundle\Infrastructure\Doctrine\DbalUnitOfWork;
use Tilttek\LookingForGroupBundle\Infrastructure\Doctrine\LookingForGroupTables;
use Tilttek\LookingForGroupBundle\Infrastructure\Doctrine\StoredRows;
use Tilttek\LookingForGroupBundle\Tests\Unit\Fixture\LookingForGroupDatabase;
use Tilttek\LookingForGroupBundle\Tests\Unit\Fixture\Members;
use Tilttek\RpgSystems\GameSystem;
use Tilttek\RpgSystems\Licence;
use Tilttek\RpgSystems\Provenance;
use Tilttek\RpgSystems\Systems;
use Tilttek\RpgSystems\Translations;
use Tilttek\TableSafety\SafetyTool;

/**
 * The service on the "doctrine" stores of both bundles, in one database: each step reads back what the step before
 * saved.
 */
#[CoversClass(LookingForGroup::class)]
#[UsesClass(TableMatch::class)]
#[UsesClass(TableSearch::class)]
#[UsesClass(DbalTableDetails::class)]
#[UsesClass(DbalApplicationMessages::class)]
#[UsesClass(LookingForGroupTables::class)]
#[UsesClass(StoredRows::class)]
#[UsesClass(PostRecords::class)]
#[UsesClass(TableMatches::class)]
#[UsesClass(LedgerEntry::class)]
#[UsesClass(DbalRecordLedger::class)]
#[UsesClass(DbalUnitOfWork::class)]
final class LookingForGroupOnDoctrineTest extends TestCase
{
    private MockClock $clock;

    private Connection $connection;

    private Matchmaking $matchmaking;

    private LookingForGroup $lookingForGroup;

    #[Override]
    protected function setUp(): void
    {
        $this->clock = new MockClock('2026-12-09T12:00:00Z');
        $this->connection = LookingForGroupDatabase::connect(beside: MatchmakingTables::configure(Schema::editor()->create()));

        $policy = KindPolicy::of(ListingKind::of('lfg'), lifetimeDays: 30, reminderDays: 3);
        $members = new Members();
        $this->matchmaking = new Matchmaking(
            new DbalPartnerListings($this->connection),
            $policy,
            new Responder(new KindPolicies([$policy]), $members, $members, new DbalResponses($this->connection), $this->clock),
            $members,
            $members,
            $members,
            $members,
            $this->clock,
            new MatchmakingTerms(AcceptanceMode::Instant),
            records: new DbalResponseRecords($this->connection),
        );
        $own = new Provenance('Our table', Licence::Owned);
        $details = new DbalTableDetails($this->connection);
        $messages = new DbalApplicationMessages($this->connection);
        $this->lookingForGroup = new LookingForGroup(
            $this->matchmaking,
            $details,
            $messages,
            new Systems(new GameSystem('srd-5.2', Translations::of(['en' => 'SRD 5.2']), $own)),
            $this->clock,
            SafetyToolPolicy::Recommended,
            new PostRecords($details, $messages, new DbalRecordLedger($this->connection), new DbalPartnerListings($this->connection), $this->clock),
            new DbalUnitOfWork($this->connection),
        );
    }

    public function testASearchReadsTheDetailsOfEveryPostFoundAndRanksTheirWeeks(): void
    {
        $this->published('T-1', 'gm1', $this->table(WeeklySlot::on(4, '19:00', '23:00')));
        $this->published('T-2', 'gm2', $this->table(null));
        $this->published('T-3', 'gm3', $this->table(WeeklySlot::on(4, '20:00', '21:00')));
        $this->published('T-4', 'gm4', $this->table(WeeklySlot::on(2, '10:00', '12:00')));

        $found = $this->lookingForGroup->search(MemberId::of('me'), new TableSearch(PostKind::Table, PlacePreference::online(), availability: Availability::in(new DateTimeZone('UTC'), [WeeklySlot::on(4, '18:00', '22:00')])));

        self::assertSame(['T-1', 'T-3', 'T-2'], array_map(static fn (TableMatch $match): string => $match->listing->listing->value, $found->matches));
        self::assertSame([180, 60, null], array_map(static fn (TableMatch $match): ?int => $match->overlapMinutes, $found->matches));
        self::assertEquals($this->table(WeeklySlot::on(4, '19:00', '23:00')), $found->matches[0]->details);
    }

    public function testAnApplicationToACampaignKeepsItsMessageInTheDatabase(): void
    {
        $campaign = new TableDetails(PostKind::Table, ['srd-5.2'], ['fr'], Seats::of(4), safetyTools: [SafetyTool::XCard], format: GameFormat::Campaign);
        $this->lookingForGroup->post(ListingId::of('C-1'), MemberId::of('gm'), Title::of('A campaign'), $campaign, Location::online());
        $this->matchmaking->submit(ListingId::of('C-1'));

        $response = $this->lookingForGroup->apply(ListingId::of('C-1'), ResponseId::of('R-1'), MemberId::of('pl'), ApplicationMessage::of('I played twice.'));

        self::assertSame(ResponseStatus::Pending, $response->status);
        self::assertSame('I played twice.', $this->lookingForGroup->applicationMessage(ResponseId::of('R-1'))?->text);
        self::assertSame(1, $this->connection->fetchOne('SELECT COUNT(*) FROM tilttek_lfg_application_message'));
    }

    private function table(?WeeklySlot $slot): TableDetails
    {
        $availability = $slot instanceof WeeklySlot ? Availability::in(new DateTimeZone('UTC'), [$slot]) : null;

        return new TableDetails(PostKind::Table, ['srd-5.2'], ['fr'], Seats::of(4), false, [SafetyTool::XCard], $availability);
    }

    private function published(string $id, string $author, TableDetails $details): void
    {
        $this->lookingForGroup->post(ListingId::of($id), MemberId::of($author), Title::of('A table'), $details, Location::online());
        $this->matchmaking->submit(ListingId::of($id));
        $this->clock->sleep(60);
    }
}
