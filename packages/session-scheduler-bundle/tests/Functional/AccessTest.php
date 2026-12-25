<?php

declare(strict_types=1);

namespace Tilttek\SessionSchedulerBundle\Tests\Functional;

use DateTimeImmutable;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\DomCrawler\Crawler;
use Tilttek\SessionSchedulerBundle\Infrastructure\Http\CalendarController;
use Tilttek\SessionSchedulerBundle\Infrastructure\Http\Screens;
use Tilttek\SessionSchedulerBundle\Infrastructure\Http\SeriesController;
use Tilttek\SessionSchedulerBundle\Infrastructure\Http\SeriesPlanController;
use Tilttek\SessionSchedulerBundle\Infrastructure\Http\SessionChangeController;
use Tilttek\SessionSchedulerBundle\Infrastructure\Http\SessionsController;
use Tilttek\SessionSchedulerBundle\Tests\Unit\Fixture\Campaigns;
use Tilttek\SessionSchedulerBundle\Tests\Unit\Fixture\Members;

#[CoversClass(SessionsController::class)]
#[CoversClass(SeriesController::class)]
#[CoversClass(SeriesPlanController::class)]
#[CoversClass(SessionChangeController::class)]
#[CoversClass(CalendarController::class)]
#[CoversClass(Screens::class)]
final class AccessTest extends ScreensTestCase
{
    /**
     * Who gets what from each route; `S` is a session given to `sub`, `C` a campaign of `gm`.
     *
     * @return iterable<string, array{string, string, array<string, int>}>
     */
    public static function routes(): iterable
    {
        $everybody = ['' => 403, 'stranger' => 200, 'ada' => 200, 'sub' => 200, 'gm' => 200, 'other' => 200];
        $table = ['' => 403, 'stranger' => 404, 'ada' => 200, 'sub' => 404, 'gm' => 200, 'other' => 404];
        $master = ['' => 403, 'stranger' => 404, 'ada' => 404, 'sub' => 404, 'gm' => 200, 'other' => 404];

        yield 'the coming sessions' => ['GET', '/coming', $everybody];
        yield 'the series' => ['GET', '/series', $everybody];
        yield 'the calendar' => ['GET', '/calendar', $everybody];
        yield 'the choice of a campaign' => ['GET', '/new', ['' => 403, 'stranger' => 200, 'ada' => 200, 'gm' => 303, 'other' => 303]];
        yield 'a new series' => ['GET', '/new/crypt', ['' => 403, 'stranger' => 403, 'ada' => 403, 'sub' => 403, 'gm' => 200, 'other' => 403]];
        yield 'a campaign that is none' => ['GET', '/new/none', ['' => 403, 'gm' => 403]];
        yield 'a session' => ['GET', '/session/S', ['sub' => 200] + $table];
        yield 'another session' => ['GET', '/session/T', $table];
        yield 'a series' => ['GET', '/series/friday', $table];

        foreach (['/session/S/move', '/session/S/postpone', '/session/S/substitute', '/session/S/propose', '/series/friday/edit', '/series/friday/plan', '/series/friday/add', '/series/friday/dates'] as $path) {
            yield $path => ['GET', $path, $master];
            yield 'POST '.$path => ['POST', $path, $master];
        }

        foreach (['confirm', 'absent', 'cancel', 'held'] as $act) {
            yield $act => ['POST', '/session/S/'.$act, ['' => 403, 'stranger' => 404, 'ada' => 303, 'sub' => 303, 'gm' => 303, 'other' => 404]];
        }

        yield 'a new address' => ['POST', '/calendar/new-address', $everybody];
        yield 'an address removed' => ['POST', '/calendar/revoke', ['' => 403, 'stranger' => 303, 'ada' => 303]];
    }

    /**
     * @param array<string, int> $answers
     */
    #[DataProvider('routes')]
    public function testARouteAnswersThoseItIsFor(string $method, string $path, array $answers): void
    {
        [$given, $other] = $this->planned;
        $this->scheduler->substitute($given->id, 'sub', 'gm');
        $address = '/sessions'.strtr($path, ['/S' => '/'.$given->id, '/T' => '/'.$other->id]);

        foreach ($answers as $viewer => $status) {
            $this->as('ada');
            $token = 'POST' === $method ? $this->token() : '';
            $this->as('' === $viewer ? null : $viewer);
            $this->client->request($method, $address, 'POST' === $method ? ['_token' => $token, 'confirm' => '1'] : []);

            self::assertSame($status, $this->client->getResponse()->getStatusCode(), $viewer);
            self::assertStringContainsString('no-store', 400 > $status ? (string) $this->client->getResponse()->headers->get('Cache-Control') : 'no-store', $viewer);
        }

        self::assertSame($given->startsAt->getTimestamp(), $this->session($given->id)->startsAt->getTimestamp());
    }

