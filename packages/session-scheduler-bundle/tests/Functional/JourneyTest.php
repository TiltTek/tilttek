<?php

declare(strict_types=1);

namespace Tilttek\SessionSchedulerBundle\Tests\Functional;

use DateTimeImmutable;
use DateTimeInterface;
use DateTimeZone;
use PHPUnit\Framework\Attributes\CoversClass;
use Symfony\Component\DomCrawler\Crawler;
use Tilttek\SessionScheduler\DateProposal;
use Tilttek\SessionScheduler\Reply;
use Tilttek\SessionScheduler\Session;
use Tilttek\SessionScheduler\SessionStatus;
use Tilttek\SessionSchedulerBundle\Infrastructure\Doctrine\DbalSessionStore;
use Tilttek\SessionSchedulerBundle\Infrastructure\Http\CalendarController;
use Tilttek\SessionSchedulerBundle\Infrastructure\Http\Screens;
use Tilttek\SessionSchedulerBundle\Infrastructure\Http\SeriesController;
use Tilttek\SessionSchedulerBundle\Infrastructure\Http\SeriesPlanController;
use Tilttek\SessionSchedulerBundle\Infrastructure\Http\SessionChangeController;
use Tilttek\SessionSchedulerBundle\Infrastructure\Http\SessionsController;
use Tilttek\SessionSchedulerBundle\Tests\Functional\App\QueryCounter;
use Tilttek\SessionSchedulerBundle\Tests\Unit\Fixture\Campaigns;
use Tilttek\SessionSchedulerBundle\Tests\Unit\Fixture\PolledDates;

#[CoversClass(SessionsController::class)]
#[CoversClass(SeriesController::class)]
#[CoversClass(SeriesPlanController::class)]
#[CoversClass(SessionChangeController::class)]
#[CoversClass(CalendarController::class)]
#[CoversClass(Screens::class)]
final class JourneyTest extends ScreensTestCase
{
    public function testAGameMasterCreatesASeriesThenPlansThreeMonths(): void
    {
        $this->as('gm');
        $this->client->request('GET', '/sessions/new');
        self::assertResponseRedirects('/sessions/new/crypt', 303);

        $crawler = $this->client->followRedirect();
        self::assertSelectorTextContains('h1', 'New series for The crypt');
        self::assertSame(['Ada', 'Bob', 'Suzie'], $crawler->filter('input[type="checkbox"] + label')->each(static fn (Crawler $label): string => $label->text()));

        $players = $crawler->filter('input[name="series[players][]"]')->first();
        self::assertSame('ada', $players->attr('value'));
        $values = ['series[startsAt]' => '2027-03-05T20:00', 'series[timeZone]' => 'America/Toronto', 'series[repeat]' => 'two_weeks', 'series[quorum]' => '1'];
        $form = $crawler->selectButton('Create the series')->form($values);
        $values = $form->getPhpValues();
        self::assertIsArray($values['series']);
        $values['series']['players'] = ['ada'];
        $this->client->request('POST', $form->getUri(), $values);

        self::assertResponseStatusCodeSame(303);
        $location = (string) $this->client->getResponse()->headers->get('Location');
        self::assertMatchesRegularExpression('#^/sessions/series/series-[0-9a-f]{32}/plan\?saved=1$#', $location);

        // The same form sent twice, then with other values.
        $this->client->request('POST', $form->getUri(), $values);
        self::assertResponseRedirects($location, 303);
        $values['series']['minutes'] = '60';
        $this->client->request('POST', $form->getUri(), $values);
        self::assertResponseStatusCodeSame(422);
        self::assertStringContainsString('This change is not possible', $this->main());

        $this->client->request('GET', $location);
        self::assertSelectorTextContains('[data-slot="alert"].isSuccess', 'Saved.');
        self::assertInputValueSame('through[through]', '2027-06-01');
        $this->client->submitForm('Plan', ['through[through]' => '2027-04-02']);
        $series = (string) preg_replace('#^/sessions/series/(.+)/plan.*$#', '$1', $location);
        self::assertResponseRedirects('/sessions/series/'.$series.'?saved=1', 303);
        $this->client->followRedirect();
        self::assertSame(
            ['Friday, March 5, 2027', 'Friday, March 19, 2027', 'Friday, April 2, 2027'],
            $this->client->getCrawler()->filter('.tilttek-session-scheduler__list a')->each(static fn (Crawler $link): string => $link->text()),
        );
        self::assertSame(2, $this->service(DbalSessionStore::class)->countSeriesOf('ada'));
    }

