<?php

declare(strict_types=1);

namespace Tilttek\GameNightBundle\Tests\Functional;

use DateTimeImmutable;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\DomCrawler\Crawler;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Tilttek\GameCatalog\Catalog;
use Tilttek\GameCatalog\Details;
use Tilttek\GameNight\GameNights;
use Tilttek\GameNight\NightStatus;
use Tilttek\GameNight\Table;
use Tilttek\GameNightBundle\Infrastructure\Http\GamesController;
use Tilttek\GameNightBundle\Infrastructure\Http\NightsController;
use Tilttek\GameNightBundle\Infrastructure\Http\PlanningController;
use Tilttek\GameNightBundle\Infrastructure\Http\PlaysController;
use Tilttek\GameNightBundle\Infrastructure\Http\Screens;
use Tilttek\GameNightBundle\Infrastructure\Http\SignUpController;
use Tilttek\GameNightBundle\Infrastructure\Http\TablesController;
use Tilttek\GameNightBundle\Tests\Functional\App\Log;
use Tilttek\GameNightBundle\Tests\Functional\App\TestKernel;
use Tilttek\GameNightBundle\Tests\Unit\Fixture\Access;

#[CoversClass(GamesController::class)]
#[CoversClass(NightsController::class)]
#[CoversClass(PlanningController::class)]
#[CoversClass(PlaysController::class)]
#[CoversClass(Screens::class)]
#[CoversClass(SignUpController::class)]
#[CoversClass(TablesController::class)]
final class AccessTest extends ScreensTestCase
{
    private const array MEMBERS = ['ada', 'cleo', 'zed', 'hal', 'ivy', 'max'];

    /** A field for each button that needs one. */
    private const array FIELDS = ['guest' => '1', 'table' => 'first', 'game' => 'azul', 'member' => 'ada', 'confirm' => '1'];

    /**
     * @return iterable<string, array{string, list<int>}>
     */
    public static function pages(): iterable
    {
        // `ada` holds a place, `cleo` waits, `zed` is not signed up, `hal` hosts, `ivy` hosts others, `max` manages.
        yield 'the lists' => ['/upcoming', [200, 200, 200, 200, 200, 200]];
        yield 'mine' => ['/mine', [200, 200, 200, 200, 200, 200]];
        yield 'hosted' => ['/hosted', [200, 200, 200, 200, 200, 200]];
        yield 'plan' => ['/plan', [403, 403, 403, 200, 200, 200]];
        yield 'a night' => ['/night/one', [200, 200, 200, 200, 200, 200]];
        yield 'a draft' => ['/night/draft', [404, 404, 404, 200, 404, 200]];
        yield 'no night' => ['/night/gone', [404, 404, 404, 404, 404, 404]];
        yield 'suggestions' => ['/night/one/suggestions', [200, 404, 404, 200, 404, 200]];
        yield 'suggestions of a draft' => ['/night/draft/suggestions', [404, 404, 404, 200, 404, 200]];
        yield 'suggestions, cancelled' => ['/night/off/suggestions', [404, 404, 404, 404, 404, 404]];
        yield 'suggestions, no table' => ['/night/one/suggestions?table=gone', [404, 404, 404, 404, 404, 404]];
        yield 'run' => ['/night/one/manage', [404, 404, 404, 200, 404, 200]];
        yield 'run a draft' => ['/night/draft/manage', [404, 404, 404, 200, 404, 200]];
        yield 'again' => ['/night/one/again', [403, 403, 403, 200, 404, 200]];
        yield 'a new table' => ['/night/one/tables/add', [404, 404, 404, 200, 404, 200]];
        yield 'a new table, hidden game' => ['/night/one/tables/add?game=old', [404, 404, 404, 404, 404, 404]];
        yield 'a table' => ['/night/one/table/first', [404, 404, 404, 200, 404, 200]];
        yield 'a table, hidden game' => ['/night/one/table/first?game=old', [404, 404, 404, 404, 404, 404]];
        yield 'the table of another night' => ['/night/one/table/theirs', [404, 404, 404, 404, 404, 404]];
        yield 'the games' => ['/night/one/games?q=azul', [404, 404, 404, 200, 404, 200]];
        yield 'the games, no table' => ['/night/one/games?table=theirs', [404, 404, 404, 404, 404, 404]];
        yield 'a game played too early' => ['/night/one/played/azul', [404, 404, 404, 404, 404, 404]];
        yield 'no game' => ['/night/started/played/gone', [404, 404, 404, 404, 404, 404]];
        yield 'a game played' => ['/night/started/played/azul', [404, 404, 404, 200, 404, 200]];
        yield 'a game played, cancelled' => ['/night/off/played/azul', [404, 404, 404, 404, 404, 404]];
        yield 'a game played at no table' => ['/night/bare/played/azul', [404, 404, 404, 404, 404, 404]];
    }