    public function testAnUnknownPageAndAForbiddenOneAreTheSame(): void
    {
        $this->as('stranger');

        foreach ([['/session/none', '/session/'.$this->planned[0]->id], ['/series/none', '/series/friday'], ['/series/none/edit', '/series/friday/edit']] as $pair) {
            $answers = array_map(function (string $path): array {
                $this->client->request('GET', '/sessions'.$path);

                return [$this->client->getResponse()->getStatusCode(), $this->client->getCrawler()->filter('h1')->text('')];
            }, $pair);

            self::assertSame($answers[0], $answers[1]);
        }
    }

    public function testNothingIsDoneWithoutItsToken(): void
    {
        $id = $this->planned[0]->id;
        $this->as('gm');

        foreach ([[], ['_token' => 'forged'], ['_token' => '']] as $values) {
            foreach (['/session/'.$id.'/confirm', '/session/'.$id.'/absent', '/session/'.$id.'/cancel', '/session/'.$id.'/held', '/calendar/new-address', '/calendar/revoke'] as $path) {
                $this->client->request('POST', '/sessions'.$path, ['confirm' => '1'] + $values);
                self::assertResponseStatusCodeSame(403, $path);
            }
        }

        foreach (['/session/'.$id.'/move' => ['start', ['startsAt' => '2027-04-01T10:00']], '/session/'.$id.'/postpone' => ['postpone', ['days' => '7']], '/session/'.$id.'/substitute' => ['substitute', ['gameMaster' => 'sub']], '/session/'.$id.'/propose' => ['through', ['through' => '2027-04-01', 'count' => '3']], '/series/friday/plan' => ['through', ['through' => '2027-06-01']], '/series/friday/add' => ['start', ['startsAt' => '2027-04-01T10:00']], '/series/friday/dates' => ['dates', ['date1' => '2027-04-01T10:00']]] as $path => [$name, $values]) {
            foreach (['', 'forged'] as $token) {
                $this->client->request('POST', '/sessions'.$path, [$name => $values + ['_token' => $token]]);
                self::assertResponseStatusCodeSame(422, $path);
                self::assertStringContainsString('The CSRF token is invalid', $this->main(), $path);
            }
        }

        $this->client->request('GET', '/sessions/series/friday/edit');
        $this->client->submitForm('Save', ['series[_token]' => 'forged', 'series[minutes]' => '60']);
        self::assertResponseStatusCodeSame(422);
        self::assertSame([1, 180], [$this->session($id)->version, $this->scheduler->series('friday')->minutes]);
    }

    public function testARequestMadeByHandGivesNoMoreThanTheForm(): void
    {
        $this->as('gm');
        $id = $this->planned[0]->id;

        // Neither a stranger nor a player runs a session, and a stranger does not play.
        foreach (['eve', 'ada', 'gm'] as $member) {
            $this->client->request('GET', '/sessions/session/'.$id.'/substitute');
            $values = $this->client->getCrawler()->selectButton('Save')->form()->getPhpValues();
            self::assertIsArray($values['substitute']);
            $this->client->request('POST', '/sessions/session/'.$id.'/substitute', ['substitute' => ['gameMaster' => $member] + $values['substitute']]);
            self::assertResponseStatusCodeSame(422, $member);
        }

        foreach ([['players' => ['ada', 'eve']], ['gameMaster' => 'eve'], ['players' => 'ada'], ['quorum' => '3'], ['version' => '0'], ['players' => ['ada', 'forgotten-game-master']]] as $change) {
            $this->client->request('GET', '/sessions/series/friday/edit');
            $values = $this->client->getCrawler()->selectButton('Save')->form()->getPhpValues();
            self::assertIsArray($values['series']);
            $this->client->request('POST', '/sessions/series/friday/edit', ['series' => $change + $values['series']]);
            self::assertResponseStatusCodeSame(422, json_encode($change, \JSON_THROW_ON_ERROR));
        }

        self::assertSame([1, null], [$this->scheduler->series('friday')->version, $this->session($id)->gameMaster]);

        // A key of a form that is not one does not name the series.
        $this->client->request('GET', '/sessions/new/crypt');
        $values = $this->client->getCrawler()->selectButton('Create the series')->form()->getPhpValues();
        self::assertIsArray($values['series']);
        $this->client->request('POST', '/sessions/new/crypt', ['series' => ['key' => 'friday', 'startsAt' => '2027-04-01T10:00', 'timeZone' => 'America/Toronto'] + $values['series']]);
        self::assertResponseStatusCodeSame(303);
        self::assertMatchesRegularExpression('#/series-[0-9a-f]{32}/plan#', (string) $this->client->getResponse()->headers->get('Location'));
    }

