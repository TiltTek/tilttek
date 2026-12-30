<?php

declare(strict_types=1);

namespace Tilttek\GameNightBundle\Tests\Functional;

use DateTimeImmutable;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\Attributes\CoversClass;
use RuntimeException;
use Symfony\Component\DomCrawler\Crawler;
use Tilttek\GameCatalog\Ballot;
use Tilttek\GameCatalog\PlayerCountChoice;
use Tilttek\GameCatalog\Store\InMemoryCatalogStore;
use Tilttek\GameNight\Event\NightCancelled;
use Tilttek\GameNight\Event\NightFull;
use Tilttek\GameNight\Event\SeatOffered;
use Tilttek\GameNight\NightStatus;
use Tilttek\GameNight\PlayedGame;
use Tilttek\GameNight\Registration;
use Tilttek\GameNight\Table;
use Tilttek\GameNightBundle\Application\Contract\NightCatalog;
use Tilttek\GameNightBundle\Application\NightQuery;
use Tilttek\GameNightBundle\Infrastructure\Http\GamesController;
use Tilttek\GameNightBundle\Infrastructure\Http\NightsController;
use Tilttek\GameNightBundle\Infrastructure\Http\PlanningController;
use Tilttek\GameNightBundle\Infrastructure\Http\PlaysController;
use Tilttek\GameNightBundle\Infrastructure\Http\Screens;
use Tilttek\GameNightBundle\Infrastructure\Http\SignUpController;
use Tilttek\GameNightBundle\Infrastructure\Http\TablesController;
use Tilttek\GameNightBundle\Tests\Functional\App\Log;
use Tilttek\GameNightBundle\Tests\Functional\App\QueryCounter;
use Tilttek\GameNightBundle\Tests\Unit\Fixture\Access;

