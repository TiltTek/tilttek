<?php

declare(strict_types=1);

namespace Tilttek\SessionSchedulerBundle\Tests\Functional;

use PHPUnit\Framework\Attributes\CoversClass;
use Tilttek\SessionSchedulerBundle\Application\SessionCalendar;
use Tilttek\SessionSchedulerBundle\Domain\Model\FeedRecord;
use Tilttek\SessionSchedulerBundle\Infrastructure\Http\CalendarController;
use Tilttek\SessionSchedulerBundle\Infrastructure\Http\Screens;
use Tilttek\SessionSchedulerBundle\Infrastructure\Http\SeriesController;
use Tilttek\SessionSchedulerBundle\Infrastructure\Http\SeriesPlanController;
use Tilttek\SessionSchedulerBundle\Infrastructure\Http\SessionChangeController;
use Tilttek\SessionSchedulerBundle\Infrastructure\Http\SessionsController;
use Tilttek\SessionSchedulerBundle\Tests\Unit\Fixture\Campaigns;

#[CoversClass(SessionsController::class)]
#[CoversClass(SeriesController::class)]
#[CoversClass(SeriesPlanController::class)]
#[CoversClass(SessionChangeController::class)]
#[CoversClass(CalendarController::class)]
#[CoversClass(Screens::class)]
#[CoversClass(SessionCalendar::class)]
final class CalendarTest extends ScreensTestCase
{
    public function testAnAddressIsShownOnceReplacedThenRemoved(): void
    {
        $this->as('ada');
        $this->client->request('GET', '/sessions/calendar');
        self::assertSelectorNotExists('form[action$="/revoke"]');
        self::assertSelectorExists('form[action$="/new-address"][data-turbo="false"]');
        $this->client->submitForm('Get an address');
        self::assertResponseIsSuccessful();
        self::assertStringContainsString('no-store', (string) $this->client->getResponse()->headers->get('Cache-Control'));
        $first = $this->client->getCrawler()->filter('code')->text();
        self::assertMatchesRegularExpression('#^http://localhost/sessions/feed/[A-Za-z0-9_-]{43}\.ics$#D', $first);
        self::assertSame([hash('sha256', substr($first, -47, 43))], $this->connection()->fetchFirstColumn('SELECT digest FROM '.FeedRecord::TABLE));

        $this->client->request('GET', '/sessions/calendar');
        self::assertSelectorNotExists('code');
        self::assertStringContainsString('You have had an address since Monday, March 1, 2027.', $this->main());

        $this->client->submitForm('Get a new address');
        $second = $this->client->getCrawler()->filter('code')->text();
        $this->client->request('GET', '/sessions/calendar');
        $form = $this->client->getCrawler()->selectButton('Remove my address')->form();

        $this->as(null);
        self::assertSame([404, 200], [$this->answer($first), $this->answer($second)]);

        $this->as('ada');
        $this->client->submit($form);
        self::assertResponseRedirects('/sessions/calendar?saved=1', 303);
        self::assertSame(404, $this->answer($second));
    }

    public function testTheFileHoldsTheSessionsOfItsMemberAndNamesNobody(): void
    {
        $this->scheduler->absent($this->planned[1]->id, 'ada');
        $this->scheduler->confirm($this->planned[0]->id, 'bob');

        $this->client->request('GET', $this->address('ada'));

        self::assertResponseIsSuccessful();
        $content = str_replace("\r\n ", '', (string) $this->client->getResponse()->getContent());
        self::assertSame(2, substr_count($content, 'BEGIN:VEVENT'));
        self::assertStringContainsString('SUMMARY:The crypt', $content);
        self::assertStringContainsString('UID:tilttek-'.$this->planned[0]->id, $content);
        self::assertStringContainsString('URL:http://localhost/sessions/session/'.$this->planned[0]->id, $content);
        self::assertDoesNotMatchRegularExpression('/Ada|Bob|Greta|\bada\b|\bbob\b|\bgm\b/', $content);

        foreach (['Content-Type' => 'text/calendar; charset=UTF-8', 'Content-Disposition' => 'inline; filename="sessions.ics"', 'X-Robots-Tag' => 'noindex, nofollow', 'Referrer-Policy' => 'no-referrer', 'X-Content-Type-Options' => 'nosniff', 'Cache-Control' => 'no-cache, private'] as $header => $value) {
            self::assertResponseHeaderSame($header, $value);
        }

        self::assertSame([], $this->client->getResponse()->headers->getCookies());
    }

