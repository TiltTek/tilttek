<?php

declare(strict_types=1);

namespace Tilttek\CosplayContestBundle\Tests\Unit\Application;

use Closure;
use Phil\ProposalReview\Exception\ProposalReviewException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Throwable;
use Tilttek\CosplayContest\Division;
use Tilttek\CosplayContest\Exception\UnknownEntry;
use Tilttek\CosplayContestBundle\Application\JuryRoom;
use Tilttek\CosplayContestBundle\Application\ScoreSheet;
use Tilttek\CosplayContestBundle\Application\Show;
use Tilttek\CosplayContestBundle\Application\Timetable;
use Tilttek\CosplayContestBundle\Domain\Exception\ContestRefused;
use Tilttek\CosplayContestBundle\Tests\Unit\Fixture\Database;
use Tilttek\CosplayContestBundle\Tests\Unit\Fixture\Site;

#[CoversClass(ContestRefused::class)]
#[CoversClass(JuryRoom::class)]
#[CoversClass(ScoreSheet::class)]
#[CoversClass(Show::class)]
final class JuryRoomTest extends TestCase
{
    public function testAJudgeScoresTheEntriesOfTheirDivisionOnly(): void
    {
        $site = $this->site();
        $site->enter('e-3', 'cleo', 'solo');
        $site->judging();
        $site->jury->score('gala', 'e-1', 'jo', Site::grid(8));
        $site->jury->score('gala', 'e-1', 'jo', Site::grid(6));

        $sheet = $site->show()->scores['e-1']['jo'];
        self::assertSame([Site::grid(6), '2026-06-02 11:00'], [$sheet->scores, $sheet->givenAt->format('Y-m-d H:i')]);

        foreach ([['e-3', 'jo'], ['e-1', 'ada'], ['e-1', 'bob'], ['ghost', 'jo']] as [$entry, $judge]) {
            $this->assertUnknown(static fn () => $site->jury->score('gala', $entry, $judge, Site::grid(8)));
            $this->assertUnknown(static fn () => $site->jury->recuse('gala', $entry, $judge));
        }

        self::assertCount(1, $site->show()->scores);
    }

    public function testAGridIsCompleteAndInItsBounds(): void
    {
        $site = $this->site();
        $site->judging();

        foreach ([Site::grid(11), Site::grid(-1), \array_slice(Site::grid(8), 1), Site::grid(8) + ['luck' => 1], []] as $grid) {
            try {
                $site->jury->score('gala', 'e-1', 'jo', $grid);
                self::fail('The grid is refused.');
            } catch (ProposalReviewException) {
                self::assertSame([], $site->show()->scores);
            }
        }
    }

    public function testNobodyScoresOutsideTheJudging(): void
    {
        $site = $this->site();
        $this->assertReason('judging', static fn () => $site->jury->score('gala', 'e-1', 'jo', Site::grid(8)));
        $site->clock->modify('2026-06-02 12:00 UTC');
        $this->assertReason('judging', static fn () => $site->jury->score('gala', 'e-1', 'jo', Site::grid(8)));

        $site->registry->configure(Site::contest(), new Timetable(), true, true);
        $this->assertReason('judging', static fn () => $site->jury->score('gala', 'e-1', 'jo', Site::grid(8)));
        self::assertSame([], $site->jury->standings($site->show()));
    }

    /**
     * Who registered an entry without wearing one of its costumes, or joined it later, never counts for it.
     */
    public function testAJudgeNeverCountsForTheirOwnEntry(): void
    {
        $site = $this->site();
        $site->enter('e-3', 'kim', people: ['cleo']);
        $site->judging();
        $this->assertUnknown(static fn () => $site->jury->score('gala', 'e-3', 'kim', Site::grid(10)));
        $this->assertUnknown(static fn () => $site->jury->recuse('gala', 'e-3', 'kim'));

        foreach (['jo', 'kim', 'lou'] as $judge) {
            $site->jury->score('gala', 'e-1', $judge, Site::grid(8));
        }

        self::assertSame([3, true], $this->standing($site, 'e-1'));
        $site->registry->correct('gala', Site::entry('e-1', people: ['ada', 'jo']), true);
        self::assertSame([2, false], $this->standing($site, 'e-1'));
    }

    public function testAnEntryLeftToTheOthersIsScoredNoMore(): void
    {
        $site = $this->site();
        $site->jury->recuse('gala', 'e-1', 'jo');
        $site->judging();
        $this->assertUnknown(static fn () => $site->jury->score('gala', 'e-1', 'jo', Site::grid(8)));
        $this->assertUnknown(static fn () => $site->jury->recuse('gala', 'e-1', 'jo'));
        self::assertSame(['e-1' => ['jo']], $site->show()->recusals);

        $site->jury->recuse('gala', 'e-1', 'kim');
        self::assertSame(['e-1' => ['jo', 'kim']], $site->show()->recusals);
        $site->jury->score('gala', 'e-2', 'jo', Site::grid(8));
        $this->assertReason('judged', static fn () => $site->jury->recuse('gala', 'e-2', 'jo'));
    }