#[CoversClass(GamesController::class)]
#[CoversClass(NightsController::class)]
#[CoversClass(PlanningController::class)]
#[CoversClass(PlaysController::class)]
#[CoversClass(Screens::class)]
#[CoversClass(SignUpController::class)]
#[CoversClass(TablesController::class)]
final class JourneyTest extends ScreensTestCase
{
    public function testANightFromItsPlanToTheGamePlayed(): void
    {
        $this->as('hal');
        self::assertStringContainsString('Plan a game night', $this->open('/plan'));
        $main = $this->press('Save the draft', ['plan[startsAt]' => '2027-03-20T19:00', 'plan[endsAt]' => '2027-03-20T22:00', 'plan[venue]' => 'club']);
        self::assertStringContainsString('Saved.', $main);
        self::assertStringContainsString('From Mar 20, 2027, 7:00 PM to Mar 20, 2027, 10:00 PM · The club <b> · hosted by Hal · 0 of 0 places taken', $main);
        self::assertStringContainsString('Draft', $main);
        self::assertStringContainsString('Add at least one table to publish the night.', $main);
        $night = $this->service(NightCatalog::class)->page(NightQuery::hostedBy('hal'), 0, 5)[0];
        self::assertSame(['2027-03-20T23:00:00+00:00', NightStatus::Draft], [$night->startsAt->format('c'), $night->status]);
        $path = '/night/'.$night->id;

        $this->client->clickLink('Add a table');
        self::assertInputValueSame('table[seats]', '4');
        self::assertStringContainsString('Table 1 · 0 of 1 place taken', $this->press('Save the table', ['table[seats]' => '1']));
        // A second one, from the search of its game.
        $this->client->clickLink('Search for a game');
        self::assertStringContainsString('Search for a game to propose it', $this->main());
        $this->client->submitForm('Search', ['q' => ' azul '], 'GET');
        $this->client->clickLink('Plan a table of it');
        self::assertInputValueSame('table[seats]', '4');
        self::assertStringContainsString('Table 2: Azul · 0 of 2 places taken · led by Ivy', $this->press('Save the table', ['table[seats]' => '2', 'table[leader]' => 'ivy']));

        foreach (['azul', 'chess'] as $game) {
            $this->open($path.'/games?q='.$game);
            $this->press('Propose to the vote');
        }

        self::assertStringContainsString('Nobody has voted yet.', $this->main());
        self::assertStringContainsString('Already in the vote', $this->open($path.'/games?q=azul'));
        $this->open($path.'/manage');
        self::assertStringNotContainsString('Draft', $this->press('Publish the night'));

        $this->as('ada');
        self::assertStringContainsString('Game night of Saturday, March 20, 2027', $this->open('/upcoming'));
        $this->client->clickLink('Game night of Saturday, March 20, 2027');
        self::assertStringContainsString('3 places are free.', $this->main());
        self::assertStringContainsString('Sign up to vote.', $this->main());
        $main = $this->press('Sign up', ['guest' => '1']);
        self::assertStringContainsString('You hold two places, one for your guest.', $main);
        // The first table has no room for two.
        self::assertCount(1, $this->client->getCrawler()->selectButton('Sit here'));
        self::assertStringContainsString('2 of 2 places taken · led by Ivy At this table: Ada', $this->press('Sit here'));
        $main = $this->press('Vote for this game');
        self::assertStringContainsString('1 member voted. One game leads.', $main);
        self::assertStringContainsString('Your vote', $main);
        // The other game takes the only vote.
        $this->press('Vote for this game');
        self::assertCount(1, $this->nights->get($night->id)->ballots);

        $this->as('bob');
        $this->open($path);
        self::assertStringContainsString('You hold a place.', $this->press('Sign up'));
        $this->as('cleo');
        self::assertStringContainsString('No place is free now', $this->open($path));
        $main = $this->press('Sign up');
        self::assertStringContainsString('You wait for a place. You are number 1 on the list.', $main);
        self::assertStringContainsString('1 member waiting', $main);
        self::assertStringContainsString('You are waiting', $this->open('/mine'));
        self::assertStringNotContainsString('Bob', $this->open($path));

        $this->listener()->events = [];
        $this->as('bob');
        $this->open($path);
        self::assertStringContainsString('Saved.', $this->press('Withdraw'));
        self::assertEquals([new SeatOffered($night->id, 'cleo')], $this->listener()->events);
        $this->as('cleo');
        self::assertStringContainsString('You are coming', $this->open('/mine'));
        self::assertStringContainsString('Who is coming Ada · with a guest Cléo', $this->open($path));

        $this->as('hal');
        self::assertStringContainsString('Cléo', $this->open($path.'/manage'));
        $form = $this->client->getCrawler()->filter('form:has(input[value="cleo"]):has(select)')->form();
        $form['table'] = $this->nights->get($night->id)->tables[0]->id;
        $this->client->submit($form);
        self::assertSame($this->nights->get($night->id)->tables[0]->id, $this->nights->get($night->id)->registration('cleo')?->table);

        $this->at('2027-03-20 20:00');
        $this->open($path.'/manage');
        $this->client->clickLink('Search for a game, or log one that was played');
        $this->client->submitForm('Search', ['q' => 'azul'], 'GET');
        $this->client->clickLink('Log that it was played');
        self::assertInputValueSame('played[guests]', '1');
        $key = $this->values($this->client->getCrawler(), 'input[name="played[key]"]', 'value')[0];
        self::assertStringContainsString('Saved.', $this->press('Log the game', ['played[minutes]' => '45']));
        self::assertEquals([new PlayedGame($night->id, $this->nights->get($night->id)->tables[1]->id, 'azul', ['ada'], 1, new DateTimeImmutable('2027-03-20 20:00'), 45, 'play-'.$key)], $this->club()->played);
    }

    public function testAnotherNightLikeOneAWeekLater(): void
    {
        $this->night(members: ['ada']);
        $this->nights->addTable('one', new Table('second', 3, 'old', 'ivy'));
        $this->nights->addTable('one', new Table('third', 2, 'gone', 'ada'));
        $this->as('hal');
        $this->open('/night/one/manage');
        $this->client->clickLink('Plan another night like this one');
        self::assertStringContainsString('The new night gets its 3 tables, without their leaders.', $this->main());
        // The clocks do not change that week: the same hour.
        self::assertInputValueSame('plan[startsAt]', '2027-03-27T19:00');
        self::assertInputValueSame('plan[endsAt]', '2027-03-27T22:00');
        self::assertSelectorTextContains('select[name="plan[venue]"] option[selected]', 'The club');
        $this->press('Save the draft');

        $night = $this->service(NightCatalog::class)->page(NightQuery::hostedBy('hal'), 0, 1)[0];
        self::assertEquals([new Table('first', 4, 'azul'), new Table('second', 3), new Table('third', 2)], $night->tables);
        self::assertSame([[], [], NightStatus::Draft], [$night->registrations, $night->candidates, $night->status]);
    }

