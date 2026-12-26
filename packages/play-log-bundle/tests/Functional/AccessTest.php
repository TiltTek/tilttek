<?php

declare(strict_types=1);

namespace Tilttek\PlayLogBundle\Tests\Functional;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\DomCrawler\Crawler;
use Tilttek\GameCatalog\Details;
use Tilttek\PlayLog\PlayQuery;
use Tilttek\PlayLogBundle\Infrastructure\Http\PlaysController;
use Tilttek\PlayLogBundle\Infrastructure\Http\Screens;
use Tilttek\PlayLogBundle\Infrastructure\Http\SeatsController;
use Tilttek\PlayLogBundle\Infrastructure\Http\StatisticsController;
use Tilttek\PlayLogBundle\Infrastructure\Http\WritingController;
use Tilttek\PlayLogBundle\Tests\Unit\Fixture\Access;

#[CoversClass(PlaysController::class)]
#[CoversClass(Screens::class)]
#[CoversClass(SeatsController::class)]
#[CoversClass(StatisticsController::class)]
#[CoversClass(WritingController::class)]
final class AccessTest extends ScreensTestCase
{
    /**
     * Who gets what from each route: `ada` logged a play of the club, `bob` confirmed his seat, `cleo` has not answered,
     * `dan` declined, `eve` plays in the club, `zed` is a stranger.
     *
     * @return iterable<string, array{string, string, array<string, int>}>
     */
    public static function routes(): iterable
    {
        $everybody = ['' => 403, 'zed' => 200, 'ada' => 200];
        $club = ['' => 403, 'zed' => 404, 'cleo' => 404, 'dan' => 404, 'eve' => 200, 'bob' => 200, 'ada' => 200];
        $owner = ['' => 403, 'zed' => 404, 'cleo' => 404, 'dan' => 404, 'eve' => 404, 'bob' => 404, 'ada' => 200];

        foreach (['/mine', '/logged', '/to-confirm', '/declined', '/statistics', '/add', '/add/azul', '/export.csv', '/export.json'] as $path) {
            yield $path => ['GET', $path, $everybody];
        }

        yield 'the plays of a group' => ['GET', '/groups/club', $club];
        yield 'the statistics of a group' => ['GET', '/groups/club/statistics', $club];
        yield 'a play' => ['GET', '/play/one', ['' => 403, 'zed' => 404, 'cleo' => 200, 'dan' => 200, 'eve' => 200, 'bob' => 200, 'ada' => 200]];
        yield 'its correction' => ['GET', '/play/one/edit', $owner];
        yield 'its correction sent' => ['POST', '/play/one/edit', $owner];
        yield 'its game' => ['GET', '/play/one/game', $owner];
        yield 'its removal' => ['POST', '/play/one/delete', ['ada' => 303] + $owner];
        yield 'a confirmation' => ['POST', '/play/one/confirm', ['' => 403, 'zed' => 404, 'eve' => 303, 'dan' => 303, 'bob' => 303, 'cleo' => 303]];
        yield 'a refusal' => ['POST', '/play/one/decline', ['' => 403, 'zed' => 404, 'eve' => 303, 'bob' => 303]];
        yield 'a refusal lifted' => ['POST', '/play/one/lift', ['' => 403, 'zed' => 404, 'eve' => 303, 'dan' => 303]];
    }

    /**
     * @param array<string, int> $answers
     */
    #[DataProvider('routes')]
    public function testARouteAnswersThoseItIsFor(string $method, string $path, array $answers): void
    {
        $this->club();

        foreach ($answers as $viewer => $status) {
            $token = 'POST' === $method ? $this->token() : '';
            $this->as('' === $viewer ? null : $viewer);
            $this->client->request($method, '/plays'.$path, 'POST' === $method ? ['_token' => $token, 'confirm' => '1'] : []);

            self::assertSame($status, $this->client->getResponse()->getStatusCode(), $viewer);
            self::assertStringContainsString('no-store', 400 > $status ? (string) $this->client->getResponse()->headers->get('Cache-Control') : 'no-store', $viewer);
        }
    }

    public function testAnUnknownPlayAndAForbiddenOneAreTheSame(): void
    {
        $this->club();
        $this->as('zed');

        foreach (['', '/edit', '/game'] as $page) {
            $answers = array_map(function (string $path): array {
                $this->client->request('GET', '/plays'.$path);

                return [$this->client->getResponse()->getStatusCode(), $this->client->getCrawler()->filter('h1')->text('')];
            }, ['/play/gone'.$page, '/play/one'.$page]);

            self::assertSame($answers[0], $answers[1]);
        }

        self::assertSame([404, 404], [$this->answer('/groups/none'), $this->answer('/groups/club')]);
    }

