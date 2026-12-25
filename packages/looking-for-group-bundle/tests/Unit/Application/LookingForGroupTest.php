<?php

declare(strict_types=1);

namespace Tilttek\LookingForGroupBundle\Tests\Unit\Application;

use DateTimeZone;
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
use Phil\MatchmakingBundle\Domain\Exception\ParticipationRefused;
use Phil\MatchmakingBundle\Domain\MatchmakingTerms;
use Phil\MatchmakingBundle\Domain\PartnerQuery;
use Phil\MatchmakingBundle\Domain\PlacePreference;
use Phil\MatchmakingBundle\Infrastructure\Memory\InMemoryPartnerListings;
use Phil\MatchmakingBundle\Infrastructure\Memory\InMemoryResponses;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Clock\MockClock;
use Tilttek\LookingForGroup\ApplicationMessage;
use Tilttek\LookingForGroup\Availability;
use Tilttek\LookingForGroup\Exception\InvalidPost;
use Tilttek\LookingForGroup\Exception\SafetyToolRequired;
use Tilttek\LookingForGroup\Exception\UnknownSystem;
use Tilttek\LookingForGroup\GameFormat;
use Tilttek\LookingForGroup\Memory\InMemoryApplicationMessages;
use Tilttek\LookingForGroup\Memory\InMemoryTableDetails;
use Tilttek\LookingForGroup\PostKind;
use Tilttek\LookingForGroup\SafetyToolPolicy;
use Tilttek\LookingForGroup\Seats;
use Tilttek\LookingForGroup\TableDetails;
use Tilttek\LookingForGroup\TableTemplate;
use Tilttek\LookingForGroup\WeeklySlot;
use Tilttek\LookingForGroupBundle\Application\LookingForGroup;
use Tilttek\LookingForGroupBundle\Application\PostRecords;
use Tilttek\LookingForGroupBundle\Domain\LedgerEntry;
use Tilttek\LookingForGroupBundle\Domain\OnboardingAnswers;
use Tilttek\LookingForGroupBundle\Domain\TableMatch;
use Tilttek\LookingForGroupBundle\Domain\TableMatches;
use Tilttek\LookingForGroupBundle\Domain\TableSearch;
use Tilttek\LookingForGroupBundle\Infrastructure\Memory\InMemoryLedger;
use Tilttek\LookingForGroupBundle\Tests\Unit\Fixture\Members;
use Tilttek\RpgSystems\GameSystem;
use Tilttek\RpgSystems\Licence;
use Tilttek\RpgSystems\Provenance;
use Tilttek\RpgSystems\Systems;
use Tilttek\RpgSystems\Translations;
use Tilttek\TableSafety\SafetyTool;

#[CoversClass(LookingForGroup::class)]
#[CoversClass(TableMatch::class)]
#[UsesClass(TableSearch::class)]
#[UsesClass(OnboardingAnswers::class)]
#[UsesClass(PostRecords::class)]
#[UsesClass(TableMatches::class)]
#[UsesClass(LedgerEntry::class)]
#[UsesClass(InMemoryLedger::class)]
#[UsesClass(InMemoryApplicationMessages::class)]
#[UsesClass(InMemoryTableDetails::class)]
final class LookingForGroupTest extends TestCase
{
    private MockClock $clock;

    private InMemoryPartnerListings $listings;

    private InMemoryTableDetails $details;

    private Members $members;

    private Matchmaking $matchmaking;

    private LookingForGroup $lookingForGroup;

    private Systems $systems;

    private InMemoryApplicationMessages $messages;

    #[Override]
    protected function setUp(): void
    {
        $this->clock = new MockClock('2026-12-09T12:00:00Z');
        $policy = KindPolicy::of(ListingKind::of('lfg'), lifetimeDays: 30, reminderDays: 3);
        $this->listings = new InMemoryPartnerListings();
        $this->details = new InMemoryTableDetails();
        $this->members = new Members();
        $this->matchmaking = new Matchmaking(
            $this->listings,
            $policy,
            new Responder(new KindPolicies([$policy]), $this->members, $this->members, new InMemoryResponses(), $this->clock),
            $this->members,
            $this->members,
            $this->members,
            $this->members,
            $this->clock,
            new MatchmakingTerms(AcceptanceMode::Instant),
            records: $this->listings,
        );
        $own = new Provenance('Our table', Licence::Owned);
        $this->systems = new Systems(new GameSystem('srd-5.2', Translations::of(['en' => 'SRD 5.2']), $own), new GameSystem('fate-core', Translations::of(['en' => 'Fate Core']), $own));
        $this->messages = new InMemoryApplicationMessages();
        $this->lookingForGroup = $this->lookingForGroup();
    }