    /**
     * The night stays at 7 p.m. for those who come, whatever the clocks do between the two.
     */
    public function testAnotherNightKeepsItsHourWhenTheClocksChange(): void
    {
        foreach ([
            'over the spring' => ['2026-03-07 19:00', '2027-03-20T19:00', '2027-03-20T22:00'],
            'still to come' => ['2027-04-02 19:00', '2027-04-09T19:00', '2027-04-09T22:00'],
            'a week to the minute' => ['2027-03-08 13:00', '2027-03-22T13:00', '2027-03-22T16:00'],
            'a week and a minute' => ['2027-03-08 13:01', '2027-03-15T13:01', '2027-03-15T16:01'],
            // Three hours pass, though the clocks go forward in the middle.
            'into the change' => ['2027-10-30 23:30', '2027-11-06T23:30', '2027-11-07T01:30'],
        ] as $what => [$at, $startsAt, $endsAt]) {
            $this->at($at.' -1 day');
            $id = 'night-'.str_replace(' ', '-', $what);
            $this->night($id, at: $at);
            $this->at('2027-03-15 13:00');
            $this->as('hal');
            $this->open('/night/'.$id.'/again');
            self::assertSame([$startsAt, $endsAt], [$this->client->getCrawler()->filter('[name="plan[startsAt]"]')->attr('value'), $this->client->getCrawler()->filter('[name="plan[endsAt]"]')->attr('value')], $what);
        }
    }

    public function testAnotherNightAsksForItsVenueWhenItClosed(): void
    {
        $this->nights->plan('one', new DateTimeImmutable('2027-03-20 19:00'), new DateTimeImmutable('2027-03-20 22:00'), 'cellar', 'hal');
        $this->as('hal');

        self::assertStringContainsString('A place no longer listed', $this->open('/night/one/manage'));
        self::assertStringContainsString('has no table', $this->open('/night/one/again'));
        self::assertSelectorNotExists('select[name="plan[venue]"] option[selected][value="club"]');
        $this->client->submitForm('Save the draft');
        self::assertResponseStatusCodeSame(422);
    }

    public function testTheSameFormSentTwicePlansOneNight(): void
    {
        $this->as('hal');
        $this->open('/plan');
        $form = $this->client->getCrawler()->selectButton('Save the draft')->form(['plan[startsAt]' => '2027-03-20T19:00', 'plan[endsAt]' => '2027-03-20T22:00', 'plan[venue]' => 'club']);
        $this->client->submit($form);
        $shown = (string) $this->client->getResponse()->headers->get('Location');
        $this->client->submit($form);
        self::assertResponseRedirects($shown, 303);

        // Back in the history, then another value with the same key: nothing would say that it was lost.
        foreach (['plan[startsAt]' => '2027-03-20T18:00', 'plan[endsAt]' => '2027-03-20T23:00', 'plan[venue]' => 'cafe'] as $field => $value) {
            $other = clone $form;
            $other[$field] = $value;
            $this->client->submit($other);
            self::assertResponseStatusCodeSame(422);
            self::assertStringContainsString('The night has changed since you opened the page.', $this->main());
        }

        self::assertSame(1, $this->service(NightCatalog::class)->count(NightQuery::all()));

        // Somebody else sends the key: nothing says that the night exists.
        $this->as('ivy');
        $this->open('/plan');
        $id = $this->service(NightCatalog::class)->page(NightQuery::all(), 0, 1)[0]->id;
        $this->client->submitForm('Save the draft', ['plan[startsAt]' => '2027-03-20T19:00', 'plan[endsAt]' => '2027-03-20T22:00', 'plan[venue]' => 'club', 'plan[key]' => substr($id, 6)]);
        self::assertResponseStatusCodeSame(422);
        self::assertSame(['hal', 1], [$this->nights->get($id)->host, $this->nights->get($id)->version]);
    }

    public function testTheSameFormSentTwiceAddsOneTable(): void
    {
        $this->night();
        $this->as('hal');
        $this->open('/night/one/tables/add?game=chess');
        self::assertInputValueSame('table[seats]', '2');
        $form = $this->client->getCrawler()->selectButton('Save the table')->form();
        $this->client->submit($form);
        $this->client->submit($form);

        self::assertResponseRedirects('/nights/night/one/manage?saved=1', 303);
        self::assertSame(['azul', 'chess'], array_map(static fn (Table $table): ?string => $table->game, $this->nights->get('one')->tables));
    }

