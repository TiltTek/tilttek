<?php

declare(strict_types=1);

namespace Tilttek\LookingForGroupBundle\Tests\Unit\Fixture;

use Closure;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Schema\Schema;
use LogicException;
use Phil\Listings\Contract\ResponseStore;
use Phil\Listings\KindPolicies;
use Phil\Listings\KindPolicy;
use Phil\Listings\ListingId;
use Phil\Listings\ListingKind;
use Phil\Listings\Location;
use Phil\Listings\MemberId;
use Phil\Listings\Responder;
use Phil\Listings\Response;
use Phil\Listings\ResponseId;
use Phil\Listings\Title;
use Phil\MatchmakingBundle\Application\Matchmaking;
use Phil\MatchmakingBundle\Domain\AcceptanceMode;
use Phil\MatchmakingBundle\Domain\Contract\PartnerListings;
use Phil\MatchmakingBundle\Domain\Contract\ResponseRecords;
use Phil\MatchmakingBundle\Domain\MatchmakingTerms;
use Phil\MatchmakingBundle\Infrastructure\Doctrine\DbalPartnerListings;
use Phil\MatchmakingBundle\Infrastructure\Doctrine\DbalResponseRecords;
use Phil\MatchmakingBundle\Infrastructure\Doctrine\DbalResponses;
use Phil\MatchmakingBundle\Infrastructure\Doctrine\MatchmakingTables;
use Phil\MatchmakingBundle\Infrastructure\Memory\InMemoryPartnerListings;
use Phil\MatchmakingBundle\Infrastructure\Memory\InMemoryResponses;
use Symfony\Component\Clock\MockClock;
use Tilttek\LookingForGroup\ApplicationMessage;
use Tilttek\LookingForGroup\GameFormat;
use Tilttek\LookingForGroup\Memory\InMemoryApplicationMessages;
use Tilttek\LookingForGroup\Memory\InMemoryTableDetails;
use Tilttek\LookingForGroup\PostKind;
use Tilttek\LookingForGroup\SafetyToolPolicy;
use Tilttek\LookingForGroup\Seats;
use Tilttek\LookingForGroup\TableDetails;
use Tilttek\LookingForGroupBundle\Application\LookingForGroup;
use Tilttek\LookingForGroupBundle\Application\PostRecords;
use Tilttek\LookingForGroupBundle\Domain\Contract\RecordLedger;
use Tilttek\LookingForGroupBundle\Domain\Contract\UnitOfWork;
use Tilttek\LookingForGroupBundle\Infrastructure\Doctrine\DbalApplicationMessages;
use Tilttek\LookingForGroupBundle\Infrastructure\Doctrine\DbalRecordLedger;
use Tilttek\LookingForGroupBundle\Infrastructure\Doctrine\DbalTableDetails;
use Tilttek\LookingForGroupBundle\Infrastructure\Doctrine\DbalUnitOfWork;
use Tilttek\LookingForGroupBundle\Infrastructure\Memory\InMemoryLedger;
use Tilttek\RpgSystems\GameSystem;
use Tilttek\RpgSystems\Licence;
use Tilttek\RpgSystems\Provenance;
use Tilttek\RpgSystems\Systems;
use Tilttek\RpgSystems\Translations;
use Tilttek\TableSafety\SafetyTool;

/**
 * A site with its matchmaking and its looking for group, on stores in memory without a unit of work, or on the
 * "doctrine" stores of both bundles in one database.
 */