    public function testAnAnswerThenALateAbsence(): void
    {
        $id = $this->planned[0]->id;
        $this->as('ada');
        $crawler = $this->client->request('GET', '/sessions/coming');
        self::assertCount(3, $crawler->filter('li form[action$="/confirm"]'));
        $button = $crawler->filter('form[action$="/confirm"] button')->first();
        self::assertStringContainsString('The crypt: Friday, March 5, 2027', $crawler->filter('#'.$button->attr('aria-describedby'))->text());

        $this->client->submit($button->form());
        self::assertResponseRedirects('/sessions/session/'.$id.'?saved=1', 303);
        $this->client->followRedirect();
        self::assertStringContainsString('You are coming', $this->main());
        self::assertSelectorNotExists('form[action$="/confirm"]');

        $this->at('2027-03-05 12:00 America/Toronto');
        $this->client->submitForm('I am absent');
        $this->client->followRedirect();
        self::assertStringContainsString('You are absent, announced late', $this->main());
        self::assertStringContainsString('You · absent, announced late', $this->main());
        self::assertStringContainsString('1 of 2 players not absent. The game master asks for at least 2 players', $this->main());
        self::assertSelectorNotExists('form[action$="/absent"]');

        foreach (['gm' => 'Ada · absent, announced late', 'bob' => 'Ada · absent'] as $viewer => $line) {
            $this->as($viewer);
            $this->client->request('GET', '/sessions/session/'.$id);
            self::assertContains($line, $this->client->getCrawler()->filter('main > section li')->each(static fn (Crawler $item): string => $item->text()));
        }

        self::assertStringNotContainsString('late.', explode('At the table', $this->main())[1]);
    }

    public function testAGameMasterMovesPostponesAndCancels(): void
    {
        [$first, $second, $third] = $this->planned;
        $this->scheduler->confirm($first->id, 'ada');
        $this->as('gm');
        $this->client->request('GET', '/sessions/session/'.$first->id.'/move');
        self::assertInputValueSame('start[startsAt]', '2027-03-05T19:00');
        $this->client->submitForm('Move', ['start[startsAt]' => '2027-03-06T13:30']);
        self::assertResponseRedirects('/sessions/session/'.$first->id.'?saved=1', 303);
        self::assertSame(['2027-03-06T13:30:00-05:00', []], [$this->session($first->id)->startsAt->format(DateTimeInterface::ATOM), $this->session($first->id)->replies]);
        $this->client->followRedirect();
        self::assertStringContainsString('Moved', $this->main());

        $this->client->request('GET', '/sessions/session/'.$second->id.'/postpone');
        $this->client->submitForm('Postpone', ['postpone[days]' => '14']);
        self::assertSame(['2027-03-06', '2027-03-26', '2027-04-02'], array_map(fn (Session $one): string => $this->session($one->id)->startsAt->format('Y-m-d'), $this->planned));
        self::assertSame('19:00 -04:00', $this->session($third->id)->startsAt->format('H:i P'), 'the same time of day once the clocks changed');

        $this->client->request('GET', '/sessions/session/'.$second->id);
        $this->client->submitForm('Cancel this session');
        self::assertResponseRedirects('/sessions/session/'.$second->id.'?refused=unconfirmed', 303);
        $this->client->followRedirect();
        self::assertSelectorTextContains('[data-slot="alert"].isDanger', 'Tick the box to confirm.');
        $this->client->submitForm('Cancel this session', ['confirm' => '1']);
        self::assertSame(SessionStatus::Cancelled, $this->session($second->id)->status);
        $this->client->followRedirect();
        self::assertStringContainsString('Cancelled', $this->main());
        self::assertSelectorNotExists('main form');
    }