    public function testAPostIsADraftWhoseCriteriaAreItsDetails(): void
    {
        $details = $this->table(['srd-5.2'], 4);

        $listing = $this->lookingForGroup->post(ListingId::of('T-1'), MemberId::of('gm'), Title::of('Curse of the dragon'), $details, Location::area('Montréal', '123 rue Saint-Denis'), 16);

        self::assertSame('T-1', $listing->id->value);
        self::assertSame('gm', $listing->author->value);
        self::assertSame(16, $listing->minimumAge);
        self::assertSame('Montréal', $listing->location->area);
        self::assertSame(['srd-5.2'], $listing->criteria->get('lfg.system')?->choices);
        self::assertSame($details, $this->details->get(ListingId::of('T-1')));
        self::assertSame($listing, $this->listings->get(ListingId::of('T-1')));
    }

    public function testAPostNamingAnUnknownSystemIsRefusedBeforeAnythingIsSaved(): void
    {
        try {
            $this->lookingForGroup->post(ListingId::of('T-1'), MemberId::of('gm'), Title::of('Mystery'), $this->table(['srd-5.2', 'pbta'], 4), Location::online());
            self::fail('A post named an unknown system.');
        } catch (UnknownSystem $unknownSystem) {
            self::assertSame('The game system "pbta" is not one the application knows.', $unknownSystem->getMessage());
        }

        self::assertNull($this->listings->get(ListingId::of('T-1')));
        self::assertNull($this->details->get(ListingId::of('T-1')));
    }

    public function testAPostRefusedByTheBundleKeepsNoDetails(): void
    {
        $this->members->refused = ['kid'];

        try {
            $this->lookingForGroup->post(ListingId::of('T-1'), MemberId::of('kid'), Title::of('Mystery'), $this->table(['srd-5.2'], 4), Location::online());
            self::fail('A member refused posted.');
        } catch (ParticipationRefused) {
            self::assertNull($this->details->get(ListingId::of('T-1')));
        }
    }

    public function testAnEditChangesTheCriteriaAndTheDetailsTogether(): void
    {
        $this->lookingForGroup->post(ListingId::of('T-1'), MemberId::of('gm'), Title::of('Curse'), $this->table(['srd-5.2'], 4), Location::online());
        $changed = $this->table(['fate-core'], 2);

        $listing = $this->lookingForGroup->edit(ListingId::of('T-1'), Title::of('Aspects'), $changed, Location::area('Québec'), 18);

        self::assertSame('Aspects', $listing->title->value);
        self::assertSame(18, $listing->minimumAge);
        self::assertSame('Québec', $listing->location->area);
        self::assertSame(['fate-core'], $listing->criteria->get('lfg.system')?->choices);
        self::assertSame($changed, $this->details->get(ListingId::of('T-1')));
        self::assertSame($listing, $this->listings->get(ListingId::of('T-1')));
    }

    public function testAnEditNamingAnUnknownSystemChangesNothing(): void
    {
        $details = $this->table(['srd-5.2'], 4);
        $this->lookingForGroup->post(ListingId::of('T-1'), MemberId::of('gm'), Title::of('Curse'), $details, Location::online());

        try {
            $this->lookingForGroup->edit(ListingId::of('T-1'), Title::of('Curse'), $this->table(['pbta'], 4), Location::online());
            self::fail('An edit named an unknown system.');
        } catch (UnknownSystem) {
            self::assertSame($details, $this->details->get(ListingId::of('T-1')));
            self::assertSame(['srd-5.2'], $this->listings->get(ListingId::of('T-1'))?->criteria->get('lfg.system')?->choices);
        }
    }

