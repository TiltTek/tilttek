<?php

declare(strict_types=1);

namespace Tilttek\PlayLogBundle\Tests\Functional;

use PHPUnit\Framework\Attributes\CoversClass;
use RuntimeException;
use Symfony\Component\DomCrawler\Crawler;
use Tilttek\PlayLog\Play;
use Tilttek\PlayLog\PlayQuery;
use Tilttek\PlayLog\Seat;
use Tilttek\PlayLogBundle\Infrastructure\Http\PlaysController;
use Tilttek\PlayLogBundle\Infrastructure\Http\Screens;
use Tilttek\PlayLogBundle\Infrastructure\Http\SeatsController;
use Tilttek\PlayLogBundle\Infrastructure\Http\StatisticsController;
use Tilttek\PlayLogBundle\Infrastructure\Http\WritingController;
use Tilttek\PlayLogBundle\Tests\Functional\App\Log;
use Tilttek\PlayLogBundle\Tests\Functional\App\QueryCounter;
use Tilttek\PlayLogBundle\Tests\Unit\Fixture\Access;
use Tilttek\PlayLogBundle\Tests\Unit\Fixture\Consent;
use Tilttek\PlayLogBundle\Tests\Unit\Fixture\Listener;

#[CoversClass(PlaysController::class)]
#[CoversClass(Screens::class)]
#[CoversClass(SeatsController::class)]
#[CoversClass(StatisticsController::class)]
#[CoversClass(WritingController::class)]
final class JourneyTest extends ScreensTestCase
{
    private string $zone = 'UTC';

    protected function setUp(): void
    {
        $this->zone = date_default_timezone_get();
        date_default_timezone_set('America/Toronto');
        parent::setUp();
    }

    protected function tearDown(): void
    {
        parent::tearDown();
        date_default_timezone_set($this->zone);
    }

    public function testAPlayFromItsGameToItsRemoval(): void
    {
        $this->as('ada');
        self::assertStringContainsString('Search for the game', $this->open('/add'));
        $this->client->submitForm('Find', ['q' => ' azul '], 'GET');
        $this->client->clickLink('Azul');
        self::assertStringContainsString('Log a play of Azul', $this->main());

        $this->client->submitForm('Log the play', [
            'play[seats][0][score]' => '40',
            'play[seats][0][winner]' => '1',
            'play[seats][1][who]' => 'bob',
            'play[seats][2][who]' => '-',
            'play[playedAt]' => '2027-03-10T19:00',
            'play[minutes]' => '45',
            'play[group]' => 'club',
        ]);
        self::assertResponseStatusCodeSame(303);
        $this->client->followRedirect();
        self::assertStringContainsString('Saved.', $this->main());
        self::assertStringContainsString('March 10, 2027, 7:00 PM · 45 minutes · The Club · 3 players', $this->main());
        self::assertStringContainsString('Bob Not confirmed yet', $this->main());
        $path = str_replace(['http://localhost/plays', '?saved=1'], '', $this->client->getRequest()->getUri());

        $this->as('bob');
        self::assertStringContainsString('To confirm (1)', $this->open('/to-confirm'));
        $this->client->submitForm('Yes, I played');
        self::assertResponseRedirects('/plays/to-confirm?saved=1', 303);
        self::assertStringContainsString('1 play', $this->open('/mine'));

        $this->as('ada');
        $this->open($path);
        $this->client->clickLink('Correct or delete the play');
        self::assertInputValueSame('play[playedAt]', '2027-03-10T19:00');
        $this->client->submitForm('Save the correction', ['play[seats][1][score]' => '55']);
        $play = [...$this->log->plays(PlayQuery::recordedBy('ada'), 5)][0];
        self::assertEquals([new Seat('ada', 40, true, true), new Seat('bob', 55, false, true), new Seat()], $play->seats);
        self::assertSame('2027-03-11T00:00:00Z', $play->playedAt?->format('Y-m-d\TH:i:s\Z'));

        $this->as('bob');
        $this->open($path);
        $this->client->submitForm('Take my name off');
        self::assertStringContainsString('Lift my refusal', $this->open('/declined'));

        $this->as('ada');
        self::assertStringContainsString('A member declined their seat', $this->open($path.'/edit'));
        self::assertNotContains('Bob', $this->client->getCrawler()->filter('select option')->each(static fn (Crawler $option): string => $option->text()));

        $this->as('bob');
        $this->open($path);
        $this->client->submitForm('Lift my refusal');
        self::assertResponseRedirects('/plays/declined?saved=1');

        $this->as('ada');
        $this->open($path.'/edit');
        $this->client->submitForm('Delete the play', ['confirm' => '1']);
        self::assertResponseRedirects('/plays/logged?saved=1');
        self::assertSame(404, $this->answer($path));
    }

