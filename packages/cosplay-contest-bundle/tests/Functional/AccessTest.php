<?php

declare(strict_types=1);

namespace Tilttek\CosplayContestBundle\Tests\Functional;

use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\DomCrawler\Crawler;
use Tilttek\CosplayContest\Entry;
use Tilttek\CosplayContest\PhotoConsent;
use Tilttek\CosplayContestBundle\Application\JuryRoom;
use Tilttek\CosplayContestBundle\Application\Registry;
use Tilttek\CosplayContestBundle\Tests\Unit\Fixture\Access;
use Tilttek\CosplayContestBundle\Tests\Unit\Fixture\Members;
use Tilttek\CosplayContestBundle\Tests\Unit\Fixture\Site;

/**
 * Every route for a visitor, a stranger, a member of an entry, a judge and an organiser; what one may not open answers as
 * what does not exist.
 */
#[CoversNothing]
final class AccessTest extends ScreensTestCase
{
    /**
     * @return iterable<string, array{string, string, array<string, int>}>
     */
    public static function pages(): iterable
    {
        $everybody = ['' => 200, 'dan' => 200, 'ada' => 200, 'bob' => 200, 'jo' => 200, 'tess' => 200];
        $members = ['' => 403] + $everybody;
        $team = ['' => 403, 'dan' => 404, 'ada' => 404, 'bob' => 404, 'jo' => 404, 'tess' => 200];
        yield 'the list' => ['/', '/', $everybody];
        yield 'the style' => ['/_assets/cosplay-contest.css', '', $everybody];
        yield 'a contest' => ['/contest/gala', '/contest/ghost', $everybody];
        yield 'the vote' => ['/contest/gala/vote', '/contest/ghost/vote', $everybody];
        yield 'a new entry' => ['/contest/gala/enter', '/contest/ghost/enter', $members];
        yield 'an entry' => ['/contest/gala/entry/e-1', '/contest/gala/entry/ghost', ['ada' => 200] + $team];
        yield 'the jury' => ['/contest/gala/jury', '/contest/ghost/jury', ['jo' => 200, 'tess' => 404] + $team];
        yield 'a grid' => ['/contest/gala/jury/e-1', '/contest/gala/jury/ghost', ['jo' => 200, 'tess' => 404] + $team];
        yield 'the desk' => ['/contest/gala/desk', '/contest/ghost/desk', $team];
        yield 'the settings' => ['/contest/gala/settings', '/contest/ghost/settings', $team];
        yield 'the file' => ['/contest/gala/entries.csv', '/contest/ghost/entries.csv', $team];
        yield 'the order' => ['/contest/gala/order', '/contest/ghost/order', $team];
        yield 'the awards' => ['/contest/gala/awards', '/contest/ghost/awards', $team];
        yield 'a new contest' => ['/new', '', ['dan' => 403, 'ada' => 403, 'bob' => 403, 'jo' => 403] + $team];
    }

    /**
     * @param array<string, int> $answers
     */
    #[DataProvider('pages')]
    public function testWhoOpensAPage(string $path, string $unknown, array $answers): void
    {
        foreach ($answers as $member => $status) {
            $this->as('' === $member ? null : $member);
            self::assertSame($status, $this->answer($path), $member);
            if (200 === $status) {
                self::assertStringContainsString(str_ends_with($path, '.css') ? 'public' : 'no-store', (string) $this->client->getResponse()->headers->get('Cache-Control'), $member);
            }

            if (404 === $status) {
                self::assertSame(404, $this->answer($unknown), $member);
            }
        }
    }

    /**
     * @return iterable<string, array{string, list<string>, array<string, string>}>
     */
    public static function changes(): iterable
    {
        yield 'withdraw' => ['/contest/gala/entry/e-1/withdraw', ['dan', 'bob', 'jo'], ['confirm' => '1']];
        yield 'leave' => ['/contest/gala/entry/e-1/leave', ['dan', 'jo', 'tess'], []];
        yield 'recuse' => ['/contest/gala/jury/e-1/recuse', ['dan', 'ada', 'tess'], []];
        yield 'delete' => ['/contest/gala/delete', ['dan', 'ada', 'jo'], ['confirm' => '1']];
        yield 'judge' => ['/contest/gala/judge', ['dan', 'ada', 'jo'], ['division' => '42', 'person' => 'jo', 'remove' => '1']];
        yield 'draw' => ['/contest/gala/order/draw', ['dan', 'ada', 'jo'], ['seed' => 'x', 'break' => '0']];
        yield 'move' => ['/contest/gala/order/move', ['dan', 'ada', 'jo'], ['entry' => 'e-1', 'position' => '1']];
        yield 'scratch' => ['/contest/gala/order/scratch', ['dan', 'ada', 'jo'], ['entry' => 'e-1']];
        yield 'publish' => ['/contest/gala/order/publish', ['dan', 'ada', 'jo'], ['published' => '1']];
        yield 'announce' => ['/contest/gala/awards/announce', ['dan', 'ada', 'jo'], []];
        yield 'retract' => ['/contest/gala/awards/retract', ['dan', 'ada', 'jo'], []];
    }