    public function testASearchFindsTheTablesOfItsSystemPlaceAndSeats(): void
    {
        $this->published('T-1', 'gm1', $this->table(['srd-5.2'], 4), Location::area('Montréal', '123 rue Saint-Denis'));
        $this->published('T-2', 'gm2', $this->table(['fate-core'], 4), Location::area('Montréal'));
        $this->published('T-3', 'gm3', $this->table(['srd-5.2'], 2), Location::area('Montréal'));
        $this->published('T-4', 'gm4', $this->table(['srd-5.2'], 5), Location::area('Québec'));
        $this->published('T-5', 'gm5', $this->table(['srd-5.2'], 6), Location::online());
        $this->published('P-1', 'pl1', new TableDetails(PostKind::Players, ['srd-5.2'], ['fr'], Seats::of(3)), Location::area('Montréal'));
        $this->published('T-6', 'me', $this->table(['srd-5.2'], 4), Location::area('Montréal'));

        $found = $this->lookingForGroup->search(MemberId::of('me'), new TableSearch(PostKind::Table, PlacePreference::nearOrOnline('montréal'), ['srd-5.2'], seats: Seats::of(3)));

        self::assertSame(['T-5', 'T-1'], $this->ids($found));
        self::assertNull($found->matches[1]->listing->location->exact);
        self::assertSame('Montréal', $found->matches[1]->listing->location->area);
        self::assertSame(4, $found->matches[1]->details->seats->count);
        self::assertNull($found->matches[1]->overlapMinutes);
    }

    public function testPlayersFindTablesAndTablesFindPlayers(): void
    {
        $this->published('T-1', 'gm', $this->table(['srd-5.2'], 4), Location::online());
        $this->published('P-1', 'pl', new TableDetails(PostKind::Players, ['srd-5.2'], ['fr'], Seats::of(2)), Location::online());

        self::assertSame(['P-1'], $this->ids($this->lookingForGroup->search(MemberId::of('gm'), new TableSearch(PostKind::Players, PlacePreference::online(), seats: Seats::of(4)))));
        self::assertSame(['T-1'], $this->ids($this->lookingForGroup->search(MemberId::of('pl'), new TableSearch(PostKind::Table, PlacePreference::online(), seats: Seats::of(2)))));
    }

    public function testWithoutAvailabilityTheNewestComeFirstUpToTheLimit(): void
    {
        $this->published('T-1', 'gm1', $this->table(['srd-5.2'], 4), Location::online());
        $this->published('T-2', 'gm2', $this->table(['srd-5.2'], 4), Location::online());
        $this->published('T-3', 'gm3', $this->table(['srd-5.2'], 4), Location::online());

        self::assertSame(['T-3', 'T-2'], $this->ids($this->lookingForGroup->search(MemberId::of('me'), new TableSearch(PostKind::Table, PlacePreference::online(), limit: 2))));
    }

    public function testAListingWithoutDetailsIsNotAPost(): void
    {
        $this->published('T-1', 'gm1', $this->table(['srd-5.2'], 4), Location::online());
        $details = $this->table(['srd-5.2'], 4);
        $this->matchmaking->draft(ListingId::of('X-1'), MemberId::of('other'), Title::of('Raw'), $details->criteria(), Location::online());
        $this->matchmaking->submit(ListingId::of('X-1'));

        self::assertSame(['T-1'], $this->ids($this->lookingForGroup->search(MemberId::of('me'), new TableSearch(PostKind::Table, PlacePreference::online()))));
    }

    public function testWithAnAvailabilityTheMostSharedMinutesComeFirst(): void
    {
        $this->published('T-1', 'gm1', $this->table(['srd-5.2'], 4, $this->utc(WeeklySlot::on(4, '19:00', '23:00'))), Location::online());
        $this->published('T-2', 'gm2', $this->table(['srd-5.2'], 4), Location::online());
        $this->published('T-3', 'gm3', $this->table(['srd-5.2'], 4, $this->utc(WeeklySlot::on(4, '20:00', '21:00'))), Location::online());
        $this->published('T-4', 'gm4', $this->table(['srd-5.2'], 4, $this->utc(WeeklySlot::on(4, '20:00', '20:59'))), Location::online());
        $this->published('T-5', 'gm5', $this->table(['srd-5.2'], 4, $this->utc(WeeklySlot::on(2, '10:00', '12:00'))), Location::online());
        $this->published('T-6', 'gm6', $this->table(['srd-5.2'], 4, $this->utc(WeeklySlot::on(4, '20:00', '21:00'))), Location::online());

        $found = $this->lookingForGroup->search(MemberId::of('me'), new TableSearch(PostKind::Table, PlacePreference::online(), availability: $this->utc(WeeklySlot::on(4, '18:00', '22:00'))));

        self::assertSame(['T-1', 'T-6', 'T-3', 'T-2'], $this->ids($found));
        self::assertSame([180, 60, 60, null], array_map(static fn (TableMatch $match): ?int => $match->overlapMinutes, $found->matches));
    }

