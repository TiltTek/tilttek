<?php

declare(strict_types=1);

namespace Tilttek\Spotlight\Tests\Unit;

use DateTimeImmutable;
use DateTimeZone;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Clock\MockClock;
use Tilttek\Spotlight\Event\HandLowered;
use Tilttek\Spotlight\Event\HandRaised;
use Tilttek\Spotlight\Event\PlayerJoined;
use Tilttek\Spotlight\Event\PlayerLeft;
use Tilttek\Spotlight\Event\SceneEnded;
use Tilttek\Spotlight\Event\SceneGiven;
use Tilttek\Spotlight\Event\SpotlightPaused;
use Tilttek\Spotlight\Event\SpotlightResumed;
use Tilttek\Spotlight\Event\TableClosed;
use Tilttek\Spotlight\Event\TableOpened;
use Tilttek\Spotlight\Exception\InvalidSpotlight;
use Tilttek\Spotlight\Exception\SpotlightException;
use Tilttek\Spotlight\Exception\SpotlightNotFound;
use Tilttek\Spotlight\Exception\SpotlightRefused;
use Tilttek\Spotlight\FairnessPolicy;
use Tilttek\Spotlight\PlayerShare;
use Tilttek\Spotlight\Spotlight;
use Tilttek\Spotlight\Store\InMemoryTableStore;
use Tilttek\Spotlight\Table;
use Tilttek\Spotlight\Tests\Unit\Fixture\Observed;
use Tilttek\Spotlight\View\PlayerSpotlight;
use Tilttek\Spotlight\View\SpotlightView;
use Tilttek\Spotlight\Visibility;

#[CoversClass(Spotlight::class)]
#[CoversClass(SpotlightNotFound::class)]
#[CoversClass(SpotlightRefused::class)]
#[CoversClass(SpotlightView::class)]
#[CoversClass(PlayerSpotlight::class)]
#[CoversClass(TableOpened::class)]
#[CoversClass(SceneGiven::class)]
#[CoversClass(SceneEnded::class)]
#[CoversClass(HandRaised::class)]
#[CoversClass(HandLowered::class)]
#[CoversClass(SpotlightPaused::class)]
#[CoversClass(SpotlightResumed::class)]
#[CoversClass(PlayerJoined::class)]
#[CoversClass(PlayerLeft::class)]
#[CoversClass(TableClosed::class)]
final class SpotlightTest extends TestCase
{
    private const int SECOND = 1_000;

    private MockClock $now;

    private Observed $observed;

    private Spotlight $spotlight;

    protected function setUp(): void
    {
        $store = new InMemoryTableStore();
        $this->now = new MockClock(new DateTimeImmutable('2027-01-01 19:00:00', new DateTimeZone('UTC')));
        $this->observed = new Observed();
        $this->spotlight = new Spotlight($store, $this->now, $this->observed);
    }

    public function testAnOpenedTableHasNoHolderAndNoQueue(): void
    {
        $table = $this->spotlight->open('table', ['ada', 'bo', 'cy']);

        self::assertSame(1, $table->version);
        self::assertSame(['ada', 'bo', 'cy'], array_map(static fn (PlayerShare $player): string => $player->id, $table->players));
        self::assertNull($table->holder);
        self::assertSame([], $table->queue);
        self::assertSame(Visibility::GameMaster, $table->visibility);
        self::assertSame(50, $table->policy->behindBelow);
        self::assertEquals([new TableOpened('table')], $this->observed->take());
        self::assertSame($table, $this->spotlight->table('table'));

        $shared = $this->spotlight->open('shared', ['ada'], Visibility::Table, new FairnessPolicy(25));
        self::assertSame(Visibility::Table, $shared->visibility);
        self::assertSame(25, $shared->policy->behindBelow);
    }