    public function testTheSameFormSentTwiceLogsOnePlay(): void
    {
        $this->as('ada');
        $this->open('/add/azul');
        $form = $this->client->getCrawler()->selectButton('Log the play')->form(['play[playedAt]' => '2027-03-10T19:00', 'play[place]' => ' Here ', 'play[seats][0][winner]' => '1', 'play[seats][1][who]' => '-']);
        $this->client->submit($form);
        $shown = $this->client->getResponse()->headers->get('Location');
        $this->client->submit($form);

        self::assertResponseRedirects((string) $shown, 303);
        $play = [...$this->log->plays(PlayQuery::recordedBy('ada'), 5)];
        self::assertCount(1, $play);

        // Back in the history, then another score with the same key.
        $form['play[seats][0][score]'] = '12';
        $this->client->submit($form);
        self::assertResponseStatusCodeSame(422);
        self::assertStringContainsString('The play changed since you opened the page.', $this->main());
        self::assertEquals($play, [...$this->log->plays(PlayQuery::recordedBy('ada'), 5)]);

        // Somebody else sends the key: nothing says that the play exists.
        $this->as('bob');
        $this->open('/add/azul');
        $key = substr($play[0]->id, 5);
        $this->client->submitForm('Log the play', ['play[key]' => $key]);
        self::assertResponseStatusCodeSame(422);
        self::assertStringContainsString('The play log does not allow this change.', $this->main());
        self::assertStringNotContainsString($play[0]->id, (string) $this->client->getResponse()->getContent());

        foreach (['', 'not a key'] as $other) {
            $this->open('/add/azul');
            $this->client->submitForm('Log the play', ['play[key]' => $other]);
            self::assertResponseStatusCodeSame(303);
        }

        self::assertCount(2, [...$this->log->plays(PlayQuery::recordedBy('bob'), 5)]);
    }

    public function testMorePlayersKeepsWhatIsTypedAndSavesNothing(): void
    {
        $this->as('ada');
        $this->open('/add/azul');
        // The first button of the form is the one the Enter key presses.
        self::assertSame('Log the play', $this->client->getCrawler()->filter('form[name="play"] button')->first()->text());
        $this->client->submitForm('More players', ['play[seats][0][score]' => '40', 'play[seats][3][who]' => 'bob', 'play[place]' => 'Here']);

        self::assertResponseStatusCodeSame(422);
        self::assertSame([8, '40', 'Here'], [$this->client->getCrawler()->filter('select[name$="[who]"]')->count(), $this->client->getCrawler()->filter('input[name="play[seats][0][score]"]')->attr('value'), $this->client->getCrawler()->filter('input[name="play[place]"]')->attr('value')]);
        self::assertSelectorNotExists('[aria-invalid="true"]');
        self::assertSame([], [...$this->log->plays(PlayQuery::recordedBy('ada'), 5)]);
        $this->client->submitForm('Log the play');
        self::assertResponseStatusCodeSame(303);

        $this->play();
        $this->open('/play/one/edit');
        $this->client->submitForm('More players', ['play[place]' => 'There']);
        self::assertCount(7, $this->client->getCrawler()->filter('select[name$="[who]"]'));
        self::assertSame('At the club', $this->log->play('one')->place);
    }

    public function testSavingWithoutAChangeMovesNothing(): void
    {
        $this->as('ada');

        // The second of the two hours that the end of daylight saving time repeats, then seconds the field does not show.
        foreach (['2026-11-01T06:30:00Z', '2027-03-10T00:00:42Z'] as $number => $moment) {
            $play = $this->play('play-'.$number, at: $moment);
            $this->open('/play/play-'.$number.'/edit');
            $this->client->submitForm('Save the correction');
            self::assertResponseStatusCodeSame(303);
            self::assertEquals($play->withVersion(2), $this->log->play('play-'.$number));
        }
    }

    public function testAFormShownBeforeAnotherChangeIsRefused(): void
    {
        $this->play();
        $this->as('ada');
        $this->open('/play/one/edit');
        $this->log->confirm('one', 'bob');
        $this->client->submitForm('Save the correction', ['play[place]' => 'Elsewhere']);

        self::assertResponseStatusCodeSame(422);
        self::assertStringContainsString('The play changed since you opened the page.', $this->main());
        self::assertSame(['At the club', 2], [$this->log->play('one')->place, $this->log->play('one')->version]);
    }