    public function testAPostSharingOneMinuteComesBeforeOneWithoutAvailability(): void
    {
        $this->published('T-1', 'gm1', $this->table(['srd-5.2'], 4, $this->utc(WeeklySlot::on(4, '21:59', '23:00'))), Location::online());
        $this->published('T-2', 'gm2', $this->table(['srd-5.2'], 4), Location::online());

        $found = $this->lookingForGroup->search(MemberId::of('me'), new TableSearch(PostKind::Table, PlacePreference::online(), availability: $this->utc(WeeklySlot::on(4, '18:00', '22:00')), minimumOverlap: 1));

        self::assertSame(['T-1', 'T-2'], $this->ids($found));
    }

    public function testTheLimitIsAppliedOnceTheWeeksAreCompared(): void
    {
        $this->published('T-1', 'gm1', $this->table(['srd-5.2'], 4, $this->utc(WeeklySlot::on(4, '18:00', '22:00'))), Location::online());
        $this->published('T-2', 'gm2', $this->table(['srd-5.2'], 4, $this->utc(WeeklySlot::on(4, '18:00', '19:00'))), Location::online());

        $found = $this->lookingForGroup->search(MemberId::of('me'), new TableSearch(PostKind::Table, PlacePreference::online(), availability: $this->utc(WeeklySlot::on(4, '18:00', '22:00')), limit: 1));

        self::assertSame(['T-1'], $this->ids($found));
    }

    /**
     * The bundle hands over 100 posts at most: with that many to compare, an older one may be missing.
     */
    #[TestWith([99, false])]
    #[TestWith([100, true])]
    public function testASearchWithAnAvailabilityIsPartialOnceItReadAllItMay(int $posts, bool $partial): void
    {
        $evening = $this->utc(WeeklySlot::on(4, '19:00', '23:00'));

        for ($i = 1; $i <= $posts; ++$i) {
            $this->published('T-'.$i, 'gm'.$i, $this->table(['srd-5.2'], 4, $evening), Location::online());
        }

        $morning = $this->utc(WeeklySlot::on(2, '08:00', '10:00'));
        $found = $this->lookingForGroup->search(MemberId::of('me'), new TableSearch(PostKind::Table, PlacePreference::online(), availability: $evening, limit: 5));
        $none = $this->lookingForGroup->search(MemberId::of('me'), new TableSearch(PostKind::Table, PlacePreference::online(), availability: $morning, limit: 5));

        self::assertCount(5, $found);
        self::assertSame($partial, $found->partial);
        self::assertTrue($none->isEmpty());
        self::assertSame($partial, $none->partial);
        self::assertFalse($this->lookingForGroup->search(MemberId::of('me'), new TableSearch(PostKind::Table, PlacePreference::online(), limit: 5))->partial, 'Without an availability, the limit was reached and nothing compared.');
    }

    public function testASearchIsPartialWhenPostsWithoutDetailsTookThePlaceOfOlderOnes(): void
    {
        foreach (['T-1', 'T-2', 'T-3'] as $id) {
            $this->published($id, 'gm-'.$id, $this->table(['srd-5.2'], 4), Location::online());
        }

        $search = new TableSearch(PostKind::Table, PlacePreference::online(), limit: 2);
        $whole = $this->lookingForGroup->search(MemberId::of('me'), $search);

        self::assertSame([['T-3', 'T-2'], false], [$this->ids($whole), $whole->partial]);

        $this->details->delete(ListingId::of('T-3'));
        $found = $this->lookingForGroup->search(MemberId::of('me'), $search);

        self::assertSame([['T-2'], true], [$this->ids($found), $found->partial]);
    }