    public function testATableIsOpenedOnce(): void
    {
        $this->spotlight->open('table', ['ada']);
        $this->observed->take();

        try {
            $this->spotlight->open('table', ['bo']);
            self::fail('The identifier is taken.');
        } catch (SpotlightRefused $spotlightRefused) {
            self::assertSame('A table has the identifier table.', $spotlightRefused->getMessage());
        }

        self::assertSame([], $this->observed->take());

        $this->expectException(InvalidSpotlight::class);
        $this->spotlight->open('other', ['ada', 'ada']);
    }

    public function testAnUnknownTableOrPlayerIsNotFound(): void
    {
        try {
            $this->spotlight->table('none');
            self::fail('No table has the identifier.');
        } catch (SpotlightNotFound $spotlightNotFound) {
            self::assertSame('No table has the identifier none.', $spotlightNotFound->getMessage());
            self::assertInstanceOf(SpotlightException::class, $spotlightNotFound);
        }

        $this->spotlight->open('table', ['ada']);
        foreach ([
            fn (): Table => $this->spotlight->give('table', 'zed'),
            fn (): Table => $this->spotlight->raiseHand('table', 'zed'),
            fn (): Table => $this->spotlight->lowerHand('table', 'zed'),
            fn (): Table => $this->spotlight->leave('table', 'zed'),
        ] as $call) {
            try {
                $call();
                self::fail('The table has no such player.');
            } catch (SpotlightNotFound $exception) {
                self::assertSame('The table table has no player zed.', $exception->getMessage());
            }
        }

        $this->expectException(InvalidSpotlight::class);
        $this->spotlight->table('not an identifier');
    }

    public function testGivingTheSceneCountsTheTimeOfTheOneBefore(): void
    {
        $this->spotlight->open('table', ['ada', 'bo']);
        $this->observed->take();

        $given = $this->spotlight->give('table', 'ada');
        self::assertSame('ada', $given->holder);
        self::assertSame(1, $this->found($given->player('ada'))->scenes);
        self::assertEquals($this->now->now(), $given->runningSince);
        self::assertEquals([new SceneGiven('table', 'ada')], $this->observed->take());

        $this->now->sleep(90);
        $passed = $this->spotlight->give('table', 'bo');
        self::assertSame('bo', $passed->holder);
        self::assertSame(90 * self::SECOND, $this->found($passed->player('ada'))->held);
        self::assertEquals($this->now->now(), $this->found($passed->player('ada'))->lastSceneEndedAt);
        self::assertSame(0, $this->found($passed->player('bo'))->held);
        self::assertSame(1, $this->found($passed->player('bo'))->scenes);
        self::assertSame(0, $passed->sceneElapsed);
        self::assertEquals([new SceneEnded('table', 'ada', 90 * self::SECOND), new SceneGiven('table', 'bo')], $this->observed->take());
    }

    public function testGivingTheSceneToItsHolderChangesNothing(): void
    {
        $this->spotlight->open('table', ['ada', 'bo']);
        $given = $this->spotlight->give('table', 'ada');
        $this->observed->take();
        $this->now->sleep(10);

        self::assertSame($given, $this->spotlight->give('table', 'ada'));
        self::assertSame([], $this->observed->take());
    }

    public function testGivingTheSceneTakesThePlayerOutOfTheQueue(): void
    {
        $this->spotlight->open('table', ['ada', 'bo', 'cy']);
        $this->spotlight->raiseHand('table', 'bo');
        $this->spotlight->raiseHand('table', 'cy');

        $this->observed->take();

        $table = $this->spotlight->give('table', 'cy');
        self::assertSame(['bo'], $table->queue);
        self::assertFalse($this->found($table->player('cy'))->isWaiting());
        self::assertTrue($this->found($table->player('bo'))->isWaiting());
        self::assertEquals([new SceneGiven('table', 'cy')], $this->observed->take());
    }