    public function testNothingIsDeletedWithoutTheBox(): void
    {
        $this->play();
        $this->as('ada');
        $this->open('/play/one/edit');
        $this->client->submitForm('Delete the play');
        self::assertResponseRedirects('/plays/play/one/edit?refused=unconfirmed', 303);
        $this->client->followRedirect();
        self::assertStringContainsString('Nothing was deleted: tick the box to confirm.', $this->main());
        self::assertSame('one', $this->log->play('one')->id);
    }

    public function testAPlayLoggedUnderTheWrongGame(): void
    {
        $this->play();
        $this->play('two', game: 'chess');
        $this->as('ada');
        self::assertStringContainsString('Choose another game', $this->open('/play/one/game'));
        $this->client->clickLink('Chess <b>');
        self::assertStringContainsString('Save the correction to log the play under Chess <b>.', $this->main());
        $this->client->submitForm('Save the correction');
        self::assertSame('chess', $this->log->play('one')->game);
    }

    public function testAGameWithdrawnIsNoLongerProposedAndItsPlaysStay(): void
    {
        $this->play();
        $this->play('two', game: 'chess');
        $this->catalog->hide('chess');
        $this->as('ada');

        self::assertStringContainsString('Azul', $this->open('/add'));
        self::assertStringNotContainsString('Chess', $this->main());
        self::assertStringContainsString('No game matches.', $this->open('/add?q=chess'));
        self::assertSame([404, 404, 404], [$this->answer('/add/chess'), $this->answer('/add/gone'), $this->answer('/play/one/edit?game=chess')]);
        $this->open('/play/two/edit');
        $this->client->submitForm('Save the correction', ['play[place]' => 'Elsewhere']);
        self::assertSame('Elsewhere', $this->log->play('two')->place);
    }

    public function testAnAccordGivenMeanwhileConfirmsTheSeatAtTheNextCorrection(): void
    {
        $this->play();
        $this->service(Consent::class)->agreed = ['bob' => [null]];
        $this->as('ada');
        $this->open('/play/one/edit');
        $this->client->submitForm('Save the correction', ['play[place]' => 'Elsewhere']);

        self::assertTrue($this->log->play('one')->seat('bob')?->confirmed);
    }

    public function testAnAccordGivenBeforehandHoldsForItsGroup(): void
    {
        $this->service(Access::class)->groups['ada']['team'] = 'The Team';
        $this->service(Consent::class)->agreed = ['bob' => [null, 'club']];
        $this->play();
        $this->as('ada');

        foreach (['club' => true, 'team' => false] as $group => $confirmed) {
            $this->open('/play/one/edit');
            $this->client->submitForm('Save the correction', ['play[group]' => $group]);

            self::assertSame($group, $this->log->play('one')->group);
            self::assertSame($confirmed, $this->log->play('one')->seat('bob')?->confirmed);
        }

        $this->as('bob');
        self::assertStringContainsString('read by a group you are not in', $this->open('/to-confirm'));
    }

    public function testWhoLoggedThePlayMayDeclineTheirOwnSeatAndLiftIt(): void
    {
        $this->play();
        $this->log->decline('one', 'ada');
        $this->as('ada');
        self::assertStringContainsString('Your refusal', $this->open('/play/one'));
        $this->client->submitForm('Lift my refusal');
        $this->open('/play/one/edit');
        $this->client->submitForm('Save the correction', ['play[seats][0][who]' => 'ada']);
        self::assertTrue($this->log->play('one')->seat('ada')?->confirmed);
    }

    public function testAGroupLeftIsKeptByACorrection(): void
    {
        $this->play(with: [], group: 'club', by: 'dan');
        $this->as('dan');
        self::assertStringNotContainsString('The Club', $this->open('/play/one'));
        self::assertStringContainsString('The group it has now', $this->open('/play/one/edit'));
        $this->client->submitForm('Save the correction');
        self::assertSame('club', $this->log->play('one')->group);
    }