    public function testTheOtherTablesOfATemplateSayTheyArePartialToo(): void
    {
        for ($i = 1; $i <= 100; ++$i) {
            $this->publishedFrom('T-'.$i, 'gm'.$i, TableTemplate::introductory('first-steps', Title::of('First steps'), 'srd-5.2', ['fr'], Seats::of(4)));
        }

        $others = $this->lookingForGroup->otherTablesOf(MemberId::of('me'), ListingId::of('T-1'), PlacePreference::online(), 2);

        self::assertSame([['T-100', 'T-99'], false], [$this->ids($others), $others->partial]);

        $this->details->delete(ListingId::of('T-100'));

        self::assertTrue($this->lookingForGroup->otherTablesOf(MemberId::of('me'), ListingId::of('T-1'), PlacePreference::online(), 2)->partial);
    }

    public function testASearchNamingAnUnknownSystemIsRefused(): void
    {
        $this->expectException(UnknownSystem::class);
        $this->expectExceptionMessageIsOrContains('The game system "pbta" is not one the application knows.');

        $this->lookingForGroup->search(MemberId::of('me'), new TableSearch(PostKind::Table, PlacePreference::online(), ['srd-5.2', 'pbta']));
    }

    public function testTheSiteRecommendsASafetyToolByDefaultAndPostsATableWithoutOne(): void
    {
        $details = new TableDetails(PostKind::Table, ['srd-5.2'], ['fr'], Seats::of(4));

        self::assertTrue($this->lookingForGroup->suggestsSafetyTool($details));
        self::assertFalse($this->lookingForGroup->suggestsSafetyTool($this->table(['srd-5.2'], 4)));
        $this->lookingForGroup->post(ListingId::of('T-1'), MemberId::of('gm'), Title::of('Curse'), $details, Location::online());
        self::assertSame($details, $this->details->get(ListingId::of('T-1')));
        self::assertFalse($this->lookingForGroup(SafetyToolPolicy::Optional)->suggestsSafetyTool($details));
    }

    public function testASiteThatRequiresASafetyToolRefusesATableWithoutOneBeforeAnythingIsSaved(): void
    {
        $lookingForGroup = $this->lookingForGroup(SafetyToolPolicy::Required);
        $details = new TableDetails(PostKind::Table, ['srd-5.2'], ['fr'], Seats::of(4));

        try {
            $lookingForGroup->post(ListingId::of('T-1'), MemberId::of('gm'), Title::of('Curse'), $details, Location::online());
            self::fail('A table without a safety tool was posted.');
        } catch (SafetyToolRequired) {
            self::assertNull($this->listings->get(ListingId::of('T-1')));
            self::assertNull($this->details->get(ListingId::of('T-1')));
        }

        $lookingForGroup->post(ListingId::of('T-1'), MemberId::of('gm'), Title::of('Curse'), $this->table(['srd-5.2'], 4), Location::online());

        try {
            $lookingForGroup->edit(ListingId::of('T-1'), Title::of('Curse'), $details, Location::online());
            self::fail('A table lost its safety tool.');
        } catch (SafetyToolRequired) {
            self::assertSame(['x-card'], $this->listings->get(ListingId::of('T-1'))?->criteria->get('lfg.safety')?->choices);
        }
    }

    public function testACampaignTakesApplicationsAndAnythingElseTheSiteMode(): void
    {
        $this->lookingForGroup->post(ListingId::of('T-1'), MemberId::of('gm'), Title::of('Campaign'), $this->campaign(), Location::online());
        $this->lookingForGroup->post(ListingId::of('T-2'), MemberId::of('gm'), Title::of('One-shot'), $this->table(['srd-5.2'], 4), Location::online());
        $this->lookingForGroup->post(ListingId::of('T-3'), MemberId::of('gm'), Title::of('Open campaign'), $this->campaign(), Location::online(), acceptance: AcceptanceMode::Instant);
        $this->lookingForGroup->post(ListingId::of('P-1'), MemberId::of('pl'), Title::of('Players'), new TableDetails(PostKind::Players, ['srd-5.2'], ['fr'], Seats::of(2), format: GameFormat::Campaign), Location::online());

        self::assertSame(AcceptanceMode::Application, $this->matchmaking->acceptanceOf(ListingId::of('T-1')));
        self::assertSame(AcceptanceMode::Instant, $this->matchmaking->acceptanceOf(ListingId::of('T-2')));
        self::assertSame(AcceptanceMode::Instant, $this->matchmaking->acceptanceOf(ListingId::of('T-3')));
        self::assertSame(AcceptanceMode::Instant, $this->matchmaking->acceptanceOf(ListingId::of('P-1')));
    }