    public function testASceneGivenWhilePausedCountsFromTheResume(): void
    {
        $this->spotlight->open('table', ['ada', 'bo']);
        $this->spotlight->pause('table');

        $given = $this->spotlight->give('table', 'ada');
        self::assertTrue($given->paused);
        self::assertNull($given->runningSince);

        $this->now->sleep(60);
        self::assertSame(0, $this->found($this->spotlight->view('table')->player('ada'))->held);

        $resumed = $this->spotlight->resume('table');
        self::assertEquals($this->now->now(), $resumed->runningSince);
        $this->now->sleep(5);
        self::assertSame(5 * self::SECOND, $this->found($this->spotlight->view('table')->player('ada'))->held);
    }

    public function testPausingStopsTheCountAndResumingRunsItAgain(): void
    {
        $this->spotlight->open('table', ['ada', 'bo']);
        $this->spotlight->give('table', 'ada');

        $this->observed->take();
        $this->now->sleep(30);

        $paused = $this->spotlight->pause('table');
        self::assertTrue($paused->paused);
        self::assertNull($paused->runningSince);
        self::assertSame(30 * self::SECOND, $paused->sceneElapsed);
        self::assertSame($paused, $this->spotlight->pause('table'), 'Pausing twice changes nothing.');
        self::assertEquals([new SpotlightPaused('table')], $this->observed->take());

        $this->now->sleep(600);
        $resumed = $this->spotlight->resume('table');
        self::assertFalse($resumed->paused);
        self::assertSame($resumed, $this->spotlight->resume('table'), 'Resuming twice changes nothing.');
        self::assertEquals([new SpotlightResumed('table')], $this->observed->take());

        $this->now->sleep(10);
        $passed = $this->spotlight->give('table', 'bo');
        self::assertSame(40 * self::SECOND, $this->found($passed->player('ada'))->held);
        self::assertEquals([new SceneEnded('table', 'ada', 40 * self::SECOND), new SceneGiven('table', 'bo')], $this->observed->take());
    }

    public function testATableResumedWithNoHolderCountsNothing(): void
    {
        $this->spotlight->open('table', ['ada']);
        $this->spotlight->pause('table');

        $resumed = $this->spotlight->resume('table');

        self::assertNull($resumed->runningSince);
        self::assertFalse($resumed->paused);
    }

    public function testReleasingTheSceneCountsItAndLeavesItToNoOne(): void
    {
        $this->spotlight->open('table', ['ada', 'bo']);
        $before = $this->spotlight->release('table');
        self::assertSame(1, $before->version, 'A table where no one holds the scene does not change.');

        $this->spotlight->give('table', 'ada');
        $this->observed->take();
        $this->now->sleep(12);

        $released = $this->spotlight->release('table');
        self::assertNull($released->holder);
        self::assertNull($released->runningSince);
        self::assertSame(0, $released->sceneElapsed);
        self::assertSame(12 * self::SECOND, $this->found($released->player('ada'))->held);
        self::assertEquals([new SceneEnded('table', 'ada', 12 * self::SECOND)], $this->observed->take());

        $this->now->sleep(100);
        self::assertSame(12 * self::SECOND, $this->spotlight->view('table')->total);
    }

    public function testRaisedHandsWaitInOrder(): void
    {
        $this->spotlight->open('table', ['ada', 'bo', 'cy']);
        $this->spotlight->give('table', 'ada');

        $this->observed->take();

        $this->spotlight->raiseHand('table', 'cy');
        $this->now->sleep(4);
        $table = $this->spotlight->raiseHand('table', 'bo');
        self::assertSame(['cy', 'bo'], $table->queue);
        self::assertEquals($this->now->now(), $this->found($table->player('bo'))->waitingSince);
        self::assertEquals([new HandRaised('table', 'cy'), new HandRaised('table', 'bo')], $this->observed->take());

        self::assertSame($table, $this->spotlight->raiseHand('table', 'cy'), 'A raised hand does not move.');
        self::assertSame($table, $this->spotlight->raiseHand('table', 'ada'), 'The holder does not wait.');
        self::assertSame([], $this->observed->take());

        $lowered = $this->spotlight->lowerHand('table', 'cy');
        self::assertSame(['bo'], $lowered->queue);
        self::assertFalse($this->found($lowered->player('cy'))->isWaiting());
        self::assertSame($lowered, $this->spotlight->lowerHand('table', 'cy'), 'A lowered hand does not change.');
        self::assertEquals([new HandLowered('table', 'cy')], $this->observed->take());
    }

