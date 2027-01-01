<?php

declare(strict_types=1);

namespace Tilttek\Badges\Tests\Unit;

use DateTimeImmutable;
use Override;
use Phil\Resource\ResourceReference;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Tilttek\Activity\Activity;
use Tilttek\Activity\Journal;
use Tilttek\Activity\Log\InMemoryActivityLog;
use Tilttek\Activity\Projection\InMemoryCheckpoints;
use Tilttek\Activity\Projection\LiveProjections;
use Tilttek\Activity\Projection\Projections;
use Tilttek\Activity\Projection\Projector;
use Tilttek\Badges\Award;
use Tilttek\Badges\BadgeProjection;
use Tilttek\Badges\BadgeSets;
use Tilttek\Badges\Catalog;
use Tilttek\Badges\Evaluator;
use Tilttek\Badges\Exception\UnknownBadgeSet;
use Tilttek\Badges\SetRecorder;
use Tilttek\Badges\Store\InMemoryAwardStore;
use Tilttek\Badges\Store\InMemoryProgressStore;
use Tilttek\Badges\Tests\Unit\Fixture\Clock;
use Tilttek\Badges\Tests\Unit\Fixture\Dispatcher;
use Tilttek\Badges\Tests\Unit\Fixture\Observer;
use Tilttek\Sets\Exception\DefinitionConflict;
use Tilttek\Sets\Exception\UnknownSet;
use Tilttek\Sets\Sets;
use Tilttek\Sets\Store\InMemoryCompletionStore;
use Tilttek\Sets\Store\InMemoryDefinitionStore;

#[CoversClass(BadgeSets::class)]
#[CoversClass(SetRecorder::class)]
final class BadgeSetsTest extends TestCase
{
    private InMemoryAwardStore $awards;

    private InMemoryDefinitionStore $definitions;

    private InMemoryCompletionStore $completions;

    private Dispatcher $dispatcher;

    private ResourceReference $member;

    /**
     * @var array<string, array<string, mixed>>
     */
    private array $badges = [
        'first' => ['set' => 'season', 'criterion' => ['first' => ['verbs' => ['news.commented']]]],
        'reader' => ['set' => 'season', 'criterion' => ['first' => ['verbs' => ['book.read']]]],
        'old' => ['set' => 'season', 'archived' => true, 'criterion' => ['manual' => true]],
        'trial' => ['set' => 'season', 'draft' => true, 'criterion' => ['manual' => true]],
        'booth' => ['set' => 'convention', 'criterion' => ['manual' => true]],
        'loose' => ['criterion' => ['first' => ['verbs' => ['site.visited']]]],
    ];

    /**
     * @var array<string, array<string, mixed>>
     */
    private array $sets = [
        'season' => ['tiers' => [['code' => 'half', 'required' => 1]]],
        'convention' => ['additional' => true],
        'empty' => [],
    ];

    #[Override]
    protected function setUp(): void
    {
        $this->awards = new InMemoryAwardStore();
        $this->definitions = new InMemoryDefinitionStore();
        $this->completions = new InMemoryCompletionStore();
        $this->dispatcher = new Dispatcher();
        $this->member = ResourceReference::of('member', '1');
    }

    public function testTheSetsOfTheCatalogAreDefined(): void
    {
        $sets = $this->sets();

        self::assertSame(2, $sets->define());
        self::assertSame(['first', 'reader'], $this->definitions->latest('season')?->members);
        self::assertSame(['booth'], $this->definitions->latest('convention')?->members);
        self::assertNull($this->definitions->latest('empty'));
        self::assertSame(0, $sets->define());

        // Archiving a badge changes the set: it takes a new version.
        $this->badges['reader']['archived'] = true;
        $this->sets['season']['version'] = 2;
        self::assertSame(1, $this->sets()->define());
        self::assertSame(['first'], $this->definitions->latest('season')?->members);
    }

    public function testASetChangedWithoutANewVersionIsRefused(): void
    {
        $this->sets()->define();
        $this->badges['reader']['archived'] = true;

        $this->expectException(DefinitionConflict::class);
        $this->sets()->define();
    }

    public function testAMembersProgressInASet(): void
    {
        $sets = $this->sets();
        $sets->define();
        $this->give('first');
        $this->give('old');
        $this->give('trial');

        $progress = $sets->progress($this->member, 'season');
        self::assertSame([['first'], ['reader'], 50], [$progress->evaluation->owned, $progress->evaluation->missing, $progress->evaluation->percent()]);
        self::assertSame([], $progress->completions);
        self::assertSame([], $this->dispatcher->told);

        $progress = $sets->record($this->member, 'season');
        self::assertTrue($progress->tierReachedOnce('half'));
        self::assertFalse($progress->completedOnce());
        self::assertSame(['season/half member:1'], $this->dispatcher->told);

        $this->give('reader');
        self::assertTrue($sets->record($this->member, 'season')->completedOnce());
        self::assertSame(['season/half member:1', 'season member:1'], $this->dispatcher->told);
    }