    public function testTheSameFormSentTwiceLogsOneGame(): void
    {
        $this->night(members: ['ada']);
        $this->nights->seat('one', 'ada', 'first');
        $this->at('2027-03-20 20:00');
        $this->as('hal');
        $this->open('/night/one/played/azul');
        $form = $this->client->getCrawler()->selectButton('Log the game')->form();

        foreach ([1, 1] as $played) {
            $this->client->submit($form);
            self::assertResponseRedirects('/nights/night/one/manage?saved=1', 303);
            self::assertCount($played, $this->club()->played);
        }

        // The page opened again logs another game: the same table may play it twice in a night.
        $this->open('/night/one/played/azul');
        $this->press('Log the game');
        self::assertCount(2, $this->club()->played);
    }

    public function testATableChangesItsGameAndGoes(): void
    {
        $this->night(members: ['ada+']);
        $this->nights->seat('one', 'ada', 'first');
        $this->as('hal');
        $this->open('/night/one/manage');
        $this->client->clickLink('Change');
        $this->client->clickLink('Choose a game');
        $this->client->submitForm('Search', ['q' => 'chess'], 'GET');
        $this->client->clickLink('Choose this game');
        self::assertStringContainsString('This table plays Chess <b>', $this->main());
        self::assertSame(['nobody' => 'Nobody yet', 'ada' => 'Ada', 'hal' => 'Hal', 'ivy' => 'Ivy'], array_combine(['nobody', ...\array_slice($this->values($this->client->getCrawler(), 'select[name="table[leader]"] option', 'value'), 1)], $this->client->getCrawler()->filter('select[name="table[leader]"] option')->each(static fn (Crawler $option): string => $option->text())));
        self::assertStringContainsString('Table 1: Chess <b> · 2 of 3 places taken · led by Ada', $this->press('Save the table', ['table[seats]' => '3', 'table[leader]' => 'ada']));

        // Two members sit there.
        $this->client->clickLink('Change');
        $this->client->submitForm('Save the table', ['table[seats]' => '1']);
        self::assertResponseStatusCodeSame(422);
        self::assertStringContainsString('The places already taken must keep a seat', $this->main());
        self::assertStringContainsString('The places already taken must keep a seat', $this->remove());

        $this->nights->addTable('one', new Table('second', 2));
        self::assertStringContainsString('Saved.', $this->remove());
        self::assertSame([null, ['second']], [$this->nights->get('one')->registration('ada')?->table, array_map(static fn (Table $table): string => $table->id, $this->nights->get('one')->tables)]);

        // The box unticked leaves the game open.
        $this->open('/night/one/table/second?game=azul');
        $form = $this->client->getCrawler()->selectButton('Save the table')->form();
        unset($form['table[game]']);
        $this->client->submit($form);
        self::assertNull($this->nights->get('one')->tables[0]->game);
    }

    public function testABlockedMemberIsNamedNowhereToTheOneWhoBlockedThem(): void
    {
        $this->night(members: ['ada', 'cleo']);
        $this->nights->addTable('one', new Table('first', 4, 'azul', 'ada'));
        $this->shelves()->games = ['ada' => ['azul']];
        $this->members()->blocked = ['hal' => ['ada'], 'cleo' => ['ada']];
        $this->at('2027-03-20 20:00');
        $paths = ['/night/one', '/night/one/suggestions?players=2', '/night/one/manage', '/night/one/table/first', '/night/one/played/azul'];

        foreach (['hal' => $paths, 'cleo' => \array_slice($paths, 0, 2)] as $viewer => $read) {
            $this->as($viewer);

            foreach ($read as $path) {
                $main = $this->open($path);
                self::assertStringNotContainsString('Ada', $main, $path);
                self::assertStringContainsString('A member', $main, $path);
            }
        }

        $this->as('max');
        self::assertStringContainsString('Ada', $this->open('/night/one/manage'));
    }

    public function testAHostWhoMayNotPlanFindsTheNightsTheyRun(): void
    {
        $links = fn (): array => $this->client->getCrawler()->filter('nav.tilttek-game-night__nav a')->each(static fn (Crawler $link): string => $link->text());
        $this->as('bob');
        $this->open('/upcoming');
        self::assertSame(['Coming nights', 'My nights'], $links());

        $this->night(host: 'bob');
        $this->open('/upcoming');
        self::assertSame(['Coming nights', 'My nights', 'Nights I run'], $links());
        $this->client->clickLink('Nights I run');
        self::assertStringContainsString('March 20, 2027', $this->main());
        self::assertSelectorTextSame('nav a[aria-current="page"]', 'Nights I run');
        $this->open('/night/one/manage');
        self::assertSelectorNotExists('a[href$="/again"]');

        // One who plans nights finds the page before their first one; a member of an unknown shape hosts none.
        foreach (['hal' => 4, '42' => 2] as $member => $shown) {
            $this->as((string) $member);
            $this->open('/upcoming');
            self::assertSelectorCount($shown, 'nav.tilttek-game-night__nav a', (string) $member);
        }
    }