    public function testTheFileIsReadAgainOnlyWhenItChanged(): void
    {
        $address = $this->address('ada');
        $this->client->request('GET', $address);
        $tag = (string) $this->client->getResponse()->headers->get('ETag');
        $this->at('2027-03-02');
        $status = function () use ($address, $tag): int {
            $this->client->request('GET', $address, server: ['HTTP_IF_NONE_MATCH' => $tag]);

            return $this->client->getResponse()->getStatusCode();
        };

        self::assertSame(304, $status());
        self::assertSame('', $this->client->getResponse()->getContent());
        self::assertResponseHeaderSame('X-Robots-Tag', 'noindex, nofollow');

        $this->service(Campaigns::class)->names['crypt'] = 'The vault';
        self::assertSame(200, $status());
        $this->service(Campaigns::class)->names['crypt'] = 'The crypt';
        self::assertSame(304, $status());

        $this->scheduler->reschedule($this->planned[0]->id, $this->planned[0]->startsAt->modify('+1 hour'), 'gm');
        self::assertSame(200, $status());
        self::assertStringContainsString('SEQUENCE:2', (string) $this->client->getResponse()->getContent());
        self::assertStringContainsString('DTSTART:20270306T010000Z', (string) $this->client->getResponse()->getContent());

        $this->scheduler->cancel($this->planned[0]->id, 'gm');
        self::assertSame(200, $status());
        self::assertStringNotContainsString($this->planned[0]->id, (string) $this->client->getResponse()->getContent());
    }

    public function testASecretThatOpensNothingIsNotFound(): void
    {
        $address = $this->address('ada');

        foreach (['/sessions/feed/'.str_repeat('a', 43).'.ics', substr($address, 0, -5).'.ics', str_replace('.ics', 'a.ics', $address), '/sessions/feed/.ics'] as $wrong) {
            self::assertSame(404, $this->answer($wrong), $wrong);
        }
    }

    public function testACampaignWithoutANameHasACalendar(): void
    {
        $address = $this->address('ada');

        foreach (['', '   ', null] as $name) {
            $this->service(Campaigns::class)->names = null === $name ? [] : ['crypt' => $name];
            $this->client->request('GET', $address);

            self::assertResponseIsSuccessful();
            self::assertStringContainsString('SUMMARY:A campaign', (string) $this->client->getResponse()->getContent());
        }
    }

    public function testAnInternalHostHasACalendar(): void
    {
        $path = (string) parse_url($this->address('ada'), \PHP_URL_PATH);

        foreach (['127.0.0.1' => 0, 'app' => 0, 'localhost' => 3, 'app.test' => 3] as $host => $links) {
            $this->client->request('GET', 'http://'.$host.$path);

            self::assertResponseIsSuccessful($host);
            self::assertSame($links, substr_count((string) $this->client->getResponse()->getContent(), "\r\nURL:"), $host);
            self::assertSame(3, substr_count((string) $this->client->getResponse()->getContent(), 'BEGIN:VEVENT'), $host);
        }
    }

    private function address(string $member): string
    {
        $this->as($member);
        $token = $this->token();
        $this->client->request('POST', '/sessions/calendar/new-address', ['_token' => $token]);
        $address = $this->client->getCrawler()->filter('code')->text();
        $this->as(null);

        return $address;
    }

    private function answer(string $address): int
    {
        $this->client->request('GET', $address);

        return $this->client->getResponse()->getStatusCode();
    }
}