    public function testAnOldPageOfTheGameMasterChangesNothing(): void
    {
        $id = $this->planned[1]->id;
        $this->as('gm');

        foreach (['move' => 'Move', 'postpone' => 'Postpone', 'substitute' => 'Save'] as $change => $button) {
            $this->client->request('GET', '/sessions/session/'.$id.'/'.$change);
            $form = $this->client->getCrawler()->selectButton($button)->form();
            $kept = $this->changedElsewhere($id);

            $this->client->submit($form);
            self::assertResponseStatusCodeSame(422, $change);
            self::assertStringContainsString('Somebody else changed it in the meantime.', $this->main(), $change);
            self::assertEquals($kept, $this->session($id), $change);
        }

        $this->client->request('GET', '/sessions/session/'.$id);
        $form = $this->client->getCrawler()->selectButton('Cancel this session')->form(['confirm' => '1']);
        $kept = $this->changedElsewhere($id);

        $this->client->submit($form);
        self::assertResponseRedirects('/sessions/session/'.$id.'?refused=stale', 303);
        self::assertEquals($kept, $this->session($id));

        $this->client->followRedirect();
        $this->client->submitForm('Cancel this session', ['confirm' => '1']);
        self::assertSame(SessionStatus::Cancelled, $this->session($id)->status, 'the page read again shows the session as it is');
    }

    public function testASubstituteRunsTheSessionAndReadsNothingElse(): void
    {
        $id = $this->planned[0]->id;
        $this->as('gm');
        $crawler = $this->client->request('GET', '/sessions/session/'.$id.'/substitute');
        self::assertSame(['', 'sub'], $crawler->filter('option')->extract(['value']), 'neither a player nor the game master');
        $this->client->submitForm('Save', ['substitute[gameMaster]' => 'sub']);
        self::assertSame('sub', $this->session($id)->gameMaster);
        $this->client->followRedirect();
        self::assertStringContainsString('run by Suzie, in place of the usual game master', $this->main());

        $this->as('sub');
        $crawler = $this->client->request('GET', '/sessions/session/'.$id);
        self::assertResponseIsSuccessful();
        self::assertCount(0, $crawler->filter('a[href*="/series/"]'));
        self::assertSelectorNotExists('#tilttek-session-scheduler-change');
        $this->client->request('GET', '/sessions/series/friday');
        self::assertResponseStatusCodeSame(404);

        $this->at('2027-03-05 21:00 America/Toronto');
        $this->client->request('GET', '/sessions/session/'.$id);
        self::assertStringContainsString('Started', $this->main());
        $this->client->submitForm('Mark as held');
        self::assertSame(SessionStatus::Held, $this->session($id)->status);
        $this->client->followRedirect();
        self::assertStringContainsString('Held', $this->main());
        self::assertSelectorNotExists('main form');
    }

    public function testAGameMasterHandsTheSeriesOver(): void
    {
        $this->as('gm');
        $crawler = $this->client->request('GET', '/sessions/series/friday/edit');
        self::assertInputValueSame('series[startsAt]', '2027-03-05T19:00');
        self::assertSame('America/Toronto', $crawler->filter('select[name="series[timeZone]"] option[selected]')->attr('value'));
        $this->client->submitForm('Save', ['series[gameMaster]' => 'ada', 'series[quorum]' => '1']);
        self::assertResponseRedirects('/sessions/series?saved=1', 303);
        $kept = $this->scheduler->series('friday');
        self::assertSame(['ada', ['bob'], 2], [$kept->gameMaster, $kept->players, $kept->version]);
        $this->client->followRedirect();
        self::assertStringContainsString('Saved.', $this->main());
        self::assertStringContainsString('You are in no series.', $this->main());

        $this->as('ada');
        $this->client->request('GET', '/sessions/series/friday/edit');
        $this->client->submitForm('Save', ['series[minutes]' => '240']);
        self::assertResponseRedirects('/sessions/series/friday?saved=1', 303);
    }

    public function testAFormShownBeforeSomebodyElsesChangeIsRefused(): void
    {
        $this->as('gm');
        $crawler = $this->client->request('GET', '/sessions/series/friday/edit');
        $form = $crawler->selectButton('Save')->form();
        $this->client->submitForm('Save', ['series[minutes]' => '240']);
        $form['series[minutes]'] = '60';
        $this->client->submit($form);
        self::assertResponseStatusCodeSame(422);
        self::assertStringContainsString('Somebody else changed it in the meantime.', $this->main());
        self::assertSame(240, $this->scheduler->series('friday')->minutes);
    }