    public function testASecondHostDoesNotUndoTheChangeOfTheFirst(): void
    {
        $this->night();
        $this->as('max');
        $this->open('/night/one/table/first');
        $form = $this->client->getCrawler()->selectButton('Save the table')->form(['table[seats]' => '6']);

        // A sign-up changes the night, not the table.
        $this->nights->register('one', 'ada');
        $this->nights->addTable('one', new Table('first', 4, 'azul', 'ivy'));

        $this->client->submit($form);
        self::assertResponseStatusCodeSame(422);
        self::assertStringContainsString('The night has changed since you opened the page.', $this->main());
        self::assertEquals([new Table('first', 4, 'azul', 'ivy')], $this->nights->get('one')->tables);

        $this->open('/night/one/table/first');
        $this->nights->register('one', 'bob');
        $form = $this->client->getCrawler()->selectButton('Save the table')->form(['table[seats]' => '6']);

        // Sent twice, the same change is made once, and is no conflict with itself.
        foreach ([1, 2] as $_) {
            $this->client->submit($form);
            self::assertResponseRedirects('/nights/night/one/manage?saved=1', 303);
            self::assertEquals([new Table('first', 6, 'azul', 'ivy')], $this->nights->get('one')->tables);
        }
    }

    public function testATableAddedThenChangedIsNotAddedAgain(): void
    {
        $this->night();
        $this->as('hal');
        $this->open('/night/one/tables/add');
        $form = $this->client->getCrawler()->selectButton('Save the table')->form();
        $this->client->submit($form);
        $added = $this->nights->get('one')->tables[1];
        $this->nights->addTable('one', new Table($added->id, 8, 'chess'));

        $this->client->submit($form);
        self::assertResponseStatusCodeSame(422);
        self::assertSame(8, $this->nights->get('one')->tables[1]->seats);
    }

    public function testADraftIsDeletedAndANightIsCancelled(): void
    {
        $this->night(published: false);
        $this->as('hal');
        $this->open('/night/one/manage');
        self::assertStringContainsString('Nothing was changed: tick the box to confirm.', $this->press('Delete the draft'));
        self::assertStringContainsString('Saved.', $this->press('Delete the draft', ['confirm' => '1']));
        self::assertStringContainsString('You have no night to run.', $this->main());
        self::assertSame(404, $this->answer('/night/one/manage'));

        $this->night('two', ['ada']);
        $this->listener()->events = [];
        $this->open('/night/two/manage');
        self::assertStringContainsString('tick the box', $this->press('Cancel the night'));
        self::assertSame([[], NightStatus::Published], [$this->listener()->events, $this->nights->get('two')->status]);
        self::assertStringContainsString('Cancelled', $this->press('Cancel the night', ['confirm' => '1']));
        self::assertEquals([new NightCancelled('two')], $this->listener()->events);
        self::assertStringNotContainsString('Cancel the night', $this->main());

        foreach (['tables/add' => 'Save the table'] as $page => $button) {
            $this->open('/night/two/'.$page);
            $this->client->submitForm($button);
            self::assertResponseStatusCodeSame(422);
            self::assertStringContainsString('a cancelled night stays as it is', $this->main());
        }
    }

    /**
     * Neither "You are coming" nor "You hold a place" once the night is cancelled or over; still there while it lasts.
     */
    public function testAPlaceIsNotPromisedAtANightThatIsOver(): void
    {
        $this->night(members: ['ada']);
        $this->night('two', ['ada'], at: '2027-03-21 19:00');
        $this->nights->cancel('two');
        $this->as('ada');
        $shown = fn (string $path): array => array_map(fn (string $words): bool => str_contains($this->open($path), $words), ['You are coming', 'You hold a place', 'Your place', 'Withdraw', 'Under way', 'Over', 'Cancelled']);

        self::assertSame([true, true, true, true, false, false, false], $shown('/night/one'));
        self::assertSame([false, false, false, false, false, false, true], $shown('/night/two'));
        $this->at('2027-03-20 20:00');
        self::assertSame([true, true, true, false, true, false, false], $shown('/night/one'));
        self::assertSame([true, false, false, false, true, false, true], $shown('/mine'));
        $this->at('2027-03-20 22:00');
        self::assertSame([false, false, false, false, false, true, false], $shown('/night/one'));
        self::assertSame([false, false, false, false, false, true, true], $shown('/mine'));
        self::assertStringContainsString('No game night is planned yet.', $this->open('/upcoming'));
    }