    /**
     * @param list<int> $answers
     */
    #[DataProvider('pages')]
    public function testWhoReadsEachPage(string $path, array $answers): void
    {
        $this->nights();
        self::assertSame($answers, array_map(function (string $member) use ($path): int {
            $this->as($member);

            return $this->answer($path);
        }, self::MEMBERS));

        $this->as(null);
        self::assertSame(403, $this->answer($path));
    }

    /**
     * @return iterable<string, array{string, list<int|string>}>
     */
    public static function buttons(): iterable
    {
        yield 'sign up' => ['one/sign-up', ['refused', 'refused', 'saved', 'saved', 'saved', 'saved']];
        yield 'sign up to a draft' => ['draft/sign-up', [404, 404, 404, 'refused', 404, 'refused']];
        yield 'withdraw' => ['one/withdraw', ['saved', 'saved', 'refused', 'refused', 'refused', 'refused']];
        yield 'sit' => ['one/sit', ['saved', 'refused', 'refused', 'refused', 'refused', 'refused']];
        yield 'vote' => ['one/vote', ['saved', 'saved', 'refused', 'refused', 'refused', 'refused']];
        yield 'unvote' => ['one/unvote', ['saved', 'saved', 'saved', 'saved', 'saved', 'saved']];
        yield 'publish' => ['draft/publish', [404, 404, 404, 'saved', 404, 'refused']];
        yield 'cancel' => ['one/cancel', [404, 404, 404, 'saved', 404, 'refused']];
        yield 'delete' => ['draft/delete', [404, 404, 404, 'saved', 404, 404]];
        yield 'remove a table' => ['draft/table/first/remove', [404, 404, 404, 'saved', 404, 'refused']];
        yield 'remove the table of another' => ['one/table/theirs/remove', [404, 404, 404, 'refused', 404, 'refused']];
        yield 'seat' => ['one/seat', [404, 404, 404, 'saved', 404, 'saved']];
        yield 'withdraw another' => ['one/unregister', [404, 404, 404, 'saved', 404, 'refused']];
        yield 'propose' => ['one/propose', [404, 404, 404, 'saved', 404, 'saved']];
        yield 'drop' => ['one/drop', [404, 404, 404, 'saved', 404, 'saved']];
    }

    /**
     * @param list<int|string> $answers
     */
    #[DataProvider('buttons')]
    public function testWhoPressesEachButton(string $path, array $answers): void
    {
        $this->nights();
        $token = $this->token();

        foreach ([[], ['_token' => 'forged'], ['_token' => '']] as $sent) {
            $this->as('hal');
            $before = $this->connection()->fetchFirstColumn('SELECT version FROM tilttek_game_night_night ORDER BY seq');
            $this->client->request('POST', '/nights/night/'.$path, $sent + self::FIELDS);
            self::assertResponseStatusCodeSame(403);
            self::assertSame($before, $this->connection()->fetchFirstColumn('SELECT version FROM tilttek_game_night_night ORDER BY seq'));
        }

        self::assertSame($answers, array_map(function (string $member) use ($path, $token): int|string {
            $this->as($member);
            $this->client->request('POST', '/nights/night/'.$path, ['_token' => $token] + self::FIELDS);
            $response = $this->client->getResponse();

            if (!$response->isRedirection()) {
                return $response->getStatusCode();
            }

            self::assertStringContainsString('no-store', (string) $response->headers->get('Cache-Control'));

            return explode('=', (string) parse_url((string) $response->headers->get('Location'), \PHP_URL_QUERY))[0];
        }, self::MEMBERS));

        $this->as(null);
        $this->client->request('POST', '/nights/night/'.$path, ['_token' => $token] + self::FIELDS);
        self::assertResponseStatusCodeSame(403);
    }