    public function testTheCatalogIsCompletedWithoutTheAdditionalSets(): void
    {
        $sets = $this->sets();
        $sets->define();
        self::assertSame(['season', 'convention'], array_keys($sets->overview($this->member)));
        self::assertFalse($sets->completed($this->member));

        $this->give('first');
        $this->give('reader');
        self::assertFalse($sets->completed($this->member), 'Holding the badges records nothing.');
        $sets->record($this->member, 'season');
        self::assertTrue($sets->completed($this->member));
        self::assertFalse($sets->overview($this->member)['convention']->completedOnce());

        // A completion stays when a badge is later lost.
        $this->awards->remove(new Award('reader', $this->member, 1, new DateTimeImmutable()));
        self::assertTrue($sets->completed($this->member));
        self::assertSame(['first'], $sets->overview($this->member)['season']->evaluation->owned);
    }

    public function testAHiddenBadgeIsNotNamedBeforeItIsEarned(): void
    {
        $this->badges['vault'] = ['set' => 'season', 'hidden' => true, 'criterion' => ['manual' => true]];
        $this->badges['attic'] = ['set' => 'season', 'hidden' => true, 'criterion' => ['manual' => true]];
        $sets = $this->sets();
        $sets->define();
        $this->give('first');

        foreach ([$sets->progress($this->member, 'season'), $sets->record($this->member, 'season'), $sets->overview($this->member)['season']] as $progress) {
            self::assertStringNotContainsString('vault', serialize($progress));
            self::assertStringNotContainsString('attic', serialize($progress));
            self::assertSame(['reader', 'SECRET-1', 'SECRET-2'], $progress->evaluation->missing);
            self::assertSame(['first', 'reader', 'SECRET-1', 'SECRET-2'], $progress->evaluation->set->members);
            self::assertSame(25, $progress->evaluation->percent());
            self::assertTrue($progress->evaluation->hasReached('half'));
        }

        self::assertCount(1, $sets->progress($this->member, 'season')->completions);
        $this->give('vault');
        $progress = $sets->progress($this->member, 'season');
        self::assertSame([['first', 'vault'], ['reader', 'SECRET-1']], [$progress->evaluation->owned, $progress->evaluation->missing]);
        self::assertFalse(BadgeSets::isSecret('vault'));
        self::assertTrue(BadgeSets::isSecret($progress->evaluation->missing[1]));

        $this->give('reader');
        $this->give('attic');
        $recorded = $sets->record($this->member, 'season');
        self::assertCount(1, $recorded->recorded);
        self::assertTrue($recorded->isComplete());
    }

    public function testASetOfHiddenBadgesIsLeftOutOfTheOverviewUntilOneIsEarned(): void
    {
        $this->badges = [
            'first' => ['set' => 'season', 'criterion' => ['manual' => true]],
            'vault' => ['set' => 'convention', 'hidden' => true, 'criterion' => ['manual' => true]],
        ];
        $this->sets = ['season' => [], 'convention' => []];
        $sets = $this->sets();
        $sets->define();
        $this->give('first');
        $sets->record($this->member, 'season');

        self::assertSame(['season'], array_keys($sets->overview($this->member)));
        self::assertFalse($sets->completed($this->member), 'The set left out still counts.');

        $award = $this->give('vault');
        self::assertSame(['season', 'convention'], array_keys($sets->overview($this->member)));
        $sets->record($this->member, 'convention');
        self::assertTrue($sets->completed($this->member));

        $this->awards->remove($award);
        self::assertSame(['season', 'convention'], array_keys($sets->overview($this->member)), 'A completion stays, and stays shown.');
    }

    public function testACatalogWithOnlyAdditionalSetsIsNeverCompleted(): void
    {
        $this->badges = ['booth' => ['set' => 'convention', 'criterion' => ['manual' => true]]];
        $this->sets = ['convention' => ['additional' => true]];
        $sets = $this->sets();
        $sets->define();
        $this->give('booth');
        $sets->record($this->member, 'convention');

        self::assertTrue($sets->overview($this->member)['convention']->completedOnce());
        self::assertFalse($sets->completed($this->member));
    }