    public function testAnEditKeepsTheAcceptanceModeUnlessOneIsGiven(): void
    {
        $this->lookingForGroup->post(ListingId::of('T-1'), MemberId::of('gm'), Title::of('Campaign'), $this->campaign(), Location::online());

        $this->lookingForGroup->edit(ListingId::of('T-1'), Title::of('Campaign'), $this->table(['srd-5.2'], 4), Location::online());
        self::assertSame(AcceptanceMode::Application, $this->matchmaking->acceptanceOf(ListingId::of('T-1')));

        $this->lookingForGroup->edit(ListingId::of('T-1'), Title::of('Campaign'), $this->campaign(), Location::online(), acceptance: AcceptanceMode::Instant);
        self::assertSame(AcceptanceMode::Instant, $this->matchmaking->acceptanceOf(ListingId::of('T-1')));
    }

    public function testAPostFromATemplateCarriesItsTitleDetailsAndKey(): void
    {
        $template = TableTemplate::introductory('intro', Title::of('First steps'), 'srd-5.2', ['fr'], Seats::of(5));
        $saturday = $this->utc(WeeklySlot::on(6, '13:00', '17:00'));

        $listing = $this->lookingForGroup->postFromTemplate(ListingId::of('T-1'), MemberId::of('gm'), $template, Location::area('Montréal'), $saturday, 12, AcceptanceMode::Application);

        self::assertSame('First steps', $listing->title->value);
        self::assertSame(12, $listing->minimumAge);
        self::assertSame(['intro'], $listing->criteria->get('lfg.template')?->choices);
        self::assertSame('intro', $this->details->get(ListingId::of('T-1'))?->template);
        self::assertSame($saturday, $this->details->get(ListingId::of('T-1'))->availability);
        self::assertSame(AcceptanceMode::Application, $this->matchmaking->acceptanceOf(ListingId::of('T-1')));
    }

    public function testAPostShowsTheOtherTablesOfItsTemplate(): void
    {
        $intro = TableTemplate::introductory('intro', Title::of('First steps'), 'srd-5.2', ['fr'], Seats::of(5));
        $other = TableTemplate::introductory('other', Title::of('Other steps'), 'srd-5.2', ['fr'], Seats::of(5));
        $this->publishedFrom('T-1', 'gm', $intro);
        $this->publishedFrom('T-2', 'gm', $other);
        $this->publishedFrom('T-3', 'gm2', $intro);
        $this->publishedFrom('T-4', 'gm', $intro);
        $this->published('T-5', 'gm', $this->table(['srd-5.2'], 4), Location::online());

        self::assertSame(['T-4', 'T-3'], $this->ids($this->lookingForGroup->otherTablesOf(MemberId::of('me'), ListingId::of('T-1'), PlacePreference::online())));
        self::assertSame(['T-4'], $this->ids($this->lookingForGroup->otherTablesOf(MemberId::of('me'), ListingId::of('T-1'), PlacePreference::online(), 1)));
        self::assertSame(['T-3'], $this->ids($this->lookingForGroup->otherTablesOf(MemberId::of('gm'), ListingId::of('T-1'), PlacePreference::online(), PartnerQuery::MAX_RESULTS)));
        self::assertSame([], $this->ids($this->lookingForGroup->otherTablesOf(MemberId::of('me'), ListingId::of('T-2'), PlacePreference::online())));
        self::assertSame([], $this->ids($this->lookingForGroup->otherTablesOf(MemberId::of('me'), ListingId::of('T-5'), PlacePreference::online())));
        self::assertSame([], $this->ids($this->lookingForGroup->otherTablesOf(MemberId::of('me'), ListingId::of('none'), PlacePreference::online())));
    }