    public function testAButtonWithoutItsBoxTickedIsForAMember(): void
    {
        $this->night();

        foreach (['cancel', 'delete'] as $act) {
            $this->as(null);
            self::assertSame(403, $this->answer('/night/one/'.$act, 'POST'));
            $this->as('zed');
            $this->client->request('POST', '/nights/night/one/'.$act);
            self::assertResponseRedirects('/nights/night/one/manage?refused=unconfirmed', 303);
        }

        self::assertSame(NightStatus::Published, $this->nights->get('one')->status);
    }

    /**
     * A draft is not told apart from a night that does not exist.
     */
    public function testAnUnknownNightAndADraftAnswerTheSame(): void
    {
        $this->nights();
        $this->listener()->events = [];
        $this->as('zed');

        foreach (['', '/manage', '/games', '/tables/add', '/table/first', '/played/azul', '/suggestions'] as $page) {
            foreach (['draft', 'gone'] as $night) {
                self::assertSame(404, $this->answer('/night/'.$night.$page));
            }
        }

        self::assertSame(array_fill(0, 14, 'No such night.'), array_map(static fn (object $event): ?string => $event instanceof ExceptionEvent ? $event->getThrowable()->getMessage() : null, $this->listener()->events));
    }

    /**
     * Neither who comes, nor who owns a game, nor who voted for what.
     */
    public function testTheNamesAreForThoseWhoHoldAPlace(): void
    {
        $this->nights();
        $this->nights->vote('one', 'ada', 'azul');
        [$this->club()->library, $this->shelves()->games] = [[], ['ada' => ['azul'], 'bob' => ['azul']]];

        foreach (['zed', 'cleo'] as $viewer) {
            $this->as($viewer);

            foreach (['/upcoming', '/mine', '/night/one'] as $path) {
                $this->open($path);
                self::assertDoesNotMatchRegularExpression('/Ada|Bob|Cléo|"(ada|bob)"/', (string) $this->client->getResponse()->getContent(), $viewer.' '.$path);
            }
        }

        // One who comes reads the names, never the ballots.
        $this->as('bob');
        self::assertStringContainsString('Ada', $this->open('/night/one'));
        self::assertStringNotContainsString('Your vote', $this->main());
        self::assertStringNotContainsString('Ada', $this->client->getCrawler()->filter('section[aria-labelledby="tilttek-game-night-vote"]')->text());
    }

    public function testAHostDoesNotChooseAnother(): void
    {
        $this->as('hal');
        $this->open('/plan');
        self::assertSelectorNotExists('[name="plan[host]"]');
        $fields = ['startsAt' => '2027-03-20T19:00', 'endsAt' => '2027-03-20T22:00', 'venue' => 'club', '_token' => $this->client->getCrawler()->filter('[name="plan[_token]"]')->attr('value')];
        $this->client->request('POST', '/nights/plan', ['plan' => ['host' => 'ivy'] + $fields]);
        self::assertResponseStatusCodeSame(422);
        self::assertSame([], $this->connection()->fetchFirstColumn('SELECT id FROM tilttek_game_night_night'));

        $this->as('max');
        $this->open('/plan');
        self::assertSame(['You', 'Hal', 'Ivy'], $this->client->getCrawler()->filter('[name="plan[host]"] option')->each(static fn (Crawler $option): string => $option->text()));
        self::assertStringContainsString('hosted by Ivy', $this->press('Save the draft', ['plan[startsAt]' => '2027-03-20T19:00', 'plan[endsAt]' => '2027-03-20T22:00', 'plan[venue]' => 'cafe', 'plan[host]' => 'ivy']));
        // `ivy` runs it; `hal` does not know of it.
        $this->as('ivy');
        self::assertStringContainsString('The café', $this->open('/hosted'));
        $this->as('hal');
        self::assertStringContainsString('You have no night to run.', $this->open('/hosted'));
    }