    public function testTwoSessionsOnADayHaveTheirTimeInTheirTitles(): void
    {
        $this->scheduler->add('friday', new DateTimeImmutable('2027-03-05 13:00', new DateTimeZone('America/Toronto')), 'gm');
        $this->as('ada');

        $this->client->request('GET', '/sessions/coming');
        self::assertSame('The crypt: Friday, March 5, 2027 at 1:00 PM', $this->words('.tilttek-session-scheduler__list > li:nth-child(1) a'));
        self::assertSame('The crypt: Friday, March 5, 2027 at 7:00 PM', $this->words('.tilttek-session-scheduler__list > li:nth-child(2) a'));
        self::assertSame('The crypt: Friday, March 12, 2027', $this->words('.tilttek-session-scheduler__list > li:nth-child(3) a'));

        // The first has started: the page of the series lists the two apart, and still tells them apart.
        $this->at('2027-03-05 14:00 America/Toronto');
        $this->client->request('GET', '/sessions/series/friday');
        self::assertSame('Friday, March 5, 2027 at 7:00 PM', $this->words('[id="tilttek-session-scheduler-next-1"] a'));
        self::assertSame('Friday, March 5, 2027 at 1:00 PM', $this->words('[id="tilttek-session-scheduler-last-1"] a'));

        $this->client->request('GET', '/sessions/session/'.$this->planned[0]->id);
        self::assertSame('The crypt: Friday, March 5, 2027 at 7:00 PM', $this->words('h1'));
        $this->client->request('GET', '/sessions/session/'.$this->planned[1]->id);
        self::assertSame('The crypt: Friday, March 12, 2027', $this->words('h1'));
    }

    public function testASessionIsAddedAndDatesArePutToTheTable(): void
    {
        $this->as('gm');
        $this->client->request('GET', '/sessions/series/friday/add');
        $this->client->submitForm('Add', ['start[startsAt]' => '2027-03-07T14:00']);
        self::assertResponseRedirects('/sessions/series/friday?saved=1', 303);
        $this->client->followRedirect();
        self::assertStringContainsString('Off the usual dates', $this->main());

        $this->client->request('GET', '/sessions/series/friday/add');
        $this->client->submitForm('Add', ['start[startsAt]' => '2027-03-07T14:00']);
        self::assertResponseStatusCodeSame(422);

        $this->client->request('GET', '/sessions/series/friday/dates');
        $this->client->submitForm('Propose', ['dates[date1]' => '2027-04-10T14:00', 'dates[date3]' => '2027-04-11T14:00']);
        self::assertResponseRedirects('/sessions/series/friday?saved=1', 303);

        $this->client->request('GET', '/sessions/session/'.$this->planned[0]->id.'/propose');
        self::assertInputValueSame('through[through]', '2027-03-15');
        $this->client->submitForm('Propose', ['through[count]' => '3']);
        self::assertResponseRedirects('/sessions/session/'.$this->planned[0]->id.'?saved=1', 303);

        $dates = array_map(static fn (DateProposal $proposal): array => [$proposal->session, array_map(static fn (DateTimeInterface $date): string => $date->format('m-d H:i'), $proposal->candidates)], $this->service(PolledDates::class)->proposals);
        self::assertSame([[null, ['04-10 14:00', '04-11 14:00']], [$this->planned[0]->id, ['03-02 19:00', '03-03 19:00', '03-04 19:00']]], $dates);

        $this->client->request('GET', '/sessions/series/friday/dates');
        $this->client->submitForm('Propose', ['dates[date1]' => '']);
        self::assertResponseStatusCodeSame(422);
        self::assertStringContainsString('A value is out of its bounds.', $this->main());
    }

    public function testASessionThatStartedNoLongerChanges(): void
    {
        $id = $this->planned[0]->id;
        $this->at('2027-03-05 19:00 America/Toronto');
        $this->as('gm');

        foreach (['move', 'postpone', 'substitute', 'propose'] as $change) {
            $this->client->request('GET', '/sessions/session/'.$id.'/'.$change);
            self::assertResponseRedirects('/sessions/session/'.$id.'?refused=over', 303);
        }

        $this->client->followRedirect();
        self::assertSelectorTextContains('[data-slot="alert"].isDanger', 'This session no longer changes');

        $token = $this->token();
        $this->client->request('POST', '/sessions/session/'.$id.'/confirm', ['_token' => $token]);
        self::assertResponseRedirects('/sessions/session/'.$id.'?refused=reply', 303);
        $this->client->request('POST', '/sessions/session/'.$this->planned[1]->id.'/held', ['_token' => $token]);
        self::assertResponseRedirects('/sessions/session/'.$this->planned[1]->id.'?refused=held', 303);
        self::assertSame([null, SessionStatus::Planned], [$this->session($id)->reply('gm'), $this->session($this->planned[1]->id)->status]);
        self::assertSame('coming', Reply::Coming->value);
    }