    public function testValuesOfAnotherShapeAreRefusedOrLeft(): void
    {
        $this->as('gm');
        $id = $this->planned[0]->id;
        $token = $this->token();

        foreach (['/coming?page[]=2', '/series?page[]=2', '/session/'.$id.'?refused[]=over'] as $path) {
            $this->client->request('GET', '/sessions'.$path);
            self::assertResponseStatusCodeSame(400, $path);
        }

        foreach ([['_token' => [$token]], ['_token' => $token, 'confirm' => ['1']]] as $values) {
            $this->client->request('POST', '/sessions/session/'.$id.'/cancel', $values + ['confirm' => '1']);
            self::assertResponseStatusCodeSame(400);
        }

        $this->client->request('GET', '/sessions/session/'.$id.'?refused='.rawurlencode('<b>no</b>'));
        self::assertResponseIsSuccessful();
        self::assertSelectorNotExists('[data-slot="alert"]');
        self::assertSame('planned', $this->session($id)->status->value);
    }

    public function testTheNamesOfTheApplicationAreText(): void
    {
        $this->service(Campaigns::class)->names['crypt'] = '<script>alert(1)</script>';
        $this->service(Members::class)->names['ada'] = '<img src=x onerror=alert(2)>';
        $this->as('gm');

        foreach (['/coming', '/session/'.$this->planned[0]->id, '/session/'.$this->planned[0]->id.'/move', '/series', '/series/friday', '/series/friday/edit', '/new/crypt', '/series/friday/plan'] as $path) {
            $crawler = $this->client->request('GET', '/sessions'.$path);
            self::assertResponseIsSuccessful($path);
            self::assertCount(0, $crawler->filter('script, img'), $path);
            self::assertStringContainsString('&lt;script&gt;', (string) $this->client->getResponse()->getContent(), $path);
        }
    }

    public function testNoPageNeedsAnInlineStyleOrScript(): void
    {
        $this->as('gm');
        $this->scheduler->absent($this->planned[1]->id, 'ada');

        foreach ($this->pages() as $path) {
            foreach (['en', 'fr'] as $language) {
                $crawler = $this->client->request('GET', '/sessions'.$path, server: ['HTTP_ACCEPT_LANGUAGE' => $language]);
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

                // Every field has its label.
                self::assertSame([], array_diff($this->values($crawler, 'main input:not([type="hidden"]), main select', 'id'), $this->values($crawler, 'main label', 'for')), $path);
                // A key of the catalogue that has no text is shown as it is.
                self::assertDoesNotMatchRegularExpression('/\b[a-z_]+\.[a-z_]+\b/', $crawler->filter('main')->text(), $path);
            }
        }
    }

    public function testTheBoxesOfThePlayersAreAGroupWithItsName(): void
    {
        $this->as('gm');
        $crawler = $this->client->request('GET', '/sessions/series/friday/edit');
        $group = $crawler->filter('[role="group"]');

        self::assertSame('Players', $crawler->filter('#'.$group->attr('aria-labelledby'))->text());
        self::assertCount(4, $group->filter('input[type="checkbox"]'));
        self::assertStringContainsString('The game master is not one of them.', $crawler->filter('#'.explode(' ', (string) $group->attr('aria-describedby'))[0])->text());
    }

    public function testTheStyleSheetIsForEverybody(): void
    {
        $this->client->request('GET', '/sessions/_assets/session-scheduler.css');

        self::assertResponseIsSuccessful();
        self::assertResponseHeaderSame('Content-Type', 'text/css; charset=UTF-8');
        self::assertResponseHeaderSame('X-Content-Type-Options', 'nosniff');
        self::assertResponseHeaderSame('Cache-Control', 'max-age=86400, public');
        self::assertStringContainsString('min-block-size: 24px', (string) $this->client->getResponse()->getContent());
        self::assertStringNotContainsString('</', (string) $this->client->getResponse()->getContent());
    }

    /**
     * @return list<string>
     */
    private function values(Crawler $crawler, string $selector, string $attribute): array
    {
        return $crawler->filter($selector)->each(static fn (Crawler $node): string => (string) $node->attr($attribute));
    }

    /**
     * @return list<string>
     */
    private function pages(): array
    {
        $id = $this->planned[0]->id;
        $this->scheduler->add('friday', new DateTimeImmutable('2027-04-01 10:00 America/Toronto'), 'gm');

        return ['/coming', '/session/'.$id, '/session/'.$this->planned[1]->id, '/session/'.$id.'/move', '/session/'.$id.'/postpone', '/session/'.$id.'/substitute', '/session/'.$id.'/propose', '/series', '/series/friday', '/series/friday/edit', '/series/friday/plan', '/series/friday/add', '/series/friday/dates', '/new/crypt', '/calendar'];
    }
}