final readonly class Site
{
    public MockClock $clock;

    public Members $members;

    public PostRecords $records;

    public Matchmaking $matchmaking;

    public LookingForGroup $lookingForGroup;

    private function __construct(
        public PartnerListings $listings,
        ResponseRecords $responseRecords,
        ResponseStore $responses,
        public BreakableDetails $details,
        public BreakableMessages $messages,
        public RecordLedger $ledger,
        ?UnitOfWork $unitOfWork,
        private ?Connection $connection,
    ) {
        $this->clock = new MockClock('2026-12-09T12:00:00Z');
        $this->members = new Members();
        $this->records = new PostRecords($this->details, $this->messages, $ledger, $listings, $this->clock);
        $policy = KindPolicy::of(ListingKind::of('lfg'), lifetimeDays: 30, reminderDays: 3);
        $this->matchmaking = new Matchmaking(
            $listings,
            $policy,
            new Responder(new KindPolicies([$policy]), $this->members, $this->members, $responses, $this->clock),
            $this->members,
            $this->members,
            $this->members,
            $this->members,
            $this->clock,
            new MatchmakingTerms(AcceptanceMode::Instant),
            records: $responseRecords,
        );
        $this->lookingForGroup = new LookingForGroup(
            $this->matchmaking,
            $this->details,
            $this->messages,
            new Systems(new GameSystem('srd-5.2', Translations::of(['en' => 'SRD 5.2']), new Provenance('Our table', Licence::Owned))),
            $this->clock,
            SafetyToolPolicy::Recommended,
            $this->records,
            $unitOfWork,
        );
    }

    /**
     * Without a unit of work, as an application on stores of its own that has none.
     *
     * @param (Closure(self): mixed)|null $rival what another request does just before the next application is added
     */
    public static function inMemory(?Closure $rival = null): self
    {
        $ledger = new RivalLedger(new InMemoryLedger());
        $listings = new InMemoryPartnerListings();
        $site = new self(
            $listings,
            $listings,
            new InMemoryResponses(),
            new BreakableDetails(new InMemoryTableDetails()),
            new BreakableMessages(new InMemoryApplicationMessages()),
            $ledger,
            null,
            null,
        );

        if ($rival instanceof Closure) {
            $ledger->rival = static fn (): mixed => $rival($site);
        }

        return $site;
    }

    public static function onDoctrine(?Connection $connection = null): self
    {
        $connection ??= LookingForGroupDatabase::connect(beside: MatchmakingTables::configure(Schema::editor()->create()));

        return new self(
            new DbalPartnerListings($connection),
            new DbalResponseRecords($connection),
            new DbalResponses($connection),
            new BreakableDetails(new DbalTableDetails($connection)),
            new BreakableMessages(new DbalApplicationMessages($connection)),
            new DbalRecordLedger($connection),
            new DbalUnitOfWork($connection),
            $connection,
        );
    }

    public function connection(): Connection
    {
        return $this->connection ?? throw new LogicException('This site has no database.');
    }

    /**
     * How many rows each table that holds some keeps, the empty ones left out.
     *
     * @return array<string, int>
     */
    public function rows(): array
    {
        $rows = [];

        foreach ($this->connection()->createSchemaManager()->introspectTableNames() as $name) {
            /** @var non-empty-string&literal-string $table the name of a table of the two bundles, no value of a test in it */
            $table = $name->getUnqualifiedName()->getValue();
            $count = $this->connection()->fetchOne('SELECT COUNT(*) FROM '.$table);

            if (is_numeric($count) && (int) $count > 0) {
                $rows[$table] = (int) $count;
            }
        }

        ksort($rows);

        return $rows;
    }

    public function campaign(string $id, string $author = 'gm'): void
    {
        $this->publish($id, $author, new TableDetails(PostKind::Table, ['srd-5.2'], ['fr'], Seats::of(4), safetyTools: [SafetyTool::XCard], format: GameFormat::Campaign));
    }

    public function oneShot(string $id, string $author = 'gm'): void
    {
        $this->publish($id, $author, new TableDetails(PostKind::Table, ['srd-5.2'], ['fr'], Seats::of(4), safetyTools: [SafetyTool::XCard]));
    }

    public function publish(string $id, string $author, TableDetails $details): void
    {
        $this->lookingForGroup->post(ListingId::of($id), MemberId::of($author), Title::of('A table'), $details, Location::online());
        $this->matchmaking->submit(ListingId::of($id));
        $this->clock->sleep(60);
    }

    public function apply(string $listing, string $response, string $applicant = 'pl', string $message = 'I played twice.'): Response
    {
        return $this->lookingForGroup->apply(ListingId::of($listing), ResponseId::of($response), MemberId::of($applicant), ApplicationMessage::of($message));
    }

    public function message(string $response): ?string
    {
        return $this->messages->get(ResponseId::of($response))?->text;
    }

    /**
     * The identifiers of the responses the ledger says the member wrote.
     *
     * @return list<string>
     */
    public function recordedApplicationsOf(string $member): array
    {
        return array_map(strval(...), array_keys($this->records->applicationsOf(MemberId::of($member))));
    }
}