    /**
     * @param list<string>          $refused
     * @param array<string, string> $fields
     */
    #[DataProvider('changes')]
    public function testWhoSendsAForm(string $path, array $refused, array $fields): void
    {
        $before = $this->show();
        $token = $this->token();

        foreach ($refused as $member) {
            $this->as($member);
            self::assertSame(404, $this->answer($path, 'POST', $fields + ['_token' => $token]), $member);
            self::assertSame(404, $this->answer(str_replace(['gala', 'e-1'], ['ghost', 'ghost'], $path), 'POST', $fields + ['_token' => $token]), $member);
        }

        $this->as(null);
        self::assertSame(403, $this->answer($path, 'POST', $fields + ['_token' => $token]));
        $this->as(str_contains($path, 'recuse') ? 'jo' : (str_contains($path, 'leave') ? 'bob' : 'tess'));

        foreach ([[], ['_token' => ''], ['_token' => 'forged']] as $forged) {
            self::assertSame(403, $this->answer($path, 'POST', $fields + $forged));
        }

        self::assertSame(400, $this->answer($path, 'POST', $fields + ['_token' => [$token]]));
        self::assertSame(405, $this->answer($path));
        self::assertEquals($before, $this->show());
    }

    public function testAContestNotPublishedIsFoundByItsTeamOnly(): void
    {
        $this->service(JuryRoom::class)->seat('draft', '42', 'jo', true);

        foreach (['', '/vote', '/enter', '/jury', '/desk'] as $page) {
            $this->as('jo');
            self::assertSame(404, $this->answer('/contest/draft'.$page), $page);
        }

        $this->as(null);
        self::assertSame(404, $this->answer('/contest/draft'));
        self::assertSame(404, $this->answer('/contest/draft/vote/cast', 'POST', ['_token' => $this->token(), 'badge' => 'badge-7', 'entry' => 'e-1']));
        $this->open('/');
        self::assertStringNotContainsString('contest/draft', $this->html());
        $this->as('tess');
        self::assertStringContainsString('Gala', $this->open('/contest/draft'));
        $this->open('/');
        self::assertStringContainsString('contest/draft', $this->html());
    }

    /**
     * The team of another contest is a stranger here.
     */
    public function testAnOrganiserOfAnotherContestRunsNothingHere(): void
    {
        $this->service(Access::class)->contests = ['draft'];
        $this->as('tess');
        self::assertSame([404, 404, 200], [$this->answer('/contest/gala/desk'), $this->answer('/contest/gala/entry/e-1'), $this->answer('/contest/draft/desk')]);
    }

    /**
     * What the guardian and the contestants agreed to is for the team, and for who gave it in the form of the entry.
     */
    public function testTheAgreementsAreReadByTheTeamOnly(): void
    {
        $this->service(Registry::class)->correct('gala', Site::entry('e-1', people: ['ada', 'bob'], photos: PhotoConsent::Public, minor: true), true);
        $this->service(Registry::class)->correct('gala', Site::entry('e-2', people: ['cleo'], photos: PhotoConsent::Public), true);
        $this->judging();

        foreach ([null, 'dan', 'bob', 'ada', 'jo'] as $member) {
            $this->as($member);

            foreach (['/', '/contest/gala', '/contest/gala/vote'] as $page) {
                $words = $this->open($page);
                self::assertDoesNotMatchRegularExpression('/minor|guardian|photo/i', $words, $page);
            }
        }

        $this->as('tess');
        self::assertStringContainsString('No photo', $this->open('/contest/gala/desk'));
        $this->client->request('GET', '/contests/contest/gala/entries.csv');
        self::assertMatchesRegularExpression('/^"e-1".*,0,0,0,\r$/m', $this->html());
        self::assertMatchesRegularExpression('/^"e-2".*,0,1,1,\r$/m', $this->html());
    }

    public function testTheContestantsAreNamedToThoseWhoNeedThemOnly(): void
    {
        foreach ([null, 'dan'] as $member) {
            $this->as($member);
            self::assertStringNotContainsString('Ada', $this->open('/contest/gala'));
        }

        $this->as('jo');
        self::assertStringNotContainsString('Ada', $this->open('/contest/gala/jury'));
        self::assertStringContainsString('Ada <b>', $this->open('/contest/gala/jury/e-1'));
        self::assertStringNotContainsString('Ada <b>', $this->html());
        $this->as('bob');
        self::assertStringContainsString('Ada <b>, Bob', $this->open('/contest/gala'));
    }