    public function testAGroupThatStartsToReadAPlayWaitsForThePlayers(): void
    {
        $this->service(Access::class)->groups['ada']['team'] = 'The Team';
        $this->play();
        $this->log->confirm('one', 'bob');
        $this->as('bob');
        self::assertStringNotContainsString('a group you are not in', $this->open('/play/one'));

        $this->as('ada');
        $this->open('/play/one/edit');
        $this->client->submitForm('Save the correction', ['play[group]' => 'team']);
        self::assertResponseStatusCodeSame(303);

        $this->service(Access::class)->groups['eve'] = ['team' => 'The Team'];
        $this->as('eve');
        self::assertStringNotContainsString('Bob', $this->open('/play/one'));
        self::assertStringNotContainsString('Bob', $this->open('/groups/team/statistics'));
        self::assertStringNotContainsString('a group you are not in', $this->open('/groups/team'));

        $this->as('bob');
        self::assertStringContainsString('No play', $this->open('/mine'));
        self::assertStringContainsString('No play to count.', $this->open('/statistics'));

        foreach (['/to-confirm', '/play/one'] as $path) {
            self::assertStringContainsString('read by a group you are not in', $this->open($path));
            self::assertStringNotContainsString('The Team', (string) $this->client->getResponse()->getContent());
            self::assertStringNotContainsString('"team"', (string) $this->client->getResponse()->getContent());
        }

        self::assertStringContainsString('A group you are not in reads this play', $this->main());
        $this->client->submitForm('Yes, I played');
        self::assertResponseRedirects('/plays/to-confirm?saved=1', 303);
        self::assertStringContainsString('read by a group you are not in', $this->open('/mine'));

        $this->as('eve');
        self::assertStringContainsString('Bob', $this->open('/play/one'));
    }

    public function testASeatIsConfirmedForTheReadersItsPageShowed(): void
    {
        $play = $this->play();

        foreach (['/to-confirm' => 'team', '/play/one' => 'club'] as $path => $group) {
            $this->as('bob');
            $this->open($path);
            $play = $this->log->correct(new Play('one', 'azul', 'ada', $play->seats, group: $group, version: $play->version), 'ada');
            $this->client->submitForm('Yes, I played');

            self::assertResponseRedirects('/plays/to-confirm?refused=stale', 303);
            self::assertFalse($this->log->play('one')->seat('bob')?->confirmed);
        }

        // Another change of the play is no reason to ask again.
        $this->open('/to-confirm');
        $this->log->correct(new Play('one', 'azul', 'ada', $play->seats, group: 'club', version: $play->version), 'ada');
        $this->client->submitForm('Yes, I played');
        self::assertTrue($this->log->play('one')->seat('bob')?->confirmed);
    }

    public function testASeatIsNotConfirmedForAGroupGivenWhileItsReadersAreCompared(): void
    {
        $play = $this->play();
        $this->as('bob');
        $this->open('/to-confirm');
        $access = $this->service(Access::class);
        $access->meanwhile = function () use ($access, $play): void {
            // The confirmation has read the play of no group: it is given to one before its seat is kept.
            if (null === $this->log->play('one')->group) {
                $access->meanwhile = null;
                $this->log->correct(new Play('one', 'azul', 'ada', $play->seats, group: 'team', version: $play->version), 'ada');
            }
        };
        $this->client->submitForm('Yes, I played');

        self::assertResponseRedirects('/plays/to-confirm?refused=stale', 303);
        self::assertSame('team', $this->log->play('one')->group);
        self::assertFalse($this->log->play('one')->seat('bob')?->confirmed);
    }

    public function testTheStatisticsOfAMemberAndOfAGroup(): void
    {
        $this->play(group: 'club');
        $this->log->confirm('one', 'bob');
        $this->play('two', ['cleo'], 'club', game: 'chess', at: null);

        $this->as('ada');
        $text = $this->open('/statistics');

        foreach (['Plays 2', 'Wins 2', 'Time played 1 h 30 min', 'Average length 45 minutes', 'Azul', 'Chess <b>', 'Members you play with most', 'Bob'] as $words) {
            self::assertStringContainsString($words, $text);
        }

        // Cléo has not confirmed.
        self::assertStringNotContainsString('Cléo', $text);
        self::assertStringContainsString('Statistics of The Club', $this->open('/groups/club/statistics'));
        self::assertStringContainsString('Members who play most', $this->main());
        self::assertStringContainsString('No play to count.', $this->open('/statistics?from=2026-01-01&until=2026-01-31'));
        self::assertStringContainsString('Plays 1', $this->open('/statistics?from=2027-03-10&until=2027-03-10'));
    }