    public function testRaisingAndLoweringAHandKeepsTheSceneAndThePause(): void
    {
        $this->spotlight->open('table', ['ada', 'bo']);
        $this->spotlight->give('table', 'ada');

        $this->now->sleep(3);
        $this->spotlight->pause('table');

        $raised = $this->spotlight->raiseHand('table', 'bo');
        self::assertSame(['ada', 3 * self::SECOND, null, true], [$raised->holder, $raised->sceneElapsed, $raised->runningSince, $raised->paused]);

        $lowered = $this->spotlight->lowerHand('table', 'bo');
        self::assertSame(['ada', 3 * self::SECOND, null, true], [$lowered->holder, $lowered->sceneElapsed, $lowered->runningSince, $lowered->paused]);
    }

    public function testTheNextSceneGoesToTheFirstRaisedHand(): void
    {
        $this->spotlight->open('table', ['ada', 'bo', 'cy']);
        $this->spotlight->raiseHand('table', 'cy');
        $this->spotlight->raiseHand('table', 'bo');

        self::assertSame('cy', $this->spotlight->view('table')->suggested);
        $table = $this->spotlight->giveNext('table');
        self::assertSame('cy', $table->holder);
        self::assertSame(['bo'], $table->queue);
    }

    public function testWithoutRaisedHandsTheNextSceneGoesToThePlayerWhoHeldItTheLeast(): void
    {
        $this->spotlight->open('table', ['ada', 'bo', 'cy']);

        self::assertSame('ada', $this->spotlight->view('table')->suggested, 'The first seat at first.');
        self::assertSame('ada', $this->spotlight->giveNext('table')->holder);
        $this->now->sleep(10);
        self::assertSame('bo', $this->spotlight->giveNext('table')->holder, 'The holder is left out; a tie goes to the seat order.');
        $this->now->sleep(5);
        self::assertSame('cy', $this->spotlight->giveNext('table')->holder);
        $this->now->sleep(20);

        // ada 10 s, bo 5 s, cy holding 20 s.
        self::assertSame('bo', $this->spotlight->giveNext('table')->holder);
    }

    public function testAtEqualTimeTheNextSceneGoesToWhoWaitedLongestSinceTheirLast(): void
    {
        $this->spotlight->open('table', ['ada', 'bo', 'cy', 'di']);
        $this->spotlight->give('table', 'ada');

        $this->now->sleep(10);
        $this->spotlight->give('table', 'bo');
        $this->now->sleep(10);
        $this->spotlight->give('table', 'cy');
        $this->now->sleep(10);
        $this->spotlight->release('table');

        // ada, bo and cy held 10 s each; di none.
        self::assertSame('di', $this->spotlight->view('table')->suggested);
        $this->spotlight->give('table', 'di');
        $this->now->sleep(10);
        $this->spotlight->release('table');

        // Everyone held 10 s: ada's scene ended first.
        self::assertSame('ada', $this->spotlight->view('table')->suggested);
        $this->spotlight->give('table', 'ada');
        self::assertSame('bo', $this->spotlight->view('table')->suggested);
    }

    public function testAPlayerWhoNeverHadTheSceneComesBeforeAPlayerAtEqualTime(): void
    {
        $this->spotlight->open('table', ['ada', 'bo', 'cy']);
        $this->spotlight->give('table', 'ada');
        $this->spotlight->give('table', 'bo');

        // ada ended a scene of 0 ms and cy never had one: at equal time, cy comes first.
        self::assertSame('cy', $this->spotlight->view('table')->suggested);
    }