    public function testAJudgeTakenOutLeavesWithTheirScoresOfThatDivision(): void
    {
        $site = $this->site();
        $site->enter('e-3', 'cleo', 'solo');
        $site->jury->seat('gala', 'solo', 'jo', true);
        $site->jury->seat('gala', 'solo', 'jo', true);
        $site->jury->recuse('gala', 'e-2', 'jo');
        $site->jury->recuse('gala', 'e-2', 'kim');
        $site->judging();

        foreach ([['e-1', 'jo'], ['e-1', 'kim'], ['e-3', 'jo']] as [$entry, $judge]) {
            $site->jury->score('gala', $entry, $judge, Site::grid(8));
        }

        $site->jury->seat('gala', '42', 'jo', false);
        $show = $site->show();
        self::assertSame([['kim', 'lou'], ['jo']], [$show->judges['42'], $show->judges['solo']]);
        self::assertSame(['e-1' => ['kim'], 'e-3' => ['jo']], array_map(array_keys(...), $show->scores));
        self::assertSame(['e-2' => ['kim']], $show->recusals);

        $this->assertUnknown(static fn () => $site->jury->seat('gala', 'ghost', 'jo', true));
        $site->jury->seat('gala', '42', 'ghost', false);
        self::assertSame(['kim', 'lou'], $site->show()->judges['42']);
    }

    public function testAWaitingEntryIsNotJudged(): void
    {
        $site = $this->site();
        $site->jury->seat('gala', 'solo', 'jo', true);

        foreach (['cleo', 'dan', 'eve'] as $member) {
            $site->enter('e-'.$member, $member, 'solo');
        }

        $site->judging();
        $this->assertUnknown(static fn () => $site->jury->score('gala', 'e-eve', 'jo', Site::grid(8)));
        self::assertCount(2, $site->jury->standings($site->show())['solo']);
    }

    public function testAJudgeWhoseIdentifierIsANumber(): void
    {
        $site = $this->site();
        $site->jury->seat('gala', '42', '42', true);
        $site->judging();
        $site->jury->score('gala', 'e-1', '42', Site::grid(8));
        self::assertSame([1, false], $this->standing($site, 'e-1'));

        $site->registry->forget('gala', '42');
        self::assertSame([[], ['jo', 'kim', 'lou']], [$site->show()->scores['e-1'] ?? [], $site->show()->judges['42']]);
    }

    public function testADivisionTakenOutLosesItsJudges(): void
    {
        $site = $this->site();
        $site->jury->seat('gala', 'solo', 'jo', true);
        $site->registry->configure(Site::contest(divisions: [new Division('42', 'Group')]), Site::timetable(), true, true);

        self::assertSame(['42'], array_map(strval(...), array_keys($site->show()->judges)));
    }

    private function site(): Site
    {
        $site = new Site(Database::sqlite());
        $site->open();
        $site->enter('e-1');
        $site->enter('e-2', 'bob');

        foreach (['jo', 'kim', 'lou'] as $judge) {
            $site->jury->seat('gala', '42', $judge, true);
        }

        return $site;
    }

    /**
     * @return array{int, bool}
     */
    private function standing(Site $site, string $entry): array
    {
        foreach ($site->jury->standings($site->show())['42'] ?? [] as $standing) {
            if ($entry === $standing->proposal) {
                return [$standing->reviews, $standing->enoughReviews];
            }
        }

        self::fail('The entry has no standing.');
    }

    /**
     * @param Closure(): mixed $change
     */
    private function assertUnknown(Closure $change): void
    {
        try {
            $change();
        } catch (Throwable $throwable) {
            self::assertInstanceOf(UnknownEntry::class, $throwable);

            return;
        }

        self::fail('The change is refused.');
    }

    /**
     * @param Closure(): mixed $change
     */
    private function assertReason(string $reason, Closure $change): void
    {
        try {
            $change();
        } catch (ContestRefused $contestRefused) {
            self::assertSame($reason, $contestRefused->reason);

            return;
        }

        self::fail('The change is refused.');
    }

    /**
     * Named twice, a judge keeps the scores they gave.
     */
    public function testAJudgeNamedAgainKeepsTheirScores(): void
    {
        $site = $this->site();
        $site->judging();
        $site->jury->score('gala', 'e-1', 'jo', Site::grid(8));
        $site->jury->recuse('gala', 'e-2', 'jo');
        $site->jury->seat('gala', '42', 'jo', true);

        $show = $site->show();
        self::assertSame([['jo'], ['jo']], [array_keys($show->scores['e-1']), $show->recusals['e-2']]);
        self::assertTrue(JuryRoom::mayScore($show, $show->registrations->entry('e-1'), 'jo'));
        self::assertFalse(JuryRoom::mayScore($show, $show->registrations->entry('e-2'), 'jo'));
        self::assertCount(2, $site->jury->standings($show));
    }
}