    public function testEveryFormHasItsToken(): void
    {
        $this->nights();
        $this->as('hal');

        foreach (['/plan' => ['plan', ['startsAt' => '2027-03-20T19:00', 'endsAt' => '2027-03-20T22:00', 'venue' => 'club']], '/night/one/again' => ['plan', ['startsAt' => '2027-03-20T19:00', 'endsAt' => '2027-03-20T22:00', 'venue' => 'club']], '/night/one/tables/add' => ['table', ['seats' => '4']], '/night/one/table/first' => ['table', ['seats' => '9']], '/night/started/played/azul' => ['played', ['table' => 'first', 'players' => ['ada'], 'guests' => '0']]] as $path => [$name, $fields]) {
            foreach ([[], ['_token' => 'forged']] as $token) {
                $this->client->request('POST', '/nights'.$path, [$name => $fields + $token]);
                self::assertResponseStatusCodeSame(422, $path);
                self::assertStringContainsString('The CSRF token is invalid.', $this->main());
            }
        }

        self::assertSame([], $this->club()->played);
    }

    public function testWhatIsSentByHandIsRefused(): void
    {
        $this->nights();
        $token = $this->token();
        $this->as('hal');

        foreach (['/upcoming?page[]=2', '/night/one/games?q[]=a', '/night/one/games?table[]=first', '/night/one/suggestions?table[]=first', '/night/one/suggestions?players[]=2', '/night/one/suggestions?fixed[]=1', '/night/one/suggestions?reserved[]=5', '/night/one/tables/add?game[]=azul', '/night/one?refused[]=x'] as $path) {
            self::assertSame(400, $this->answer($path), $path);
        }

        foreach (['sign-up' => 'guest', 'sit' => 'table', 'vote' => 'game', 'propose' => 'game', 'drop' => 'game', 'seat' => 'member', 'unregister' => 'member', 'cancel' => 'confirm', 'delete' => 'confirm'] as $act => $field) {
            $this->client->request('POST', '/nights/night/one/'.$act, [$field => ['x'], '_token' => $token, 'confirm' => 'confirm' === $field ? ['1'] : '1']);
            self::assertResponseStatusCodeSame(400, $act);
        }

        foreach (['sit' => 'table', 'vote' => 'game', 'propose' => 'game', 'drop' => 'game', 'seat' => 'member', 'unregister' => 'member'] as $act => $field) {
            foreach (["\xFF\xFE", "a\0", str_repeat('a', 200), 'a b'] as $value) {
                $this->client->request('POST', '/nights/night/one/'.$act, [$field => $value, '_token' => $token]);
                self::assertResponseStatusCodeSame(303, $act);
            }
        }

        foreach (['0' => 4, '99' => 30, 'abc' => 4, '-2' => 4, '100' => 4, '30' => 30, '1' => 1, '2%0A' => 4] as $sent => $players) {
            self::assertStringContainsString('For '.$players.' player', $this->open('/night/one/suggestions?players='.$sent), (string) $sent);
        }

        self::assertStringContainsString('No game matches', $this->open('/night/one/games?q=%FF%FE'));
        $this->open('/night/one/games?q='.str_repeat('a', 300));
        self::assertSame(200, \strlen((string) $this->client->getCrawler()->filter('input[name="q"]')->attr('value')));
        self::assertSame(404, $this->answer('/night/1one'));
        self::assertSame(404, $this->answer('/night/'.str_repeat('a', 129)));
        self::assertSame(200, $this->answer('/upcoming?page=0'));
        self::assertSame(405, $this->answer('/night/one/sign-up'));
        $this->client->request('POST', '/nights/plan', ['plan' => 'x']);
        self::assertResponseStatusCodeSame(422);
    }