    public function testScenesEndedAtTheSameMomentGoToTheSeatOrder(): void
    {
        $this->spotlight->open('table', ['ada', 'bo', 'cy']);
        $this->spotlight->give('table', 'ada');
        $this->spotlight->give('table', 'bo');
        $this->spotlight->give('table', 'cy');

        // ada and bo each ended a scene of 0 ms at the same moment.
        self::assertSame('ada', $this->spotlight->view('table')->suggested);
    }

    public function testATableWhereNoOneElseCanTakeTheSceneDoesNotChange(): void
    {
        $this->spotlight->open('table', ['ada']);
        $given = $this->spotlight->giveNext('table');
        self::assertSame('ada', $given->holder);
        self::assertNull($this->spotlight->view('table')->suggested);
        self::assertSame($given, $this->spotlight->giveNext('table'));
    }

    public function testAPlayerJoinsInTheLastSeat(): void
    {
        $this->spotlight->open('table', ['ada']);
        $this->spotlight->give('table', 'ada');
        $this->spotlight->pause('table');

        $this->observed->take();

        $table = $this->spotlight->join('table', 'bo');
        self::assertSame(['ada', 'bo'], array_map(static fn (PlayerShare $player): string => $player->id, $table->players));
        self::assertSame(['ada', true], [$table->holder, $table->paused]);
        self::assertEquals([new PlayerJoined('table', 'bo')], $this->observed->take());

        try {
            $this->spotlight->join('table', 'bo');
            self::fail('The player is at the table already.');
        } catch (SpotlightRefused $spotlightRefused) {
            self::assertSame('The player bo is at the table already.', $spotlightRefused->getMessage());
        }

        $this->expectException(InvalidSpotlight::class);
        $this->spotlight->join('table', 'not an identifier');
    }

    public function testATableOfTwentyIsFull(): void
    {
        $this->spotlight->open('table', array_map(static fn (int $seat): string => 'p'.$seat, range(1, 20)));

        try {
            $this->spotlight->join('table', 'p21');
            self::fail('The table is full.');
        } catch (InvalidSpotlight $invalidSpotlight) {
            self::assertSame('A table has 1 to 20 players.', $invalidSpotlight->getMessage());
        }
    }

    public function testAPlayerLeavesWithTheirCount(): void
    {
        $this->spotlight->open('table', ['ada', 'bo', 'cy']);
        $this->spotlight->give('table', 'bo');
        $this->spotlight->raiseHand('table', 'cy');
        $this->spotlight->raiseHand('table', 'ada');

        $this->observed->take();
        $this->now->sleep(8);

        $left = $this->spotlight->leave('table', 'bo');
        self::assertSame(['ada', 'cy'], array_map(static fn (PlayerShare $player): string => $player->id, $left->players));
        self::assertNull($left->holder);
        self::assertSame(0, $left->sceneElapsed);
        self::assertEquals([new SceneEnded('table', 'bo', 8 * self::SECOND), new PlayerLeft('table', 'bo')], $this->observed->take());

        $gone = $this->spotlight->leave('table', 'cy');
        self::assertSame(['ada'], $gone->queue);
        self::assertEquals([new PlayerLeft('table', 'cy')], $this->observed->take());

        try {
            $this->spotlight->leave('table', 'ada');
            self::fail('The last player does not leave.');
        } catch (SpotlightRefused $spotlightRefused) {
            self::assertSame('The last player of a table does not leave it: close the table.', $spotlightRefused->getMessage());
        }
    }

    public function testAPlayerLeavingKeepsTheSceneOfAnother(): void
    {
        $this->spotlight->open('table', ['ada', 'bo']);
        $this->spotlight->give('table', 'ada');

        $this->now->sleep(3);

        $left = $this->spotlight->leave('table', 'bo');
        self::assertSame('ada', $left->holder);
        $this->now->sleep(2);
        self::assertSame(5 * self::SECOND, $this->found($this->spotlight->view('table')->player('ada'))->held);
    }