    public function testEachRefusalSaysWhy(): void
    {
        $this->night(members: ['ada+', 'bob+', 'cleo']);
        $this->night('draft', published: false);
        $this->nights->propose('one', ['azul']);
        $token = $this->token();
        $said = function (string $member, string $path, array $fields = []) use ($token): string {
            $this->as($member);
            $this->client->request('POST', '/nights/night/'.$path, $fields + ['_token' => $token]);
            self::assertResponseStatusCodeSame(303);

            return (string) parse_url((string) $this->client->getResponse()->headers->get('Location'), \PHP_URL_QUERY);
        };

        self::assertSame([
            'refused=signup', 'refused=signup', 'refused=seat', 'refused=seat', 'refused=seat', 'refused=refused', 'refused=refused', 'saved=1',
        ], [
            $said('ada', 'one/sign-up'), $said('zed', 'one/withdraw'), $said('ada', 'one/sit', ['table' => 'gone']), $said('cleo', 'one/sit', ['table' => 'first']), $said('zed', 'one/sit', ['table' => 'first']),
            $said('ada', 'one/vote', ['game' => 'chess']), $said('zed', 'one/vote', ['game' => 'azul']), $said('zed', 'one/unvote'),
        ]);
        self::assertSame([
            'refused=publish', 'refused=refused', 'refused=refused', 'refused=table', 'refused=table', 'refused=seat', 'refused=signup', 'refused=game', 'refused=game', 'refused=game', 'saved=1',
        ], [
            $said('hal', 'one/publish'), $said('hal', 'one/delete', ['confirm' => '1']), $said('hal', 'draft/cancel', ['confirm' => '1']), $said('hal', 'one/table/gone/remove'), $said('hal', 'one/table/first/remove'),
            $said('hal', 'one/seat', ['member' => 'zed', 'table' => 'first']), $said('hal', 'one/unregister', ['member' => 'zed']),
            $said('hal', 'one/propose', ['game' => 'old']), $said('hal', 'one/propose', ['game' => 'gone']), $said('hal', 'one/propose'), $said('hal', 'one/drop', ['game' => 'gone']),
        ]);
        self::assertSame([NightStatus::Published, NightStatus::Draft], [$this->nights->get('one')->status, $this->nights->get('draft')->status]);

        $this->at('2027-03-20 19:00');
        self::assertSame(['refused=signup', 'refused=refused', 'refused=publish'], [$said('zed', 'one/sign-up'), $said('ada', 'one/vote', ['game' => 'azul']), $said('hal', 'draft/publish')]);

        foreach (['signup' => 'The sign-up cannot change now.', 'unknown' => null, '<b>' => null] as $reason => $words) {
            self::assertSame(null !== $words, str_contains($this->open('/night/one?refused='.urlencode($reason)), $words ?? 'refusals'));
        }
    }

    /**
     * Two hosts who add a game to the vote at once: the second list is made from what the first one left.
     */
    public function testAGameProposedMeanwhileStaysInTheVote(): void
    {
        $this->night(members: ['ada']);
        $token = $this->token();
        $this->as('max');
        $access = $this->service(Access::class);

        foreach (['propose' => ['azul', 'chess'], 'drop' => ['chess']] as $act => $left) {
            $access->meanwhile = function () use ($act): void {
                $this->nights->propose('one', 'propose' === $act ? ['chess'] : ['azul', 'chess']);
                $this->nights->vote('one', 'ada', 'chess');
            };
            $this->client->request('POST', '/nights/night/one/'.$act, ['game' => 'azul', '_token' => $token]);
            self::assertResponseRedirects('/nights/night/one/manage?saved=1');
            self::assertEqualsCanonicalizing($left, $this->nights->get('one')->candidates, $act);
            self::assertSame(['ada' => 'chess'], $this->nights->get('one')->ballots, $act);
            $this->nights->propose('one', []);
        }
    }