    public function testTheOtherTablesComeFromTheWholeSearchBeforeTheLimit(): void
    {
        $intro = TableTemplate::introductory('intro', Title::of('First steps'), 'srd-5.2', ['fr'], Seats::of(5));
        $this->publishedFrom('T-1', 'gm', $intro);
        $this->publishedFrom('T-2', 'gm2', $intro);

        self::assertSame(['T-1'], $this->ids($this->lookingForGroup->otherTablesOf(MemberId::of('me'), ListingId::of('T-2'), PlacePreference::online(), 1)));
    }

    /**
     * @return iterable<string, array{int}>
     */
    public static function limitsOutOfBounds(): iterable
    {
        yield 'none' => [0];
        yield 'past the bundle' => [PartnerQuery::MAX_RESULTS + 1];
    }

    #[DataProvider('limitsOutOfBounds')]
    public function testTheOtherTablesRefuseALimitOutOfBounds(int $limit): void
    {
        $this->expectException(InvalidPost::class);
        $this->expectExceptionMessageIsOrContains(\sprintf('A search shows 1 to %d posts; %d is out of bounds.', PartnerQuery::MAX_RESULTS, $limit));

        $this->lookingForGroup->otherTablesOf(MemberId::of('me'), ListingId::of('none'), PlacePreference::online(), $limit);
    }

    public function testANewcomerFindsTheTablesForBeginners(): void
    {
        $this->published('T-1', 'gm1', new TableDetails(PostKind::Table, ['srd-5.2'], ['fr'], Seats::of(4), true), Location::online());
        $this->published('T-2', 'gm2', $this->table(['srd-5.2'], 4), Location::online());
        $this->published('T-3', 'gm3', new TableDetails(PostKind::Table, ['srd-5.2'], ['fr'], Seats::of(1), true), Location::online());

        $found = $this->lookingForGroup->onboard(MemberId::of('new'), new OnboardingAnswers(['fr'], Seats::of(2), PlacePreference::online()));

        self::assertSame(['T-1'], $this->ids($found));
    }

    public function testTheReverseRequestIsSubmittedForGameMastersToFind(): void
    {
        $answers = new OnboardingAnswers(['fr'], Seats::of(2), PlacePreference::online(), ['fate-core']);

        $listing = $this->lookingForGroup->requestTable(ListingId::of('P-1'), MemberId::of('new'), Title::of('Two newcomers'), $answers, Location::online(), 16);

        self::assertTrue($listing->isVisibleAt($this->clock->now()));
        self::assertSame(16, $listing->minimumAge);
        self::assertSame(PostKind::Players, $this->details->get(ListingId::of('P-1'))?->kind);
        self::assertSame(['P-1'], $this->ids($this->lookingForGroup->search(MemberId::of('gm'), new TableSearch(PostKind::Players, PlacePreference::online(), ['fate-core'], seats: Seats::of(4), forBeginners: true))));
    }

    public function testAReverseRequestWithoutASystemOrOfAnUnknownOneIsNotPosted(): void
    {
        try {
            $this->lookingForGroup->requestTable(ListingId::of('P-1'), MemberId::of('new'), Title::of('Newcomer'), new OnboardingAnswers(['fr'], Seats::of(1), PlacePreference::online()), Location::online());
            self::fail('A reverse request without a system was posted.');
        } catch (InvalidPost) {
            self::assertNull($this->listings->get(ListingId::of('P-1')));
        }

        $this->expectException(UnknownSystem::class);

        $this->lookingForGroup->requestTable(ListingId::of('P-1'), MemberId::of('new'), Title::of('Newcomer'), new OnboardingAnswers(['fr'], Seats::of(1), PlacePreference::online(), ['pbta']), Location::online());
    }

    public function testTheCampaignDirectoryListsTheCampaignsBySystemAndLanguage(): void
    {
        $this->published('T-1', 'gm1', $this->campaign(), Location::online());
        $this->published('T-2', 'gm2', $this->table(['srd-5.2'], 4), Location::online());
        $this->published('T-3', 'gm3', new TableDetails(PostKind::Table, ['fate-core'], ['en'], Seats::of(4), format: GameFormat::Campaign), Location::online());
        $this->published('T-4', 'gm4', $this->campaign(), Location::online());
        $this->published('P-1', 'pl1', new TableDetails(PostKind::Players, ['srd-5.2'], ['fr'], Seats::of(2), format: GameFormat::Campaign), Location::online());

        self::assertSame(['T-4', 'T-3', 'T-1'], $this->ids($this->lookingForGroup->campaigns(MemberId::of('me'), PlacePreference::online())));
        self::assertSame(['T-4', 'T-1'], $this->ids($this->lookingForGroup->campaigns(MemberId::of('me'), PlacePreference::online(), ['srd-5.2'], ['fr'])));
        self::assertSame(['T-4'], $this->ids($this->lookingForGroup->campaigns(MemberId::of('me'), PlacePreference::online(), limit: 1)));
    }