    public function testAClosedTableCountsTheSceneAndChangesNoMore(): void
    {
        $this->spotlight->open('table', ['ada', 'bo']);
        $this->spotlight->give('table', 'ada');
        $this->spotlight->raiseHand('table', 'bo');

        $this->observed->take();
        $this->now->sleep(7);

        $closed = $this->spotlight->close('table');
        self::assertTrue($closed->closed);
        self::assertNull($closed->holder);
        self::assertNull($closed->runningSince);
        self::assertSame([], $closed->queue);
        self::assertFalse($this->found($closed->player('bo'))->isWaiting());
        self::assertSame(7 * self::SECOND, $this->found($closed->player('ada'))->held);
        self::assertEquals([new SceneEnded('table', 'ada', 7 * self::SECOND), new TableClosed('table')], $this->observed->take());
        self::assertNull($this->spotlight->view('table')->suggested);
        self::assertTrue($this->spotlight->view('table')->closed);

        foreach ([
            fn (): Table => $this->spotlight->give('table', 'bo'),
            fn (): Table => $this->spotlight->giveNext('table'),
            fn (): Table => $this->spotlight->release('table'),
            fn (): Table => $this->spotlight->raiseHand('table', 'bo'),
            fn (): Table => $this->spotlight->lowerHand('table', 'bo'),
            fn (): Table => $this->spotlight->pause('table'),
            fn (): Table => $this->spotlight->resume('table'),
            fn (): Table => $this->spotlight->join('table', 'cy'),
            fn (): Table => $this->spotlight->leave('table', 'bo'),
            fn (): Table => $this->spotlight->close('table'),
        ] as $call) {
            try {
                $call();
                self::fail('A closed table changes no more.');
            } catch (SpotlightRefused $exception) {
                self::assertSame('The table table is closed.', $exception->getMessage());
            }
        }

        self::assertSame([], $this->observed->take());
    }

    public function testATableClosedWithNoSceneInProgressSaysOnlyThatItIsClosed(): void
    {
        $this->spotlight->open('table', ['ada', 'bo']);
        $this->observed->take();

        $this->spotlight->close('table');

        self::assertEquals([new TableClosed('table')], $this->observed->take());
    }

    public function testAPausedTableClosesPausedWithNoSceneTime(): void
    {
        $this->spotlight->open('table', ['ada']);
        $this->spotlight->give('table', 'ada');

        $this->now->sleep(2);
        $this->spotlight->pause('table');

        $closed = $this->spotlight->close('table');
        self::assertSame([true, 0, 2 * self::SECOND], [$closed->paused, $closed->sceneElapsed, $this->found($closed->player('ada'))->held]);
    }

    public function testTheViewGivesEachPlayersShare(): void
    {
        $this->spotlight->open('table', ['ada', 'bo', 'cy', 'di'], Visibility::GameMaster, new FairnessPolicy(50, 60 * self::SECOND));
        $this->spotlight->give('table', 'ada');

        $this->now->sleep(30);
        $this->spotlight->give('table', 'bo');
        $this->now->sleep(10);
        $this->spotlight->raiseHand('table', 'di');
        $this->now->sleep(20);
        $this->spotlight->raiseHand('table', 'cy');
        $this->now->sleep(15);

        // ada 30 s, ended 45 s ago; bo holding for 45 s; di waiting 35 s; cy waiting 15 s. 75 s in all, fair share 18.75 s.
        $view = $this->spotlight->view('table');
        self::assertSame('table', $view->table);
        self::assertSame('bo', $view->holder);
        self::assertFalse($view->paused);
        self::assertFalse($view->closed);
        self::assertSame(75 * self::SECOND, $view->total);
        self::assertSame('di', $view->suggested);
        self::assertSame(['di', 'cy'], $view->queue);
        self::assertSame(5, $view->version);

        self::assertEquals(new PlayerSpotlight('ada', 30_000, 1, 4_000, false, null, null, 45_000, false), $view->player('ada'));
        self::assertEquals(new PlayerSpotlight('bo', 45_000, 1, 6_000, true, null, null, 0, false), $view->player('bo'));
        self::assertEquals(new PlayerSpotlight('cy', 0, 0, 0, false, 2, 15_000, null, true), $view->player('cy'));
        self::assertEquals(new PlayerSpotlight('di', 0, 0, 0, false, 1, 35_000, null, true), $view->player('di'));
        self::assertNull($view->player('zed'));
        self::assertSame(['ada', 'bo', 'cy', 'di'], array_map(static fn (PlayerSpotlight $player): string => $player->player, $view->players));
    }