    public function testASignUpMadeWhileTheNightChangesIsMadeAgain(): void
    {
        $this->night(seats: 1);
        $token = $this->token();
        $this->as('ada');
        $rival = true;
        $this->rival(function () use (&$rival): void {
            if ($rival) {
                $rival = false;
                $this->nights->register('one', 'bob');
            }
        });
        $this->client->request('POST', '/nights/night/one/sign-up', ['_token' => $token]);

        self::assertResponseRedirects('/nights/night/one?saved=1');
        self::assertEquals([true, false], array_map(static fn (Registration $registration): bool => $registration->isConfirmed(), $this->nights->get('one')->registrations));
    }

    public function testANightThatNeverStopsChangingAsksToComeBack(): void
    {
        $this->night(members: ['ada']);
        $token = $this->token();
        $this->as('hal');
        $this->rival(fn (): int|string => $this->connection()->executeStatement('UPDATE tilttek_game_night_night SET version = version + 1'));

        foreach (['/upcoming', '/night/one', '/night/one/manage', '/night/one/games', '/night/one/suggestions', '/night/one/again', '/night/one/tables/add'] as $path) {
            self::assertSame(503, $this->answer($path), $path);
            self::assertResponseHeaderSame('Retry-After', '1');
        }

        $this->client->request('POST', '/nights/night/one/unvote', ['_token' => $token]);
        self::assertResponseRedirects('/nights/night/one?refused=stale');
    }

    /**
     * As in tilttek/session-scheduler-bundle: the change is kept already, and the log says what failed.
     */
    public function testAListenerThatFailsLeavesThePageAnswer(): void
    {
        $this->night(seats: 1);
        $this->listener()->does = function (object $event): never {
            self::assertInstanceOf(NightFull::class, $event);
            $this->service(EntityManagerInterface::class, 'doctrine.orm.default_entity_manager')->close();

            throw new RuntimeException('Down.');
        };
        $this->as('ada');
        $this->open('/night/one');

        self::assertStringContainsString('You hold a place.', $this->press('Sign up'));
        self::assertSame(['error: A listener of the event {event} of the game night {night} failed.'], $this->service(Log::class, 'logger')->lines);
    }

    public function testThePagesOfAList(): void
    {
        for ($number = 10; $number < 31; ++$number) {
            $this->night('night-'.$number, at: '2027-04-'.$number.' 19:00');
        }

        $this->as('hal');
        self::assertStringContainsString('Page 1 of 2', $this->open('/upcoming'));
        $this->client->clickLink('Next page');
        self::assertStringContainsString('April 30, 2027', $this->main());
        self::assertStringNotContainsString('April 29, 2027', $this->main());
        self::assertStringContainsString('Page 2 of 2', $this->open('/hosted?page=9999999'));
        // The latest first there.
        self::assertStringContainsString('April 10, 2027', $this->main());

        // A list does not ask the database for each night.
        $counter = $this->service(QueryCounter::class);
        $before = \count($counter->queries);
        $this->open('/upcoming');
        self::assertCount($before + 7, $counter->queries);
    }

    public function testTheGamesThatSuit(): void
    {
        $this->night(members: ['ada', 'bob', 'cleo+', 'dan']);
        $this->nights->seat('one', 'ada', 'first');
        [$this->club()->library, $this->shelves()->games] = [['azul', 'old'], ['ada' => ['chess', 'azul'], 'bob' => ['azul'], 'dan' => ['chess'], 'zed' => ['chess']]];
        $polls = $this->service(InMemoryCatalogStore::class);
        $polls->saveBallot(new Ballot('azul', 'ada', ratings: [4 => 5], choices: [4 => PlayerCountChoice::Best, 2 => PlayerCountChoice::NotRecommended]));
        $polls->saveBallot(new Ballot('azul', 'bob', ratings: [4 => 4]));
        $this->as('ada');
        $this->open('/night/one');
        $this->client->clickLink('See which games suit');
        $main = $this->main();
        self::assertStringContainsString('For 4 players and 180 minutes at most', $main);
        self::assertStringContainsString('Azul · 2 to 4 players · 30 to 45 minutes Best with 4, says 1 vote. Rated 4.5 out of 5 by 2 members for this number of players. Can be brought by Ada, Bob The club has it.', $main);
        self::assertStringNotContainsString('Chess', $main);
        self::assertStringNotContainsString('Propose to the vote', $main);

        $this->client->submitForm('Show', ['players' => '2'], 'GET');
        self::assertStringContainsString('Chess <b> · 2 to 2 players · length unknown Can be brought by Ada', $this->main());
        // One member sits at the table: nothing is played alone.
        self::assertStringContainsString('For 1 player and', $this->open('/night/one/suggestions?table=first'));
        self::assertStringContainsString('No game suits.', $this->main());
        self::assertStringContainsString('For 2 players and', $this->open('/night/one/suggestions?table=first&players=2'));
        self::assertStringNotContainsString('Bob', $this->main());

        $this->as('hal');
        $this->open('/night/one/suggestions');
        self::assertStringContainsString('Saved.', $this->press('Propose to the vote'));
        self::assertSame(['azul'], $this->nights->get('one')->candidates);
        self::assertStringContainsString('Already in the vote', $this->open('/night/one/suggestions'));
    }