    public function testAnApplicationKeepsItsMessageAndWaitsForTheAuthor(): void
    {
        $this->published('T-1', 'gm', $this->campaign(), Location::online());

        $response = $this->lookingForGroup->apply(ListingId::of('T-1'), ResponseId::of('R-1'), MemberId::of('pl'), ApplicationMessage::of('I played twice.'));

        self::assertSame(ResponseStatus::Pending, $response->status);
        self::assertSame('pl', $response->respondent->value);
        self::assertSame('I played twice.', $this->lookingForGroup->applicationMessage(ResponseId::of('R-1'))?->text);
        self::assertSame('I played twice.', $this->messages->get(ResponseId::of('R-1'))?->text);
        self::assertNull($this->lookingForGroup->applicationMessage(ResponseId::of('R-2')));
    }

    public function testAResponseToATableTakenAtOnceKeepsItsMessage(): void
    {
        $this->published('T-1', 'gm', $this->table(['srd-5.2'], 4), Location::online());

        $response = $this->lookingForGroup->apply(ListingId::of('T-1'), ResponseId::of('R-1'), MemberId::of('pl'), ApplicationMessage::of('Hello'));

        self::assertSame(ResponseStatus::Accepted, $response->status);
        self::assertSame('Hello', $this->lookingForGroup->applicationMessage(ResponseId::of('R-1'))?->text);
    }

    public function testARefusedApplicationKeepsNoMessage(): void
    {
        $this->published('T-1', 'gm', $this->campaign(), Location::online());
        $this->members->refused = ['kid'];

        try {
            $this->lookingForGroup->apply(ListingId::of('T-1'), ResponseId::of('R-1'), MemberId::of('kid'), ApplicationMessage::of('Hello'));
            self::fail('A member refused applied.');
        } catch (ParticipationRefused) {
            self::assertNull($this->messages->get(ResponseId::of('R-1')));
        }
    }

    /**
     * @param list<string> $systems
     */
    private function table(array $systems, int $seats, ?Availability $availability = null): TableDetails
    {
        return new TableDetails(PostKind::Table, $systems, ['fr'], Seats::of($seats), false, [SafetyTool::XCard], $availability);
    }

    private function campaign(): TableDetails
    {
        return new TableDetails(PostKind::Table, ['srd-5.2'], ['fr'], Seats::of(4), safetyTools: [SafetyTool::XCard], format: GameFormat::Campaign);
    }

    private function lookingForGroup(SafetyToolPolicy $policy = SafetyToolPolicy::Recommended): LookingForGroup
    {
        return new LookingForGroup($this->matchmaking, $this->details, $this->messages, $this->systems, $this->clock, $policy, new PostRecords($this->details, $this->messages, new InMemoryLedger(), $this->listings, $this->clock));
    }

    private function publishedFrom(string $id, string $author, TableTemplate $template): void
    {
        $this->lookingForGroup->postFromTemplate(ListingId::of($id), MemberId::of($author), $template, Location::online());
        $this->matchmaking->submit(ListingId::of($id));
        $this->clock->sleep(60);
    }

    private function utc(WeeklySlot $slot): Availability
    {
        return Availability::in(new DateTimeZone('UTC'), [$slot]);
    }

    private function published(string $id, string $author, TableDetails $details, Location $location): void
    {
        $this->lookingForGroup->post(ListingId::of($id), MemberId::of($author), Title::of('A table'), $details, $location);
        $this->matchmaking->submit(ListingId::of($id));
        $this->clock->sleep(60);
    }

    /**
     * @return list<string>
     */
    private function ids(TableMatches $found): array
    {
        return array_map(static fn (TableMatch $match): string => $match->listing->listing->value, $found->matches);
    }
}