    public function testNoOneIsBehindBeforeTheWarmUp(): void
    {
        $this->spotlight->open('table', ['ada', 'bo'], Visibility::GameMaster, new FairnessPolicy(50, 60 * self::SECOND));
        $this->spotlight->give('table', 'ada');

        $this->now->sleep(59);
        self::assertFalse($this->found($this->spotlight->view('table')->player('bo'))->behind);

        $this->now->sleep(1);
        self::assertTrue($this->found($this->spotlight->view('table')->player('bo'))->behind);
        self::assertFalse($this->found($this->spotlight->view('table')->player('ada'))->behind);
    }

    public function testAnEmptyTableHasNoShares(): void
    {
        $this->spotlight->open('table', ['ada', 'bo']);
        $view = $this->spotlight->view('table');

        self::assertSame(0, $view->total);
        self::assertSame([0, 0], array_map(static fn (PlayerSpotlight $player): int => $player->share, $view->players));
        self::assertSame([false, false], array_map(static fn (PlayerSpotlight $player): bool => $player->behind, $view->players));
    }

    public function testTheGameMasterSeesEverythingAndTheTableOnlyWhatItMay(): void
    {
        $this->spotlight->open('table', ['ada', 'bo']);
        $this->spotlight->give('table', 'ada');
        $this->spotlight->raiseHand('table', 'bo');

        $this->now->sleep(2);
        $view = $this->spotlight->view('table');

        $whole = [
            'table' => 'table',
            'holder' => 'ada',
            'paused' => false,
            'closed' => false,
            'visibility' => 'game-master',
            'total' => 2_000,
            'suggested' => 'bo',
            'queue' => ['bo'],
            'players' => [
                ['player' => 'ada', 'held' => 2_000, 'scenes' => 1, 'share' => 10_000, 'holding' => true, 'waitingPosition' => null, 'waitingFor' => null, 'sinceLastScene' => 0, 'behind' => false],
                ['player' => 'bo', 'held' => 0, 'scenes' => 0, 'share' => 0, 'holding' => false, 'waitingPosition' => 1, 'waitingFor' => 2_000, 'sinceLastScene' => null, 'behind' => false],
            ],
            'version' => 3,
        ];
        self::assertSame($whole, $view->toArray());
        self::assertSame([
            'table' => 'table',
            'holder' => 'ada',
            'paused' => false,
            'closed' => false,
            'visibility' => 'game-master',
            'queue' => ['bo'],
            'players' => [
                ['player' => 'ada', 'holding' => true, 'waitingPosition' => null],
                ['player' => 'bo', 'holding' => false, 'waitingPosition' => 1],
            ],
            'version' => 3,
        ], $view->toTableArray());

        $this->spotlight->open('shared', ['ada'], Visibility::Table);
        $shared = $this->spotlight->view('shared');
        self::assertSame('table', $shared->toArray()['visibility']);
        self::assertSame($shared->toArray(), $shared->toTableArray());
    }

    /**
     * @template T of object
     *
     * @param ?T $value
     *
     * @return T
     */
    private function found(?object $value): object
    {
        self::assertNotNull($value);

        return $value;
    }

    public function testTheServiceWorksWithoutAnObserver(): void
    {
        $spotlight = new Spotlight(new InMemoryTableStore(), $this->now);
        $spotlight->open('table', ['ada', 'bo']);

        self::assertSame('ada', $spotlight->give('table', 'ada')->holder);
    }
}