    public function testThePeriodAndThePagesOfAList(): void
    {
        for ($number = 100; $number < 126; ++$number) {
            $this->play('play-'.$number, []);
        }

        $this->as('ada');
        self::assertStringContainsString('26 plays', $this->open('/mine?from=2027-03-10'));
        self::assertStringContainsString('Page 1 of 2', $this->main());
        $this->client->clickLink('Next page');
        self::assertSame('/plays/mine?from=2027-03-10&page=2', $this->client->getRequest()->getRequestUri());
        self::assertSelectorCount(1, '.tilttek-play-log__plays > li');
        self::assertStringContainsString('Page 2 of 2', $this->open('/mine?page=99999999'));
        self::assertStringContainsString('No play', $this->open('/logged?until=2027-03-09'));
        self::assertStringContainsString('The period ends before it starts', $this->open('/mine?from=2027-03-11&until=2027-03-10'));

        foreach (['from=0000-01-01', 'until=9999-12-31', 'from=1899-12-31', 'until=3000-01-01', 'from=1900-01-01&until=2999-12-31'] as $period) {
            foreach (['/mine', '/logged', '/groups/club', '/statistics', '/groups/club/statistics'] as $path) {
                $this->open($path.'?'.$period);
            }

            self::assertSame([200, 200], [$this->answer('/export.csv?'.$period), $this->answer('/export.json?'.$period)]);
        }
    }

    public function testTheFilesOfAPeriod(): void
    {
        $this->play();
        $this->play('two', at: '2027-01-10 20:00 UTC');
        $this->as('ada');
        $this->client->request('GET', '/plays/export.csv?from=2027-03-01');
        self::assertResponseHeaderSame('Content-Disposition', 'attachment; filename=plays.csv');
        self::assertResponseHeaderSame('X-Content-Type-Options', 'nosniff');
        self::assertResponseHeaderSame('Content-Type', 'text/csv; charset=UTF-8');
        self::assertStringContainsString('"one"', (string) $this->client->getResponse()->getContent());
        self::assertStringNotContainsString('"two"', (string) $this->client->getResponse()->getContent());
        $this->client->request('GET', '/plays/export.json');
        self::assertResponseHeaderSame('Content-Type', 'application/json');
        self::assertStringContainsString('"two"', (string) $this->client->getResponse()->getContent());
        self::assertSame(404, $this->answer('/export.xml'));
    }

    /**
     * As in tilttek/game-night-bundle: the play is kept already, and the log says what failed.
     */
    public function testAListenerThatFailsLeavesThePageAnswer(): void
    {
        $this->service(Listener::class)->does = static fn (): never => throw new RuntimeException('Down.');
        $this->as('ada');
        $this->open('/add/azul');
        $this->client->submitForm('Log the play');

        self::assertResponseStatusCodeSame(303);
        self::assertCount(1, [...$this->log->plays(PlayQuery::recordedBy('ada'), 5)]);
        self::assertSame(['error: A listener of the event {event} of the play {play} failed.'], $this->service(Log::class, 'logger')->lines);
    }

    public function testEveryPageInFrench(): void
    {
        $this->play(group: 'club');
        $this->play('two');
        $this->log->decline('two', 'bob');

        foreach (['ada' => ['/mine', '/logged', '/groups/club', '/statistics', '/groups/club/statistics', '/add', '/add/azul', '/play/one', '/play/one/edit', '/play/one/game'], 'bob' => ['/to-confirm', '/declined', '/play/one', '/play/two']] as $member => $paths) {
            $this->as($member);

            foreach ($paths as $path) {
                $this->client->request('GET', '/plays'.$path, server: ['HTTP_ACCEPT_LANGUAGE' => 'fr']);
                self::assertResponseIsSuccessful($path);
                self::assertSelectorTextContains('nav', 'Mes parties');
                self::assertDoesNotMatchRegularExpression('/\b(?:play|seat|nav|statistics|answer|lift|index|group|period|games|delete)\.[a-z_]+/', $this->main(), $path);
            }
        }
    }

    public function testAPageReadsAsMuchForOnePlayAsForTwenty(): void
    {
        $this->as('ada');
        $counter = $this->service(QueryCounter::class);
        $counts = [];

        foreach ([1, 20] as $plays) {
            for ($number = 0; $number < $plays; ++$number) {
                $this->play('play-'.$plays.'-'.$number);
            }

            $counter->queries = [];
            $this->open('/logged');
            $counts[] = \count($counter->queries);
        }

        self::assertSame($counts[0], $counts[1]);
    }
}