    public function testNothingIsDoneWithoutItsToken(): void
    {
        $this->club();

        foreach (['confirm' => 'cleo', 'decline' => 'cleo', 'lift' => 'dan', 'delete' => 'ada'] as $act => $member) {
            foreach ([[], ['_token' => 'false']] as $token) {
                $this->as($member);
                $this->client->request('POST', '/plays/play/one/'.$act, $token + ['confirm' => '1']);
                self::assertSame(403, $this->client->getResponse()->getStatusCode(), $act);
            }
        }

        foreach (['/add/azul', '/play/one/edit'] as $path) {
            $this->as('ada');
            $this->client->request('POST', '/plays'.$path, ['play' => ['result' => 'unfinished', 'seats' => [['who' => 'ada']], 'version' => '3', '_token' => 'false']]);
            self::assertSame(422, $this->client->getResponse()->getStatusCode(), $path);
        }

        self::assertSame([3, 1], [$this->log->play('one')->version, \count([...$this->log->plays(PlayQuery::recordedBy('ada'), 5)])]);
    }

    public function testNobodyReadsTheNameOfAMemberWhoHasNotAnswered(): void
    {
        $this->club();

        foreach (['bob', 'dan', 'eve'] as $viewer) {
            $this->as($viewer);

            foreach (['/play/one', '/mine', '/logged', '/declined', '/statistics', '/export.csv', '/export.json', ...('dan' === $viewer ? [] : ['/groups/club', '/groups/club/statistics'])] as $path) {
                self::assertSame(200, $this->answer($path));
                self::assertDoesNotMatchRegularExpression('/cl(?:é|e|\\\\u00e9|&eacute;)o/iu', (string) $this->client->getResponse()->getContent(), $viewer.$path);
            }
        }

        $this->as('ada');
        self::assertStringContainsString('Cléo Not confirmed yet', $this->open('/play/one'));
    }

    public function testABlockedMemberAndAClosedAccountAreNamedNowhere(): void
    {
        $this->club();
        // Bob logged a play with ada, who confirmed.
        $this->play('two', ['ada', 'eve'], 'club', by: 'bob');
        $this->log->confirm('two', 'ada');
        $this->play('three', ['ada'], by: 'bob');
        $pages = ['/play/one', '/play/two', '/play/three', '/mine', '/logged', '/to-confirm', '/groups/club', '/statistics', '/groups/club/statistics', '/add/azul', '/play/one/edit', '/export.csv', '/export.json'];
        $this->as('ada');
        self::assertStringContainsString('Bob', $this->open('/statistics'));

        $close = function (): void {
            unset($this->players()->names['bob']);
        };
        $block = function (): void {
            $this->players()->blocked = [['ada', 'bob']];
        };

        foreach ([$block, $close] as $hide) {
            [$names, $blocked] = [$this->players()->names, $this->players()->blocked];
            $hide();

            foreach ($pages as $path) {
                self::assertSame(200, $this->answer($path));
                self::assertStringNotContainsString('Bob', (string) $this->client->getResponse()->getContent(), $path);
            }

            // Not a line without a name either, which would still count what they played together.
            self::assertStringNotContainsString('Members you play with most', $this->open('/statistics'));
            self::assertStringNotContainsString('A member', $this->open('/groups/club/statistics'));
            [$this->players()->names, $this->players()->blocked] = [$names, $blocked];
        }
    }

    public function testARequestMadeByHandNamesNobodyMore(): void
    {
        $this->club();
        $this->players()->blocked = [['ada', 'eve']];
        $this->as('ada');
        $this->open('/play/one/edit');
        $token = $this->client->getCrawler()->filter('input[name="play[_token]"]')->attr('value');
        $sent = ['result' => 'competitive', 'version' => '3', '_token' => $token, 'seats' => [['who' => 'ada']]];

        foreach ([
            'somebody who declined' => ['seats' => [['who' => 'dan']]],
            'somebody blocked' => ['seats' => [['who' => 'eve']]],
            'a stranger' => ['seats' => [['who' => 'zed']]],
            'a group of others' => ['group' => 'others'],
            'a version to come' => ['version' => '4'],
            'no version' => ['version' => 'x'],
            'a longer version' => ['version' => '3000000000'],
        ] as $what => $change) {
            $this->client->request('POST', '/plays/play/one/edit', ['play' => $change + $sent]);
            self::assertSame(422, $this->client->getResponse()->getStatusCode(), $what);
            self::assertSame(3, $this->log->play('one')->version, $what);
        }

        $this->client->request('POST', '/plays/play/one/edit', ['play' => $sent]);
        self::assertResponseStatusCodeSame(303);
    }

    public function testValuesOfAnotherShapeAreRefusedOrLeft(): void
    {
        $this->as('ada');

        foreach (['/mine?page[]=1', '/mine?from[]=2027-01-01', '/add?q[]=a', '/mine?refused[]=stale'] as $path) {
            self::assertSame(400, $this->answer($path), $path);
        }

        self::assertStringContainsString('No game matches.', $this->open('/add?q=%FF%FE'));
        self::assertStringContainsString('My plays', $this->open('/mine?refused=nothing-known'));

        $this->open('/add/azul');
        $token = $this->client->getCrawler()->filter('input[name="play[_token]"]')->attr('value');
        $this->client->request('POST', '/plays/add/azul', ['play' => ['result' => 'competitive', '_token' => $token, 'seats' => array_fill(0, 10_000, ['who' => '-'])]]);
        self::assertResponseStatusCodeSame(422);
        self::assertStringContainsString('A play has 1 to 100 players.', $this->main());
    }