    public function testTheNamesOfTheApplicationAreText(): void
    {
        $script = '<script>alert(1)</script>';
        $this->members()->names = ['ada' => $script, 'hal' => $script, 'cleo' => $script];
        $this->members()->hosts = ['hal' => $script, 'ivy' => $script];
        $this->catalog->add('script', new Details($script));
        $this->nights();
        $this->nights->addTable('one', new Table('second', 2, 'script', 'ada'));
        $this->nights->propose('one', ['script']);
        [$this->club()->library, $this->shelves()->games] = [['azul'], ['ada' => ['azul']]];
        $this->as('max');

        foreach (['/upcoming', '/hosted', '/plan', '/night/one', '/night/one/manage', '/night/one/again', '/night/one/suggestions', '/night/one/games?q=script', '/night/one/games?q=%3Cscript%3E', '/night/one/tables/add?game=script', '/night/one/table/second', '/night/started/played/script'] as $path) {
            $this->open($path);
            self::assertStringNotContainsString('<script', (string) $this->client->getResponse()->getContent(), $path);
        }
    }

    public function testNoPageNeedsAnInlineStyleOrScriptAndEachFieldHasItsLabel(): void
    {
        $this->nights();
        [$this->club()->library, $this->shelves()->games] = [['azul', 'chess'], ['ada' => ['azul']]];

        foreach (['en', 'fr'] as $locale) {
            $this->client->setServerParameter('HTTP_ACCEPT_LANGUAGE', $locale);
            $titles = [];

            foreach ([
                'ada' => ['/upcoming', '/mine', '/night/one', '/night/one/suggestions?table=first'],
                'hal' => ['/hosted', '/plan', '/night/one/manage?saved=1', '/night/draft/manage', '/night/off/manage', '/night/started/manage', '/night/one/again', '/night/one/suggestions?players=2', '/night/one/suggestions?players=2&fixed=1&reserved=15', '/night/one/games?q=azul', '/night/one/games?q=azul&table=first', '/night/one/tables/add?game=azul', '/night/one/table/first', '/night/started/played/azul'],
                'max' => ['/plan'],
            ] as $viewer => $paths) {
                $this->as($viewer);

                foreach ($paths as $path) {
                    $crawler = $this->client->request('GET', '/nights'.$path);
                    self::assertResponseIsSuccessful($path);
                    self::assertSame($locale, $crawler->filter('html')->attr('lang'));
                    self::assertCount(0, $crawler->filterXPath('//*[self::script or self::style or @style or @*[starts-with(name(), "on")]]'), $path);
                    self::assertSame($crawler->filter('h1')->text(), $crawler->filter('title')->text(), $path);
                    $titles[$path] = $crawler->filter('title')->text();
                    $ids = $this->values($crawler, '[id]', 'id');
                    self::assertSame($ids, array_unique($ids), $path);

                    foreach (['aria-describedby', 'aria-labelledby'] as $attribute) {
                        foreach ($this->values($crawler, '['.$attribute.']', $attribute) as $names) {
                            self::assertSame([], array_diff(explode(' ', $names), $ids), $path);
                        }
                    }

                    self::assertSame([], array_diff($this->values($crawler, 'main input:not([type="hidden"]), main select', 'id'), $this->values($crawler, 'main label', 'for')), $path);
                    self::assertStringContainsString('no-store', (string) $this->client->getResponse()->headers->get('Cache-Control'));
                    self::assertStringContainsString('private', (string) $this->client->getResponse()->headers->get('Cache-Control'));
                }
            }

            self::assertNotContains('', $titles);
        }

        // As written in the French texts, not the keys nor the English.
        self::assertStringContainsString('Table 1', $this->open('/night/one/manage'));
        self::assertStringNotContainsString('seats', $this->main());
        self::assertSame([], $this->service(Log::class, 'logger')->lines);
    }

