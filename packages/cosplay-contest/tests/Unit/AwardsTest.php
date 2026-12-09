<?php

declare(strict_types=1);

namespace Tilttek\CosplayContest\Tests\Unit;

use Phil\ProposalReview\Standing;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Tilttek\CosplayContest\Award;
use Tilttek\CosplayContest\Awards;
use Tilttek\CosplayContest\Contest;
use Tilttek\CosplayContest\Division;
use Tilttek\CosplayContest\Exception\UnknownEntry;
use Tilttek\CosplayContest\PublicVote;
use Tilttek\CosplayContest\Registrations;
use Tilttek\CosplayContest\Tests\Unit\Fixture\Masquerade;
use Tilttek\CosplayContest\Vote;

#[CoversClass(Awards::class)]
#[CoversClass(Award::class)]
final class AwardsTest extends TestCase
{
    public function testTheBestInShowLeavesItsDivisionToTheOthers(): void
    {
        $awards = Awards::decide($this->registrations(), [
            'beginner' => [$this->standing('b1', 0.6), $this->standing('b2', 0.5), $this->standing('b3', 0.4)],
            'master' => [$this->standing('m1', 0.9), $this->standing('m2', 0.8), $this->standing('m3', 0.7)],
            'group' => [$this->standing('g1', 0.75)],
        ]);

        self::assertSame([
            ['best-in-show', null, ['m1'], 0.9],
            ['division-winner', 'beginner', ['b1'], 0.6],
            ['division-runner-up', 'beginner', ['b2'], 0.5],
            ['division-winner', 'master', ['m2'], 0.8],
            ['division-runner-up', 'master', ['m3'], 0.7],
            ['division-winner', 'group', ['g1'], 0.75],
        ], $this->table($awards));
    }

    public function testWithoutBestInShowEachDivisionKeepsItsBest(): void
    {
        $awards = Awards::decide($this->registrations(), [
            'master' => [$this->standing('m1', 0.9), $this->standing('m2', 0.8)],
        ], bestInShow: false);

        self::assertSame([
            ['division-winner', 'master', ['m1'], 0.9],
            ['division-runner-up', 'master', ['m2'], 0.8],
        ], $this->table($awards));
    }

    public function testTiedEntriesShareTheirAward(): void
    {
        $awards = Awards::decide($this->registrations(), [
            'master' => [$this->standing('m3', 0.7), $this->standing('m1', 0.8), $this->standing('m2', 0.8)],
            'beginner' => [$this->standing('b1', 0.8), $this->standing('b2', 0.3)],
        ]);

        self::assertSame([
            ['best-in-show', null, ['m1', 'm2', 'b1'], 0.8],
            ['division-winner', 'beginner', ['b2'], 0.3],
            ['division-winner', 'master', ['m3'], 0.7],
        ], $this->table($awards));

        $awards = Awards::decide($this->registrations(), [
            'master' => [$this->standing('m1', 0.5), $this->standing('m2', 0.7), $this->standing('m3', 0.7)],
        ], bestInShow: false);

        self::assertSame([
            ['division-winner', 'master', ['m2', 'm3'], 0.7],
            ['division-runner-up', 'master', ['m1'], 0.5],
        ], $this->table($awards));
    }

    public function testOnlyRegisteredEntriesOfTheDivisionWithEnoughScoresAreRanked(): void
    {
        $registrations = $this->registrations();
        $awards = Awards::decide($registrations, [
            'beginner' => [
                $this->standing('b3', 1.0),
                $this->standing('m1', 1.0),
                $this->standing('gone', 1.0),
                $this->standing('b1', 0.99, enough: false),
                $this->standing('b2', 0.2),
            ],
        ]);

        self::assertSame([['best-in-show', null, ['b2'], 0.2]], $this->table($awards));
        self::assertSame([['best-in-show', null, ['b2'], 0.1]], $this->table(Awards::decide($registrations, ['beginner' => [$this->standing('b1', null), $this->standing('b2', 0.1)]])));
    }

    public function testThePeoplesChoiceComesLast(): void
    {
        $registrations = $this->registrations();
        $vote = PublicVote::of($registrations);
        $result = $vote->count([new Vote('a', 'g1'), new Vote('b', 'g1'), new Vote('c', 'b1'), new Vote('d', 'b1'), new Vote('e', 'm1')]);
        $awards = Awards::decide($registrations, ['group' => [$this->standing('g1', 0.5)]], $result);

        self::assertSame([
            ['best-in-show', null, ['g1'], 0.5],
            ['peoples-choice', null, ['b1', 'g1'], 2],
        ], $this->table($awards));
        self::assertSame([['peoples-choice', null, ['m1'], 3]], self::table(Awards::decide($registrations, [], $vote->count([new Vote('a', 'm1'), new Vote('b', 'm1'), new Vote('c', 'g1'), new Vote('d', 'm1')]))));
        self::assertSame([], Awards::decide($registrations, [], $vote->count([])));
        self::assertSame([], Awards::decide($registrations, []));
    }

    public function testStandingsOfAnUnknownDivisionAreRefused(): void
    {
        $this->expectException(UnknownEntry::class);
        $this->expectExceptionMessageIsOrContains('Contest "spring" holds no division "elders".');

        Awards::decide($this->registrations(), ['elders' => []]);
    }

    public function testANumericDivisionIsNamedAsText(): void
    {
        $contest = new Contest('c', 'C', [new Division('2027', 'Class of 2027')], Masquerade::open(), Masquerade::open()->modify('+1 day'));
        $registrations = Registrations::of($contest)->register(Masquerade::entry('e', '2027', 'u'), Masquerade::open());

        self::assertSame([['division-winner', '2027', ['e'], 0.5]], $this->table(Awards::decide($registrations, ['2027' => [$this->standing('e', 0.5)]], bestInShow: false)));
    }

    /**
     * Two beginners and a third waitlisted, three masters, one group.
     */
    private function registrations(): Registrations
    {
        return Registrations::of(Masquerade::contest(entriesPerPerson: 1))
            ->register(Masquerade::entry('b1', 'beginner', 'u1'), Masquerade::open())
            ->register(Masquerade::entry('b2', 'beginner', 'u2'), Masquerade::open())
            ->register(Masquerade::entry('b3', 'beginner', 'u3'), Masquerade::open())
            ->register(Masquerade::entry('m1', 'master', 'u4'), Masquerade::open())
            ->register(Masquerade::entry('m2', 'master', 'u5'), Masquerade::open())
            ->register(Masquerade::entry('m3', 'master', 'u6'), Masquerade::open())
            ->register(Masquerade::entry('g1', 'group', 'u7'), Masquerade::open());
    }

    private function standing(string $entry, ?float $score, bool $enough = true): Standing
    {
        return new Standing($entry, 3, $score, $enough, null);
    }

    /**
     * @param list<Award> $awards
     *
     * @return list<array{string, ?string, list<string>, float|int}>
     */
    private function table(array $awards): array
    {
        return array_map(static fn (Award $award): array => [$award->kind->value, $award->division, $award->entries, $award->score], $awards);
    }
}