    public function testAnUnknownSet(): void
    {
        $this->expectExceptionObject(UnknownBadgeSet::named('winter'));
        $this->sets()->progress($this->member, 'winter');
    }

    public function testAnUnknownSetIsNotRecorded(): void
    {
        $this->expectExceptionObject(UnknownBadgeSet::named('winter'));
        $this->sets()->record($this->member, 'winter');
    }

    public function testASetNeverDefined(): void
    {
        $this->expectExceptionObject(UnknownSet::named('season'));
        $this->sets()->record($this->member, 'season');
    }

    public function testTheProjectionRecordsTheSetOfABadge(): void
    {
        $sets = $this->sets();
        $sets->define();

        $observer = new Observer();
        $catalog = Catalog::fromArray($this->badges, 'UTC', $this->sets);
        $progress = new InMemoryProgressStore();
        $projection = new BadgeProjection(new Evaluator($catalog, $progress), $progress, $this->awards, new SetRecorder($sets, $observer));
        $log = new InMemoryActivityLog();
        $journal = new Journal($log, new Clock(), observers: [new LiveProjections(new Projector($log, new InMemoryCheckpoints()), new Projections([$projection]))]);

        $journal->record(Activity::of('v1', 'member:1', 'site.visited', new DateTimeImmutable('2026-11-01 10:00:00 UTC')));
        self::assertSame(['awarded loose member:1 #1'], $observer->told);
        self::assertSame([], $this->dispatcher->told);

        $journal->record(Activity::of('c1', 'member:1', 'news.commented', new DateTimeImmutable('2026-11-01 11:00:00 UTC')));
        $journal->record(Activity::of('r1', 'member:1', 'book.read', new DateTimeImmutable('2026-11-01 12:00:00 UTC')));
        self::assertSame(['awarded loose member:1 #1', 'awarded first member:1 #1', 'awarded reader member:1 #1'], $observer->told);
        self::assertSame(['season/half member:1', 'season member:1'], $this->dispatcher->told);
    }

    public function testTheRecorderWorksAloneAndPassesRevocations(): void
    {
        $sets = $this->sets();
        $sets->define();

        $catalog = Catalog::fromArray($this->badges, 'UTC', $this->sets);
        $award = $this->give('first');

        $alone = new SetRecorder($sets);
        $alone->awarded($award, $catalog->get('first'));
        $alone->revoked($award, $catalog->get('first'));
        self::assertSame(['season/half member:1'], $this->dispatcher->told);

        $observer = new Observer();
        $recorder = new SetRecorder($sets, $observer);
        $recorder->revoked($award, $catalog->get('first'));
        self::assertSame(['revoked first member:1 #1'], $observer->told);
        self::assertTrue($sets->progress($this->member, 'season')->tierReachedOnce('half'));
    }

    public function testTheRecorderLeavesTheDraftsAndArchivedBadges(): void
    {
        $sets = $this->sets();
        $catalog = Catalog::fromArray($this->badges, 'UTC', $this->sets);
        $recorder = new SetRecorder($sets);

        // No set is defined: recording one would throw.
        foreach (['old', 'trial', 'loose'] as $code) {
            $recorder->awarded($this->give($code), $catalog->get($code));
        }

        self::assertSame([], $this->dispatcher->told);
    }

    public function testTheObserverIsToldBeforeTheSetIsRecorded(): void
    {
        $sets = $this->sets();
        $catalog = Catalog::fromArray($this->badges, 'UTC', $this->sets);
        $observer = new Observer();
        $award = $this->give('first');

        try {
            new SetRecorder($sets, $observer)->awarded($award, $catalog->get('first'));
            self::fail('The set was never defined.');
        } catch (UnknownSet) {
            self::assertSame(['awarded first member:1 #1'], $observer->told);
        }

        $observer->failures = 1;

        try {
            $sets->define();
            new SetRecorder($sets, $observer)->awarded($award, $catalog->get('first'));
            self::fail('The observer failed.');
        } catch (RuntimeException) {
            self::assertSame([], $this->dispatcher->told);
        }
    }

    private function sets(): BadgeSets
    {
        return new BadgeSets(
            Catalog::fromArray($this->badges, 'UTC', $this->sets),
            new Sets($this->definitions, $this->completions, new Clock(), $this->dispatcher),
            $this->awards,
        );
    }

    private function give(string $badge): Award
    {
        $award = new Award($badge, $this->member, 1, new DateTimeImmutable('2026-11-01 10:00:00 UTC'));
        $this->awards->add($award);

        return $award;
    }
}