    public function testTheCampaignsToChooseFrom(): void
    {
        $campaigns = $this->service(Campaigns::class);
        $campaigns->runBy = ['crypt' => 'gm', 'tower' => 'gm'];
        $campaigns->names = ['tower' => 'The tower', 'crypt' => 'The crypt'];
        $this->as('gm');
        $crawler = $this->client->request('GET', '/sessions/new');
        self::assertSame(['The crypt', 'The tower'], $crawler->filter('main > ul a')->each(static fn (Crawler $link): string => $link->text()));

        $this->as('ada');
        $this->client->request('GET', '/sessions/new');
        self::assertStringContainsString('You have no campaign to schedule.', $this->main());
        self::assertStringNotContainsString('New series', $this->client->getCrawler()->filter('nav')->text());
    }

    public function testAPageOfSessionsReadsEachTableOnce(): void
    {
        for ($number = 0; $number < 20; ++$number) {
            $series = $this->series('s'.$number);
            $this->scheduler->plan($series->id, $series->start, 'gm');
        }

        $this->as('ada');
        $this->assertReads(5, '/sessions/coming');
        self::assertCount(20, $this->client->getCrawler()->filter('.tilttek-session-scheduler__list > li'));
        $this->assertReads(4, '/sessions/series');
        $this->assertReads(8, '/sessions/series/friday');
    }

    public function testTheListsHavePages(): void
    {
        $this->connection()->transactional(function (): void {
            for ($number = 0; $number < 21; ++$number) {
                $this->series('s'.$number);
            }

            $this->scheduler->plan('friday', $this->planned[0]->startsAt->modify('+53 weeks'), 'gm');
        });
        $this->as('ada');
        $this->client->request('GET', '/sessions/series');
        self::assertStringContainsString('Page 1 of 2', $this->main());
        self::assertCount(20, $this->client->getCrawler()->filter('.tilttek-session-scheduler__list > li'));
        $this->client->clickLink('Next page');
        self::assertCount(2, $this->client->getCrawler()->filter('.tilttek-session-scheduler__list > li'));
        self::assertSelectorNotExists('a[rel="next"]');

        $this->client->request('GET', '/sessions/coming?page=2');
        self::assertStringContainsString('Page 2 of 3', $this->main());
        self::assertSelectorExists('a[rel="prev"][href="/sessions/coming?page=1"]');

        $this->client->request('GET', '/sessions/series/friday');
        self::assertStringContainsString('Only the next 50 sessions are shown.', $this->main());
        self::assertCount(50, $this->client->getCrawler()->filter('.tilttek-session-scheduler__list > li'));

        $this->at('2028-03-01');
        $this->client->request('GET', '/sessions/series/friday');
        self::assertCount(10, $this->client->getCrawler()->filter('[aria-labelledby="tilttek-session-scheduler-past"] li'));
    }

    private function assertReads(int $most, string $path): void
    {
        $counter = $this->client->getContainer()->get(QueryCounter::class);
        self::assertInstanceOf(QueryCounter::class, $counter);
        $counter->queries = [];
        $this->client->request('GET', $path);

        self::assertNotSame([], $counter->queries, $path);
        self::assertLessThanOrEqual($most, \count($counter->queries), implode("\n", $counter->queries));
    }

    /**
     * The text of the first element, the narrow spaces of a time made plain.
     */
    private function words(string $selector): string
    {
        return str_replace(["\u{202F}", "\u{A0}"], ' ', $this->client->getCrawler()->filter($selector)->first()->text());
    }

    /**
     * Moves the session a day later, to which a player answers.
     */
    private function changedElsewhere(string $id): Session
    {
        $this->scheduler->reschedule($id, $this->session($id)->startsAt->modify('+1 day'), 'gm');

        return $this->scheduler->confirm($id, 'ada');
    }
}