    public function testAnErrorIsTiedToItsField(): void
    {
        $this->as('hal');
        $this->open('/plan?saved=1');
        $crawler = $this->client->submitForm('Save the draft', ['plan[startsAt]' => '2027-03-01T19:00', 'plan[endsAt]' => '2027-03-01T18:00', 'plan[venue]' => 'club']);
        self::assertResponseStatusCodeSame(422);
        self::assertStringNotContainsString('Saved.', $this->main());

        foreach (['plan[startsAt]' => 'future', 'plan[endsAt]' => '24 hours'] as $name => $message) {
            $field = $crawler->filter('[name="'.$name.'"]');
            self::assertSame('true', $field->attr('aria-invalid'), $name);
            self::assertStringContainsString($message, implode(' ', array_map(static fn (string $id): string => $crawler->filter('#'.$id)->text(), explode(' ', (string) $field->attr('aria-describedby')))));
        }
    }

    public function testAPageWithoutAPlayLogOffersNone(): void
    {
        self::ensureKernelShutdown();
        $kernel = new TestKernel(bundle: ['play_journal' => null, 'layout' => 'untitled.html.twig']);
        $kernel->boot();

        $manager = $kernel->getContainer()->get('doctrine.orm.default_entity_manager');
        self::assertInstanceOf(EntityManagerInterface::class, $manager);
        new SchemaTool($manager)->createSchema($manager->getMetadataFactory()->getAllMetadata());
        $access = $kernel->getContainer()->get(Access::class);
        self::assertInstanceOf(Access::class, $access);
        [$access->member, $access->planners] = ['hal', ['hal']];
        $catalog = $kernel->getContainer()->get(Catalog::class);
        $nights = $kernel->getContainer()->get(GameNights::class);
        self::assertInstanceOf(Catalog::class, $catalog);
        self::assertInstanceOf(GameNights::class, $nights);
        $catalog->add('azul', new Details('Azul'));
        $nights->plan('one', new DateTimeImmutable('2027-03-20 19:00'), new DateTimeImmutable('2027-03-20 22:00'), 'club', 'hal', [new Table('first', 4, 'azul')]);
        $nights->publish('one');
        $this->at('2027-03-20 20:00');

        foreach (['/night/one/manage' => 200, '/night/one/games?q=azul' => 200, '/night/one/played/azul' => 404] as $path => $status) {
            $response = $kernel->handle(Request::create('/nights'.$path));
            self::assertSame($status, $response->getStatusCode(), $path);
            if (200 === $status) {
                self::assertStringNotContainsString('log', strip_tags((string) $response->getContent()), $path);
            }
        }

        $kernel->shutdown();
    }

    public function testTheStyleSheetIsForEverybody(): void
    {
        $this->client->request('GET', '/nights/_assets/game-night.css');

        self::assertResponseIsSuccessful();
        self::assertResponseHeaderSame('Content-Type', 'text/css; charset=UTF-8');
        self::assertResponseHeaderSame('X-Content-Type-Options', 'nosniff');
        self::assertResponseHeaderSame('Cache-Control', 'max-age=86400, public');
        self::assertStringContainsString('min-block-size: 24px', (string) $this->client->getResponse()->getContent());
    }

    /**
     * A night to come with two games to the vote, a draft, one cancelled, one that has started, one without a table there,
     * and one of `ivy`.
     */
    private function nights(): void
    {
        $this->at('2027-03-10 12:00');
        $this->night('started', ['ada', 'bob+'], at: '2027-03-15 12:00');
        $this->night(members: ['ada', 'bob'], seats: 2);
        $this->nights->addTable('one', new Table('spare', 1));
        $this->nights->register('one', 'dan');
        $this->nights->register('one', 'cleo');
        $this->nights->propose('one', ['azul', 'chess']);
        $this->night('draft', at: '2027-03-21 19:00', published: false);
        $this->night('off', ['ada'], at: '2027-03-15 12:30');
        $this->nights->cancel('off');
        $this->night('bare', at: '2027-03-15 12:45');
        $this->nights->removeTable('bare', 'first');
        $this->nights->plan('other', new DateTimeImmutable('2027-03-22 19:00'), new DateTimeImmutable('2027-03-22 20:00'), 'cafe', 'ivy', [new Table('theirs', 4)]);
        $this->at('2027-03-15 13:00');
    }
}