    public function testTheNamesOfTheApplicationAreText(): void
    {
        $script = '<script>alert(1)</script>';
        $this->players()->names = ['ada' => $script, 'bob' => $script];
        $this->service(Access::class)->groups['ada'] = ['club' => $script];
        $this->catalog->add('script', new Details($script));
        $this->play(group: 'club', game: 'script');
        $this->log->confirm('one', 'bob');
        $this->as('ada');

        foreach (['/play/one', '/play/one/edit', '/mine', '/groups/club', '/statistics', '/groups/club/statistics', '/add', '/add?q=%3Cscript%3E', '/add/script'] as $path) {
            self::assertSame(200, $this->answer($path));
            self::assertStringNotContainsString('<script', (string) $this->client->getResponse()->getContent(), $path);
        }
    }

    public function testNoPageNeedsAnInlineStyleOrScriptAndEachFieldHasItsLabel(): void
    {
        $this->club();
        $this->play('two', at: '2027-03-11');

        foreach (['ada' => ['/mine', '/logged', '/groups/club', '/statistics?from=2027-01-01', '/groups/club/statistics', '/add', '/add/azul', '/play/one', '/play/one/edit?saved=1', '/play/one/game'], 'bob' => ['/to-confirm', '/play/one'], 'dan' => ['/declined?refused=stale', '/play/one']] as $viewer => $paths) {
            $this->as($viewer);

            foreach ($paths as $path) {
                $crawler = $this->client->request('GET', '/plays'.$path);
                self::assertResponseIsSuccessful($path);
                self::assertCount(0, $crawler->filterXPath('//*[self::script or self::style or @style or @*[starts-with(name(), "on")]]'), $path);
                self::assertCount(1, $crawler->filter('h1'), $path);
                $ids = $this->values($crawler, '[id]', 'id');
                self::assertSame($ids, array_unique($ids), $path);

                foreach (['aria-describedby', 'aria-labelledby'] as $attribute) {
                    foreach ($this->values($crawler, '['.$attribute.']', $attribute) as $names) {
                        self::assertSame([], array_diff(explode(' ', $names), $ids), $path);
                    }
                }

                self::assertSame([], array_diff($this->values($crawler, 'main input:not([type="hidden"]), main select', 'id'), $this->values($crawler, 'main label', 'for')), $path);
            }
        }
    }

    public function testAnErrorIsTiedToItsField(): void
    {
        $this->as('ada');
        $this->open('/add/azul');
        $crawler = $this->client->submitForm('Log the play', ['play[minutes]' => '0', 'play[seats][1][score]' => '5']);

        foreach (['play[minutes]' => 'between 1 and', 'play[seats][1][who]' => 'Say who has this score'] as $name => $message) {
            $field = $crawler->filter('[name="'.$name.'"]');
            self::assertSame('true', $field->attr('aria-invalid'), $name);
            self::assertStringContainsString($message, implode(' ', array_map(static fn (string $id): string => $crawler->filter('#'.$id)->text(), explode(' ', (string) $field->attr('aria-describedby')))));
        }

        self::assertSame(['Player 1', 'Player 2', 'Player 3', 'Player 4'], $this->values($crawler, '[role="group"]', 'aria-label'));
    }

    public function testTheStyleSheetIsForEverybody(): void
    {
        $this->client->request('GET', '/plays/_assets/play-log.css');

        self::assertResponseIsSuccessful();
        self::assertResponseHeaderSame('Content-Type', 'text/css; charset=UTF-8');
        self::assertResponseHeaderSame('X-Content-Type-Options', 'nosniff');
        self::assertResponseHeaderSame('Cache-Control', 'max-age=86400, public');
        self::assertStringContainsString('min-block-size: 24px', (string) $this->client->getResponse()->getContent());
    }

    private function club(): void
    {
        $this->play(with: ['bob', 'cleo', 'dan'], group: 'club');
        $this->log->confirm('one', 'bob');
        $this->log->decline('one', 'dan');
    }

    /**
     * A valid token of the forms of one button, for the session of the client.
     */
    private function token(): string
    {
        $this->play('for-the-token', ['tess'], by: 'tom');
        $this->as('tess');
        $this->client->request('GET', '/plays/to-confirm');
        $token = (string) $this->client->getCrawler()->filter('input[name="_token"]')->first()->attr('value');
        $this->log->delete('for-the-token', 'tom');

        return $token;
    }

    /**
     * @return list<string>
     */
    private function values(Crawler $crawler, string $selector, string $attribute): array
    {
        return $crawler->filter($selector)->each(static fn (Crawler $node): string => (string) $node->attr($attribute));
    }
}