    public function testAHostWhoseNightEndsOnTimeReadsTwoLists(): void
    {
        $this->night(members: ['ada', 'bob']);
        $this->shelves()->games = ['ada' => ['chess', 'azul'], 'bob' => ['chess']];
        $this->as('hal');
        $this->open('/night/one/suggestions?players=2');
        self::assertSelectorNotExists('main h2');

        $this->client->submitForm('Show', ['fixed' => '1', 'reserved' => '15'], 'GET');
        $main = $this->main();
        self::assertStringContainsString('For 2 players and 165 minutes of play before the end, 15 minutes kept to set up and tidy up, among', $main);
        self::assertMatchesRegularExpression('/Games that end in time Azul · .* Games of unknown length .* Chess <b> · 2 to 2 players · length unknown Can be brought by Ada, Bob/', $main);
        self::assertSelectorExists('input[name="fixed"][checked]');
        self::assertInputValueSame('reserved', '15');

        // The night has started: what is left of it counts, not the whole of it.
        $this->at('2027-03-20 21:15');
        self::assertStringContainsString('Azul', $this->open('/night/one/suggestions?players=2&fixed=1'));
        self::assertStringContainsString('and 45 minutes of play before the end, among', $this->main());
        $main = $this->open('/night/one/suggestions?players=2&fixed=1&reserved=1');
        self::assertStringContainsString('No game is sure to end in time.', $main);
        self::assertStringNotContainsString('Azul ·', $main);
        self::assertStringContainsString('Chess <b> ·', $main);

        // A table counts the same minutes.
        self::assertStringContainsString('and 45 minutes of play', $this->open('/night/one/suggestions?table=first&fixed=1'));
        self::assertStringContainsString('and 45 minutes of play', $this->open('/night/one/suggestions?table=first&players=2&fixed=1'));

        $main = $this->open('/night/one/suggestions?players=2&fixed=1&reserved=45');
        self::assertStringContainsString('No time is left to play before the end.', $main);
        self::assertStringNotContainsString('Chess', $main);
        self::assertSelectorNotExists('main h2');
    }

    public function testAMemberWhoDoesNotRunTheNightIsNotAskedAboutItsEnd(): void
    {
        $this->night(members: ['ada']);
        $this->shelves()->games = ['ada' => ['chess']];
        $this->as('ada');
        $main = $this->open('/night/one/suggestions?players=2&fixed=1&reserved=15');

        self::assertStringContainsString('For 2 players and 180 minutes at most', $main);
        self::assertStringContainsString('Chess <b> ·', $main);
        self::assertSelectorNotExists('[name="fixed"], [name="reserved"], main h2');
    }

    public function testTheLibraryIsReadAsFarAsTheSuggestionsGo(): void
    {
        $this->night(members: ['ada']);
        $this->club()->library = array_map(static fn (int $number): string => 'game-'.$number, range(1, 600));
        $this->as('ada');
        $this->open('/night/one/suggestions');

        self::assertSame(500, $this->club()->read);
    }

    /**
     * Something that happens each time the version of a night is read again.
     */
    private function rival(callable $does): void
    {
        $counter = $this->service(QueryCounter::class);
        $counter->before = static function (string $sql) use ($counter, $does): void {
            if (str_starts_with($sql, 'SELECT seq, version')) {
                $before = $counter->before;
                $counter->before = null;
                $does();
                $counter->before = $before;
            }
        };
    }

    private function remove(): string
    {
        $this->open('/night/one/manage');

        return $this->press('Remove');
    }
}