    /**
     * A closed account has no name left, and a blocked member is offered no more; both stay in the entry they are in.
     */
    public function testAClosedAccountAndABlockedMember(): void
    {
        unset($this->service(Members::class)->names['bob']);
        $this->service(Members::class)->blocked = ['dan'];
        $this->as('ada');
        self::assertStringContainsString('Ada <b>, A member', $this->open('/contest/gala'));
        $this->open('/contest/gala/entry/e-1');
        self::assertSame(['42', 'ada', 'bob', 'cleo'], $this->sorted('input[name="entry[people][]"]'));
        $this->as('cleo');
        $this->open('/contest/gala/enter');
        self::assertSame(['42', 'ada'], $this->sorted('input[name="entry[people][]"]'));
        // As a word: the letters may come up in a token drawn at random.
        self::assertDoesNotMatchRegularExpression('/\bBob\b/', $this->html());
        $this->as('tess');

        foreach (['/contest/gala/desk', '/contest/gala/entries.csv'] as $page) {
            $this->client->request('GET', '/contests'.$page);
            self::assertDoesNotMatchRegularExpression('/\bBob\b/', $this->html());
        }

        unset($this->service(Members::class)->names['jo']);
        $this->open('/contest/gala/desk');
        self::assertNotContains('jo', $this->sorted('option'));
    }

    /**
     * A judge must not photograph an entry that refuses it, and nothing tells why: a refusal and a minor read the same.
     */
    public function testAJudgeReadsThatAnEntryRefusesPhotosAndNotWhy(): void
    {
        $entry = static fn (PhotoConsent $photos, bool $minor = false, bool $guardian = false): Entry => Site::entry('e-1', people: ['ada', 'bob'], photos: $photos, minor: $minor, guardian: $guardian);
        $read = function (Entry $entry, bool $byOrganiser = true): array {
            $this->service(Registry::class)->correct('gala', $entry, $byOrganiser);
            $this->judging();
            $this->as('jo');
            $words = [$this->open('/contest/gala/jury'), $this->open('/contest/gala/jury/e-1')];
            self::assertDoesNotMatchRegularExpression('/minor|guardian|confirm/i', implode(' ', $words));

            return $words;
        };

        $unconfirmed = $read($entry(PhotoConsent::Public, minor: true, guardian: true), false);
        self::assertSame(['e-1'], $this->show()->unconfirmed);
        $minor = $read($entry(PhotoConsent::Public, minor: true));
        $refused = $read($entry(PhotoConsent::None));
        $shown = $read($entry(PhotoConsent::Contest, minor: true, guardian: true));

        self::assertStringContainsString('No photos of this entry', $refused[1]);
        self::assertSame([$refused, $refused], [$minor, $unconfirmed]);
        self::assertStringNotContainsString('No photos', $shown[1]);
        self::assertSame(1, substr_count($refused[0], 'no photos') - substr_count($shown[0], 'no photos'));
    }

    public function testAnotherJudgeReadsNoScore(): void
    {
        $this->judging();
        $this->service(JuryRoom::class)->score('gala', 'e-1', 'jo', Site::grid(3));
        $this->as('kim');
        self::assertStringContainsString('to score', $this->open('/contest/gala/jury'));
        $this->open('/contest/gala/jury/e-1');
        self::assertSame([''], array_values(array_unique($this->sorted('input[type="number"]'))));
        $this->as('jo');
        self::assertStringContainsString('· scored', $this->open('/contest/gala/jury'));
        $this->open('/contest/gala/jury/e-1');
        self::assertSame(['3'], array_values(array_unique($this->sorted('input[type="number"]'))));
    }

    public function testAnAddressMadeByHand(): void
    {
        $this->as('tess');
        self::assertSame([404, 404, 404], [$this->answer('/contest/gala%00/desk'), $this->answer('/contest/'.str_repeat('a', 65)), $this->answer('/contest/gala/entry/e-1%00')]);
        self::assertSame([400, 400, 400], [$this->answer('/?page[]=2'), $this->answer('/contest/gala?refused[]=closed'), $this->answer('/contest/gala/vote?badge[]=1')]);
        self::assertStringNotContainsString('forged', $this->open('/contest/gala?refused=forged'));
        self::assertSelectorNotExists('[data-slot="alert"]');
        $token = $this->token();

        foreach ([['/order/draw', ['seed' => ['x']]], ['/order/move', ['entry' => ['x']]], ['/judge', ['person' => ['x']]], ['/vote/cast', ['badge' => ['x']]], ['/delete', ['confirm' => ['1']]]] as [$path, $fields]) {
            self::assertSame(400, $this->answer('/contest/gala'.$path, 'POST', $fields + ['_token' => $token]), $path);
        }
    }

    /**
     * @return list<string>
     */
    private function sorted(string $selector): array
    {
        $values = $this->client->getCrawler()->filter($selector)->each(static fn (Crawler $node): string => (string) $node->attr('value'));
        sort($values);

        return $values;
    }
}
