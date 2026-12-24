<?php

declare(strict_types=1);

namespace Tilttek\TableSafetyBundle\Tests\Functional;

use DateTimeImmutable;
use Doctrine\DBAL\Connection;
use Override;
use Phil\DevTools\Testing\QueryBudget;
use Phil\Resource\ResourceReference;
use PHPUnit\Framework\Attributes\CoversClass;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\Clock\MockClock;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DomCrawler\Crawler;
use Symfony\Component\DomCrawler\Field\ChoiceFormField;
use Symfony\Component\DomCrawler\Form;
use Symfony\Component\EventDispatcher\EventDispatcher;
use Symfony\Component\Mercure\HubInterface;
use Tilttek\TableSafety\Boundary;
use Tilttek\TableSafety\ConsentChecklist;
use Tilttek\TableSafety\ConsentLevel;
use Tilttek\TableSafety\Feedback\StarsAndWishes;
use Tilttek\TableSafety\LinesAndVeils;
use Tilttek\TableSafety\SafetyTool;
use Tilttek\TableSafety\SessionZero\Question;
use Tilttek\TableSafety\SessionZero\QuestionKind;
use Tilttek\TableSafety\SessionZero\Template;
use Tilttek\TableSafety\Signal\Audience;
use Tilttek\TableSafety\Signal\Signal;
use Tilttek\TableSafety\Signal\SignalKind;
use Tilttek\TableSafety\TableSafety;
use Tilttek\TableSafety\TableSettings;
use Tilttek\TableSafetyBundle\Infrastructure\DependencyInjection\KitSubdirectoryPass;
use Tilttek\TableSafetyBundle\Infrastructure\DependencyInjection\TableSafetyServices;
use Tilttek\TableSafetyBundle\Infrastructure\Http\AnswersController;
use Tilttek\TableSafetyBundle\Infrastructure\Http\CardsController;
use Tilttek\TableSafetyBundle\Infrastructure\Http\GameMasterController;
use Tilttek\TableSafetyBundle\Infrastructure\Http\Screens;
use Tilttek\TableSafetyBundle\Infrastructure\Http\TableController;
use Tilttek\TableSafetyBundle\Infrastructure\Http\Views;
use Tilttek\TableSafetyBundle\Infrastructure\Twig\KitComponents;
use Tilttek\TableSafetyBundle\Infrastructure\Twig\TableSafetyExtension;
use Tilttek\TableSafetyBundle\Tests\Functional\App\TestKernel;
use Tilttek\TableSafetyBundle\Tests\Unit\Fixture\RecordingHub;
use Tilttek\TableSafetyBundle\Tests\Unit\Fixture\Tables;
use Tilttek\TableSafetyBundle\Tests\Unit\Infrastructure\Database;
use Tilttek\TableSafetyBundle\TilttekTableSafetyBundle;
use Twig\Environment;

/**
 * The bundle in an application: a participant opens the table, raises signals with and without JavaScript, answers
 * their lines and veils, checklist, session zero and stars and wishes; the game master sees every signal, marks one as
 * seen, reads what the table agreed and changes its settings — all through the screens, built of the PHIL UX kit.
 */
#[CoversClass(TilttekTableSafetyBundle::class)]
#[CoversClass(TableSafetyServices::class)]
#[CoversClass(KitSubdirectoryPass::class)]
#[CoversClass(KitComponents::class)]
#[CoversClass(TableSafetyExtension::class)]
#[CoversClass(Screens::class)]
#[CoversClass(Views::class)]
#[CoversClass(TableController::class)]
#[CoversClass(AnswersController::class)]
#[CoversClass(GameMasterController::class)]
#[CoversClass(CardsController::class)]
final class TableSafetyBundleTest extends WebTestCase
{
    use QueryBudget;

    private KernelBrowser $client;

    private Tables $tables;

    #[Override]
    protected static function getKernelClass(): string
    {
        return TestKernel::class;
    }

    #[Override]
    protected function setUp(): void
    {
        if (!ContainerBuilder::willBeAvailable('symfony/event-dispatcher', EventDispatcher::class, ['symfony/dependency-injection'])) {
            self::markTestSkipped('The event dispatcher is installed for development only: no kernel can boot.');
        }

        if (null === TestKernel::kit()) {
            self::markTestSkipped('The PHIL UX kit is not installed: the screens have no recipes to draw with.');
        }

        $this->client = self::createClient();
        $this->client->disableReboot();

        $connection = self::getContainer()->get('doctrine.dbal.default_connection');
        self::assertInstanceOf(Connection::class, $connection);
        Database::create($connection);
        $tables = self::getContainer()->get(Tables::class);
        self::assertInstanceOf(Tables::class, $tables);
        $this->tables = $tables;
    }

    public function testOnlyAParticipantOpensTheTable(): void
    {
        $this->tables->participant = null;
        $this->client->request('GET', '/table-safety/table:7');
        self::assertResponseStatusCodeSame(403);

        $this->client->request('GET', '/table-safety/table:7/game-master');
        self::assertResponseStatusCodeSame(403);

        $this->client->request('GET', '/table-safety/nope');
        self::assertResponseStatusCodeSame(404);

        $this->tables->participant = 'member:ana';
        $this->client->request('GET', '/table-safety/table:8');
        self::assertResponseStatusCodeSame(403);

        $this->client->request('GET', '/table-safety/table:7/game-master');
        self::assertResponseStatusCodeSame(403);
    }

    public function testASignalIsRaisedWithoutJavaScript(): void
    {
        $crawler = $this->client->request('GET', '/table-safety/table:7');

        self::assertResponseIsSuccessful();
        self::assertStringContainsString('no-store', (string) $this->client->getResponse()->headers->get('Cache-Control'));
        self::assertSelectorTextContains('h1', 'Table safety');
        self::assertSelectorExists('section[data-controller="tilttek--table-safety--signals"][data-tilttek--table-safety--signals-hub-value="https://hub.test/.well-known/mercure?match=urn%3Atilttek%3Atable-safety%3Atable%253A7%2F5981712"][data-tilttek--table-safety--signals-feed-url-value="/table-safety/table:7/signals"][data-tilttek--table-safety--signals-renew-url-value="/table-safety/table:7/subscription"][data-tilttek--table-safety--signals-renew-in-value="300"][data-tilttek--table-safety--signals-poll-in-value="0"]');
        self::assertSelectorExists('p[role="status"][aria-live="polite"]');
        self::assertSelectorTextContains('section[data-controller] p[data-tilttek--table-safety--signals-target="empty"]', 'No signal yet.');
        self::assertSelectorExists('button.isDanger[type="submit"][aria-describedby="tilttek-table-safety-help-x-card"]');
        self::assertSelectorNotExists('input[name="kind"][value="check-in"]');
        self::assertSelectorNotExists('input[name="kind"][value="all-good"]');
        self::assertSelectorTextContains('.tilttek-table-safety__agreement', 'Not enough answers yet');

        $form = $crawler->filter('form[data-tilttek-table-safety-signal]')->first()->form();
        $this->client->submit($form);

        self::assertResponseRedirects('/table-safety/table:7', 303);
        $this->assertVariesOnAccept();
        $hub = self::getContainer()->get(HubInterface::class);
        self::assertInstanceOf(RecordingHub::class, $hub);
        self::assertCount(1, $hub->updates);
        self::assertSame(['urn:tilttek:table-safety:table%3A7/5981712'], $hub->updates[0]->getTopics());
        self::assertStringContainsString('"raised_by":null', $hub->updates[0]->getData());

        $this->client->followRedirect();
        self::assertSelectorTextContains('.tilttek-table-safety__signal-list li strong', 'X-card');
        self::assertSelectorNotExists('.tilttek-table-safety__signal-list form');
    }

    public function testASignalIsRaisedFromAScript(): void
    {
        $token = $this->token();

        $this->client->request('POST', '/table-safety/table:7/signals', ['_token' => $token, 'kind' => 'open-door'], server: ['HTTP_ACCEPT' => 'application/json']);
        self::assertResponseStatusCodeSame(201);
        $this->assertVariesOnAccept();
        $body = $this->json();
        self::assertIsArray($body['signal']);
        self::assertSame('open-door', $body['signal']['kind']);
        self::assertSame('game-master', $body['signal']['audience']);
        self::assertNull($body['signal']['raised_by']);

        $this->client->request('GET', '/table-safety/table:7/signals');
        self::assertSame(['signals' => []], $this->json());

        $this->client->request('GET', '/table-safety/table:7/signals?game-master=1');
        self::assertSame(['signals' => []], $this->json());

        $this->tables->gameMaster = true;
        $this->client->request('GET', '/table-safety/table:7/signals');
        self::assertSame(['signals' => []], $this->json());
        $this->client->request('GET', '/table-safety/table:7/signals?game-master=1');
        $body = $this->json();
        self::assertIsArray($body['signals']);
        self::assertCount(1, $body['signals']);
        $this->client->request('GET', '/table-safety/table:7/signals?game-master=1&after=2026-11-12T20:00:00%2B00:00');
        self::assertSame(['signals' => []], $this->json());
        $this->client->request('GET', '/table-safety/table:7/signals?after=never');
        self::assertResponseStatusCodeSame(400);
    }

    public function testASignalIsRefused(): void
    {
        $token = $this->token();

        $this->client->request('POST', '/table-safety/table:7/signals', ['_token' => 'forged', 'kind' => 'x-card']);
        self::assertResponseStatusCodeSame(403);

        $this->client->request('POST', '/table-safety/table:7/signals', ['_token' => $token, 'kind' => 'safe-word']);
        self::assertResponseStatusCodeSame(400);

        $this->client->request('POST', '/table-safety/table:7/signals', ['_token' => $token, 'kind' => 'check-in']);
        self::assertResponseStatusCodeSame(403);

        $this->safety()->configure(ResourceReference::of('table', '7'), TableSettings::defaults()->withTools([]));
        $this->client->request('POST', '/table-safety/table:7/signals', ['_token' => $token, 'kind' => 'x-card']);
        self::assertResponseStatusCodeSame(400);

        $this->client->request('GET', '/table-safety/table:7/session-zero');
        self::assertResponseStatusCodeSame(404);
        $this->client->request('GET', '/table-safety/table:7/feedback/s1');
        self::assertResponseStatusCodeSame(404);
        $this->client->request('GET', '/table-safety/table:7/answers');
        self::assertResponseIsSuccessful();
        self::assertSelectorNotExists('form');
    }

    public function testAParticipantAnswersAndTheGameMasterSeesTheAgreement(): void
    {
        $crawler = $this->client->request('GET', '/table-safety/table:7/answers');
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('main', 'Your answers are seen by nobody.');

        $form = $crawler->filter('form[name="lines_and_veils"]')->form();
        $form['lines_and_veils[violence][gore]'] = 'line';
        $form['lines_and_veils[phobias][spiders]'] = 'veil';
        $this->client->submit($form);
        self::assertResponseRedirects('/table-safety/table:7/answers?saved=1', 303);

        $crawler = $this->client->followRedirect();
        self::assertSelectorTextContains('[data-slot="alert"]:not([role])', 'Saved.');
        $this->assertSame('line', $crawler->filter('input[name="lines_and_veils[violence][gore]"][checked]')->attr('value'));
        $form = $crawler->filter('form[name="consent"]')->form();
        $form['consent[violence][torture]'] = 'red';
        $this->client->submit($form);
        self::assertResponseRedirects('/table-safety/table:7/answers?saved=1', 303);

        $crawler = $this->client->request('GET', '/table-safety/table:7/session-zero');
        self::assertSelectorTextContains('.tilttek-table-safety__safety-help', 'Keep what must stay out of the game for your lines and veils and your consent checklist: the game master sees them from your first answer');
        self::assertSelectorExists('.tilttek-table-safety__safety-help a[href="/table-safety/table:7/answers"]');
        $form = $crawler->filter('form[name="session_zero"]')->form();
        $form['session_zero[tone]'] = 'dark';
        $form['session_zero[comfort]'] = 'Breaks';
        $this->client->submit($form);
        self::assertResponseRedirects('/table-safety/table:7/session-zero?saved=1', 303);

        $crawler = $this->client->request('GET', '/table-safety/table:7/feedback/s1');
        self::assertSelectorTextContains('h1', 'Stars and wishes: s1');
        $form = $crawler->filter('form[name="stars_and_wishes"]')->form();
        $form['stars_and_wishes[stars]'] = "The heist\nThe bard";
        $form['stars_and_wishes[wishes]'] = 'More downtime';
        $this->client->submit($form);
        self::assertResponseRedirects('/table-safety/table:7/feedback/s1?saved=1', 303);

        // A player sees the themes only in whole groups of 3 participants.
        $crawler = $this->client->request('GET', '/table-safety/table:7');
        self::assertSelectorTextContains('.tilttek-table-safety__agreement', 'Not enough answers yet: the themes are shown in groups of 3 participants');
        self::assertStringNotContainsString('Gore', $crawler->filter('.tilttek-table-safety__agreement')->text());
        self::assertStringNotContainsString('member:ana', (string) $this->client->getResponse()->getContent());

        // The game master sees the protective list from the first answer, without its author.
        $this->tables->gameMaster = true;
        $this->client->request('GET', '/table-safety/table:7');
        self::assertSelectorTextContains('.tilttek-table-safety__agreement', 'Every answer counts here from the first one, without saying who gave it. The players see these themes in groups of 3 participants.');
        self::assertSelectorTextContains('.tilttek-table-safety__agreement', 'Gore');
        self::assertSelectorTextContains('.tilttek-table-safety__agreement', 'Spiders');
        self::assertSelectorTextContains('.tilttek-table-safety__agreement', 'Torture');
        self::assertStringNotContainsString('member:ana', (string) $this->client->getResponse()->getContent());

        $this->client->request('GET', '/table-safety/table:7/game-master?session=s1');
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('.tilttek-table-safety__agreement', 'Every answer counts here from the first one');
        self::assertSelectorTextContains('.tilttek-table-safety__agreement', 'Gore');
        $html = (string) $this->client->getResponse()->getContent();
        self::assertStringContainsString('What tone do you want for the game?', $html);
        self::assertStringContainsString('Dark: 0', $html);
        self::assertStringNotContainsString('Breaks', $html);
        self::assertStringContainsString('Not enough answers yet: the stars and wishes are shown in groups of 3 participants', $html);
        self::assertStringNotContainsString('The bard', $html);
        self::assertStringContainsString('No check-in asked yet.', $html);
        self::assertStringNotContainsString('member:ana', $html);

        $safety = self::getContainer()->get(TableSafety::class);
        self::assertInstanceOf(TableSafety::class, $safety);
        $safety->giveFeedback(ResourceReference::of('table', '7'), 's1', ResourceReference::of('member', 'bo'), new StarsAndWishes(['Zeppelins']), new DateTimeImmutable());
        $safety->giveFeedback(ResourceReference::of('table', '7'), 's1', ResourceReference::of('member', 'cy'), new StarsAndWishes([], ['A map']), new DateTimeImmutable());
        $safety->answerSessionZero(ResourceReference::of('table', '7'), ResourceReference::of('member', 'bo'), ['tone' => 'dark'], new DateTimeImmutable('2026-11-12 20:01:00 UTC'));
        $safety->answerConsent(ResourceReference::of('table', '7'), ResourceReference::of('member', 'bo'), ConsentChecklist::none()->with('spiders', ConsentLevel::Yellow), new DateTimeImmutable('2026-11-12 20:01:00 UTC'));
        $safety->answerLinesAndVeils(ResourceReference::of('table', '7'), ResourceReference::of('member', 'cy'), LinesAndVeils::none()->with('gore', Boundary::Veil), new DateTimeImmutable('2026-11-12 20:02:00 UTC'));
        $safety->answerSessionZero(ResourceReference::of('table', '7'), ResourceReference::of('member', 'cy'), ['tone' => 'light'], new DateTimeImmutable('2026-11-12 20:02:00 UTC'));

        $this->tables->gameMaster = false;
        $this->client->request('GET', '/table-safety/table:7');
        self::assertSelectorTextContains('.tilttek-table-safety__agreement', '3 participants answered.');
        self::assertSelectorTextContains('.tilttek-table-safety__agreement', 'Gore');
        $this->tables->gameMaster = true;

        $this->client->request('GET', '/table-safety/table:7/game-master?session=s1');
        $html = (string) $this->client->getResponse()->getContent();
        self::assertStringContainsString('3 participants answered.', $html);
        self::assertStringContainsString('Dark: 2', $html);
        self::assertStringContainsString('Breaks', $html);
        self::assertStringContainsString('The bard', $html);
        self::assertStringContainsString('More downtime', $html);
        self::assertStringContainsString('Zeppelins', $html);
        self::assertStringNotContainsString('Not enough answers', $html);
    }

    public function testAnInvalidAnswerIsShownAgain(): void
    {
        $crawler = $this->client->request('GET', '/table-safety/table:7/feedback/s1');
        $form = $crawler->filter('form[name="stars_and_wishes"]')->form();
        $form['stars_and_wishes[stars]'] = str_repeat('é', 501);
        $this->client->submit($form);

        self::assertResponseStatusCodeSame(422);
        self::assertSelectorTextContains('main', 'Each of the stars has at most 500 characters.');

        $this->client->request('GET', '/table-safety/table:7/feedback/Session');
        self::assertResponseStatusCodeSame(404);
    }

    public function testTheGameMasterRunsTheTable(): void
    {
        $this->tables->gameMaster = true;
        $crawler = $this->client->request('GET', '/table-safety/table:7/game-master');
        self::assertResponseIsSuccessful();
        self::assertSelectorExists('section[data-tilttek--table-safety--signals-hub-value$="%2Fgame-master%2F5981712"][data-tilttek--table-safety--signals-renew-url-value="/table-safety/table:7/subscription?game-master=1"]');
        self::assertSelectorTextContains('section[aria-labelledby="tilttek-table-safety-waiting"]', 'No alert waits to be seen.');

        $form = $crawler->filter('form[data-tilttek-table-safety-signal]')->reduce(static fn (Crawler $node): bool => 'check-in' === $node->filter('input[name="kind"]')->attr('value'))->form();
        $this->client->submit($form);
        self::assertResponseRedirects('/table-safety/table:7/game-master', 303);
        $clock = self::getContainer()->get('clock');
        self::assertInstanceOf(MockClock::class, $clock);
        $clock->sleep(1);

        $this->tables->gameMaster = false;
        $crawler = $this->client->request('GET', '/table-safety/table:7');
        $form = $crawler->filter('form[data-tilttek-table-safety-signal]')->reduce(static fn (Crawler $node): bool => 'not-okay' === $node->filter('input[name="kind"]')->attr('value'))->form();
        $this->client->submit($form);
        $this->client->submit($crawler->filter('form[data-tilttek-table-safety-signal]')->first()->form());

        $this->tables->gameMaster = true;
        $crawler = $this->client->request('GET', '/table-safety/table:7/game-master');
        self::assertSelectorTextContains('main', 'Not okay: 1');
        self::assertSelectorTextContains('main', 'Someone asked to slow down or stop.');
        self::assertSelectorTextContains('main', 'game master only');

        self::assertSelectorTextContains('section[aria-labelledby="tilttek-table-safety-waiting"]', '2 alerts wait to be seen, the oldest first.');
        self::assertSelectorCount(2, 'section[aria-labelledby="tilttek-table-safety-waiting"] li form[action*="/acknowledge"]');
        $acknowledge = $crawler->filter('section[data-controller] form[action*="/acknowledge"]');
        self::assertCount(3, $acknowledge);
        $this->client->submit($acknowledge->first()->form());
        self::assertResponseRedirects('/table-safety/table:7/game-master', 303);
        $this->assertVariesOnAccept();
        $this->client->submit($acknowledge->first()->form());
        self::assertResponseStatusCodeSame(404);

        $crawler = $this->client->request('GET', '/table-safety/table:7/game-master');
        self::assertCount(2, $crawler->filter('section[data-controller] form[action*="/acknowledge"]'));
        self::assertSelectorTextContains('section[aria-labelledby="tilttek-table-safety-waiting"]', '1 alert waits to be seen, the oldest first.');
        $form = $crawler->filter('form[name="table_settings"]')->form();
        $named = $form['table_settings[named_signals]'];
        self::assertInstanceOf(ChoiceFormField::class, $named);
        $named->tick();
        $form['table_settings[signals_seen_by]'] = 'game-master';
        $form['table_settings[custom_themes]'] = 'Clowns';
        $form['table_settings[template]'] = 'online';
        $this->client->submit($form);
        self::assertResponseRedirects('/table-safety/table:7/game-master?saved=1', 303);

        $settings = $this->safety()->settings(ResourceReference::of('table', '7'));
        self::assertTrue($settings->namedSignals);
        self::assertSame(['table-clowns' => 'Clowns'], $settings->customThemes);
        self::assertSame('online', $settings->sessionZero->key);

        $crawler = $this->client->request('GET', '/table-safety/table:7/game-master');
        $form = $crawler->filter('form[name="table_settings"]')->form();
        $form['table_settings[custom_themes]'] = str_repeat('a', 121);
        $this->client->submit($form);
        self::assertResponseStatusCodeSame(422);
        self::assertSelectorTextContains('main', 'has 1 to 120 characters.');

        $token = $crawler->filter('form[action*="/acknowledge"] input[name="_token"]')->attr('value');
        $this->tables->gameMaster = false;
        $this->client->request('POST', '/table-safety/table:7/signals/'.str_repeat('a', 32).'/acknowledge', ['_token' => $token]);
        self::assertResponseStatusCodeSame(403);
    }

    public function testTheGameMastersPageReadsAFixedNumberOfQueries(): void
    {
        $safety = $this->safety();
        $start = new DateTimeImmutable('2026-11-12 19:00:00 UTC');

        foreach (range(1, 20) as $number) {
            $safety->raise(ResourceReference::of('table', '7'), ResourceReference::of('member', 'ana'), SignalKind::Pause, false, $start->modify(\sprintf('+%d seconds', $number)));
        }

        $this->tables->gameMaster = true;
        $page = $this->assertQueryBudget(13, fn (): Crawler => $this->client->request('GET', '/table-safety/table:7/game-master'));

        self::assertCount(20, $page->filter('section[aria-labelledby="tilttek-table-safety-waiting"] li'));
    }

    public function testTheAlertsWaitingAreListedByPage(): void
    {
        $safety = $this->safety();
        $table = ResourceReference::of('table', '7');
        $ana = ResourceReference::of('member', 'ana');
        $start = new DateTimeImmutable('2026-11-12 19:00:00 UTC');
        $oldest = $safety->raise($table, $ana, SignalKind::XCard, false, $start);

        for ($i = 1; $i <= TableSafety::UNACKNOWLEDGED_PAGE + TableSafety::SIGNALS_LIMIT; ++$i) {
            $safety->raise($table, $ana, $i <= TableSafety::UNACKNOWLEDGED_PAGE ? SignalKind::Pause : SignalKind::CheckIn, $i > TableSafety::UNACKNOWLEDGED_PAGE, $start->modify(\sprintf('+%d seconds', $i)));
        }

        $this->tables->gameMaster = true;
        $this->client->request('GET', '/table-safety/table:7/game-master');
        self::assertSelectorTextContains('section[aria-labelledby="tilttek-table-safety-waiting"]', '51 alerts wait to be seen');
        self::assertSelectorExists('section[data-controller][data-tilttek--table-safety--signals-poll-in-value="30"][data-tilttek--table-safety--signals-discreet-value="game master only"][data-tilttek--table-safety--signals-feed-url-value="/table-safety/table:7/signals?game-master=1"]');
        self::assertSelectorExists('section[aria-labelledby="tilttek-table-safety-waiting"] li[data-id="'.$oldest->id.'"]');
        self::assertSelectorNotExists('section[data-controller] li[data-id="'.$oldest->id.'"]');
        $waiting = $safety->unacknowledged($table);
        self::assertNotNull($waiting->next);
        self::assertSelectorTextSame('section[aria-labelledby="tilttek-table-safety-waiting"] nav[aria-label="Pages of alerts"]', 'Next page');
        self::assertSelectorExists('section[aria-labelledby="tilttek-table-safety-waiting"] nav a[href="/table-safety/table:7/game-master?waiting='.$waiting->next.'"]');

        // Seen in another window meanwhile: the page after skips none of those left.
        $safety->acknowledge($table, $oldest->id, $start);
        $this->client->request('GET', '/table-safety/table:7/game-master?waiting='.$waiting->next);
        self::assertSelectorCount(1, 'section[aria-labelledby="tilttek-table-safety-waiting"] li');
        self::assertSelectorTextSame('section[aria-labelledby="tilttek-table-safety-waiting"] nav', 'First page');
        self::assertSelectorExists('section[aria-labelledby="tilttek-table-safety-waiting"] nav a[href="/table-safety/table:7/game-master"]');

        $this->client->request('GET', '/table-safety/table:7/game-master?waiting=2');
        self::assertSelectorCount(TableSafety::UNACKNOWLEDGED_PAGE, 'section[aria-labelledby="tilttek-table-safety-waiting"] li');

        $this->client->request('GET', '/table-safety/table:7/game-master');
        self::assertSelectorNotExists('section[aria-labelledby="tilttek-table-safety-waiting"] nav');
    }

    public function testAParticipantWhoRaisesTooManySignalsIsAskedToWait(): void
    {
        for ($i = 0; $i < 10; ++$i) {
            $this->client->request('POST', '/table-safety/table:7/signals', ['_token' => $this->token(), 'kind' => 'pause'], server: ['HTTP_ACCEPT' => 'application/json']);
            self::assertResponseStatusCodeSame(201);
        }

        $this->client->request('POST', '/table-safety/table:7/signals', ['_token' => $this->token(), 'kind' => 'x-card'], server: ['HTTP_ACCEPT' => 'application/json']);
        self::assertResponseStatusCodeSame(429);
        self::assertResponseHasHeader('Retry-After');
        self::assertCount(10, $this->safety()->signals(ResourceReference::of('table', '7'), true));

        $this->tables->participant = 'member:bo';
        $this->client->request('POST', '/table-safety/table:7/signals', ['_token' => $this->token(), 'kind' => 'x-card'], server: ['HTTP_ACCEPT' => 'application/json']);
        self::assertResponseStatusCodeSame(201);
    }

    public function testAnAnswerCountsForTheCheckInItsFormShowed(): void
    {
        $this->tables->gameMaster = true;
        $first = $this->safety()->raise(ResourceReference::of('table', '7'), ResourceReference::of('member', 'bo'), SignalKind::CheckIn, true, new DateTimeImmutable('2026-11-12 19:59:00 UTC'));
        $this->client->request('GET', '/table-safety/table:7/game-master');
        self::assertSelectorExists('form[data-tilttek-table-safety-signal] input[name="check_in"][value="'.$first->id.'"]');
        self::assertSelectorNotExists('form[data-tilttek-table-safety-signal]:has(input[value="check-in"]) input[name="check_in"]');

        $this->tables->gameMaster = false;
        $crawler = $this->client->request('GET', '/table-safety/table:7');
        $stale = $crawler->filter('form[data-tilttek-table-safety-signal]')->reduce(static fn (Crawler $node): bool => 'not-okay' === $node->filter('input[name="kind"]')->attr('value'))->form();
        self::assertSame($first->id, $stale->getValues()['check_in']);
        self::assertSelectorNotExists('form[data-tilttek-table-safety-signal]:has(input[value="x-card"]) input[name="check_in"]');

        // The game master asks again while the participant's screen still shows the first check-in.
        $this->safety()->raise(ResourceReference::of('table', '7'), ResourceReference::of('member', 'bo'), SignalKind::CheckIn, true, new DateTimeImmutable('2026-11-12 20:00:00 UTC'));
        $this->client->submit($stale);
        self::assertResponseRedirects('/table-safety/table:7?refused=check-in-over', 303);
        $this->client->followRedirect();
        self::assertSelectorTextContains('[data-slot="alert"]:not([role])', 'Your answer was not counted: the game master asked again.');

        $this->client->request('POST', '/table-safety/table:7/signals', ['_token' => $this->token(), 'kind' => 'not-okay', 'check_in' => $first->id], server: ['HTTP_ACCEPT' => 'application/json']);
        self::assertResponseStatusCodeSame(409);
        self::assertSame(['error' => 'The check-in answered is over: answer the last one.', 'refused' => 'check-in-over'], $this->json());
        $this->client->request('POST', '/table-safety/table:7/signals', ['_token' => $this->token(), 'kind' => 'not-okay'], server: ['HTTP_ACCEPT' => 'application/json']);
        self::assertResponseStatusCodeSame(409);

        $tally = $this->safety()->checkIn(ResourceReference::of('table', '7'));
        self::assertSame(0, $tally->answers());

        $this->client->request('GET', '/table-safety/table:7?refused=elsewhere');
        self::assertSelectorNotExists('[data-slot="alert"]');
    }

    public function testTheAnswersToAQuestionTheGameMasterTookAwayNoLongerBlockTheSessionZero(): void
    {
        $table = ResourceReference::of('table', '7');
        $ana = ResourceReference::of('member', 'ana');
        $this->safety()->answerSessionZero($table, $ana, ['tone' => 'dark', 'expectations' => 'A slow burn', 'comfort' => 'Breaks'], new DateTimeImmutable('2026-11-12 19:00:00 UTC'));
        $this->tables->gameMaster = true;
        $form = $this->client->request('GET', '/table-safety/table:7/game-master')->filter('form[name="table_settings"]')->form();
        $form['table_settings[template]'] = 'one-shot';
        $this->client->submit($form);
        self::assertResponseRedirects('/table-safety/table:7/game-master?saved=1', 303);
        $this->tables->gameMaster = false;

        $form = $this->client->request('GET', '/table-safety/table:7/session-zero')->filter('form[name="session_zero"]')->form();
        self::assertSame(['dark', 'Breaks'], array_map(static fn (string $key): mixed => $form->getValues()[\sprintf('session_zero[%s]', $key)] ?? null, ['tone', 'comfort']));
        $form['session_zero[comfort]'] = 'A break each hour';
        $this->client->submit($form);
        self::assertResponseRedirects('/table-safety/table:7/session-zero?saved=1', 303);
        self::assertSame(['tone' => 'dark', 'comfort' => 'A break each hour'], $this->safety()->export($ana)['participations'][0]['session_zero']);

        $token = $form->getPhpValues()['session_zero'];
        self::assertIsArray($token);
        unset($token['tone']);
        $this->client->request('POST', '/table-safety/table:7/session-zero', ['session_zero' => $token]);
        self::assertResponseStatusCodeSame(422);
        self::assertSelectorTextContains('[data-slot="alert"]', 'Your answers were not saved: check them, and answer every required question.');
        self::assertStringNotContainsString('The question "tone"', (string) $this->client->getResponse()->getContent());
    }

    public function testAnAnswerIsNeverSavedUnderAQuestionThePageDidNotShow(): void
    {
        $table = ResourceReference::of('table', '7');
        $ask = static fn (string $prompt): Question => new Question('own-1', QuestionKind::Text, $prompt);
        $configure = function (Question $question) use ($table): void {
            $this->safety()->configure($table, TableSettings::defaults()->withSessionZero(new Template('mine', [$question])));
        };
        $configure($ask('What do you like?'));
        $form = $this->client->request('GET', '/table-safety/table:7/session-zero')->filter('form[name="session_zero"]')->form();
        $form['session_zero[own-1]'] = 'Spiders';
        $configure($ask('What do you fear?'));

        $this->client->submit($form);
        self::assertResponseStatusCodeSame(422);
        self::assertSelectorTextContains('[data-slot="alert"]', 'the game master changed the questions meanwhile');
        self::assertSame([], $this->safety()->export(ResourceReference::of('member', 'ana'))['participations']);

        $this->client->submit($this->client->getCrawler()->filter('form[name="session_zero"]')->form());
        self::assertResponseRedirects('/table-safety/table:7/session-zero?saved=1', 303);
        self::assertSame('What do you fear?', $this->safety()->export(ResourceReference::of('member', 'ana'))['participations'][0]['session_zero_questions']['own-1']['prompt']);

        // The question of the page went altogether.
        $configure(new Question('own-2', QuestionKind::Text, 'And now?'));
        $this->client->submit($form);
        self::assertResponseStatusCodeSame(422);
        self::assertSelectorTextContains('[data-slot="alert"]', 'the game master changed the questions meanwhile');
    }

    public function testALineOutlivesTheThemeItWasDrawnOn(): void
    {
        $table = ResourceReference::of('table', '7');
        $ana = ResourceReference::of('member', 'ana');
        $this->safety()->configure($table, TableSettings::defaults()->withCustomThemes(['table-spiders' => 'Spiders']));
        $this->safety()->answerLinesAndVeils($table, $ana, LinesAndVeils::none()->with('table-spiders', Boundary::Line), new DateTimeImmutable('2026-11-12 19:00:00 UTC'));
        $this->safety()->configure($table, TableSettings::defaults()->withCustomThemes(['table-giant-spiders' => 'Giant spiders']));

        $form = $this->client->request('GET', '/table-safety/table:7/answers')->filter('form[name="lines_and_veils"]')->form();
        self::assertSelectorTextContains('form[name="lines_and_veils"]', 'Themes this table no longer has');
        $form['lines_and_veils[violence][gore]'] = 'veil';
        $this->client->submit($form);
        self::assertResponseRedirects('/table-safety/table:7/answers?saved=1', 303);

        $kept = $this->safety()->export($ana)['participations'][0]['lines_and_veils'];
        ksort($kept);
        self::assertSame(['gore' => 'veil', 'table-spiders' => 'line'], $kept);
    }

    public function testASignalIsNeverNamedToMoreThanThePageSaid(): void
    {
        $table = ResourceReference::of('table', '7');
        $named = TableSettings::defaults()->withNamedSignals(true);
        $author = '.tilttek-table-safety__author';
        $form = fn (string $kind = 'x-card'): Form => $this->client->request('GET', '/table-safety/table:7')->filter('input[name="kind"][value="'.$kind.'"]')->closest('form')?->form() ?? self::fail('No such signal.');
        $seen = [];
        $raisedBy = function (Form $form) use ($table, &$seen): ?string {
            $this->client->submit($form);
            self::assertResponseRedirects('/table-safety/table:7', 303);
            $raised = array_values(array_filter($this->safety()->signals($table, true), static fn (Signal $signal): bool => !\in_array($signal->id, $seen, true)));
            self::assertCount(1, $raised);
            $seen[] = $raised[0]->id;

            return $raised[0]->raisedBy?->toString();
        };

        $anonymous = $form();
        self::assertSelectorTextSame($author, 'Your signal is anonymous: nobody sees who raised it.');
        $this->safety()->configure($table, $named);
        self::assertNull($raisedBy($anonymous));

        $toTheTable = $form();
        self::assertSelectorTextSame($author, 'This table names its signals. The whole table sees who raised yours. For “Leave the game”, the game master alone does. The answers to a check-in stay anonymous.');
        self::assertSame('member:ana', $raisedBy($toTheTable));
        self::assertSame('member:ana', $raisedBy($form('open-door')));

        $this->safety()->configure($table, $named->withSignalsSeenBy(Audience::GameMaster));
        $toTheGameMaster = $form();
        self::assertSelectorTextSame($author, 'This table names its signals. The game master sees who raised yours. The answers to a check-in stay anonymous.');
        self::assertSame('member:ana', $raisedBy($toTheGameMaster));
        $this->safety()->configure($table, $named);
        self::assertNull($raisedBy($toTheGameMaster));
    }

    public function testAParticipantAnswersACheckInTwice(): void
    {
        $checkIn = $this->safety()->raise(ResourceReference::of('table', '7'), ResourceReference::of('member', 'bo'), SignalKind::CheckIn, true, new DateTimeImmutable('2026-11-12 19:59:00 UTC'));
        $answer = ['kind' => 'all-good', 'check_in' => $checkIn->id];

        $this->client->request('POST', '/table-safety/table:7/signals', ['_token' => $this->token(), ...$answer], server: ['HTTP_ACCEPT' => 'application/json']);
        self::assertResponseStatusCodeSame(201);
        $body = $this->json();
        self::assertIsArray($body['signal']);
        self::assertSame($checkIn->id, $body['signal']['check_in']);

        $this->client->request('POST', '/table-safety/table:7/signals', ['_token' => $this->token(), ...$answer, 'kind' => 'not-okay'], server: ['HTTP_ACCEPT' => 'application/json']);
        self::assertResponseStatusCodeSame(201);

        $this->client->request('POST', '/table-safety/table:7/signals', ['_token' => $this->token(), ...$answer, 'kind' => 'not-okay'], server: ['HTTP_ACCEPT' => 'application/json']);
        self::assertResponseStatusCodeSame(409);
        self::assertSame(['error' => 'You already answered this check-in.', 'refused' => 'check-in-answered'], $this->json());
        $this->assertVariesOnAccept();

        $this->tables->gameMaster = true;
        $this->client->request('POST', '/table-safety/table:7/signals', ['_token' => $this->token(), ...$answer, 'return' => 'game-master']);
        self::assertResponseRedirects('/table-safety/table:7/game-master?refused=check-in-answered', 303);
        $this->client->followRedirect();
        self::assertSelectorTextContains('[data-slot="alert"]:not([role])', 'You already answered this check-in.');

        $this->tables->gameMaster = false;
        $this->tables->participant = 'member:bo';

        $this->client->request('POST', '/table-safety/table:7/signals', ['_token' => $this->token(), ...$answer, 'kind' => 'unsure'], server: ['HTTP_ACCEPT' => 'application/json']);
        self::assertResponseStatusCodeSame(201);

        $tally = $this->safety()->checkIn(ResourceReference::of('table', '7'));
        self::assertSame(1, $tally->allGood);
        self::assertSame(1, $tally->unsure);
        self::assertSame(1, $tally->notOkay);
    }

    public function testStarsAndWishesAreKeptOnlyForASessionTheParticipantTookPartIn(): void
    {
        $this->tables->sessions = ['s1'];
        $this->client->request('GET', '/table-safety/table:7/feedback/s2');
        self::assertResponseStatusCodeSame(404);
        $this->client->request('POST', '/table-safety/table:7/feedback/s2', ['stars_and_wishes' => ['stars' => 'The heist']]);
        self::assertResponseStatusCodeSame(404);
        self::assertSame([], $this->safety()->export(ResourceReference::of('member', 'ana'))['feedback']);

        $this->client->request('GET', '/table-safety/table:7/feedback/s1');
        self::assertResponseIsSuccessful();
    }

    public function testASubscriptionIsRenewedWithTheViewersRoleCheckedAgain(): void
    {
        $token = $this->client->request('GET', '/table-safety/table:7')->filter('[data-controller="tilttek--table-safety--signals"]')->attr('data-tilttek--table-safety--signals-renew-token-value');
        $this->client->request('GET', '/table-safety/table:7/subscription');
        self::assertResponseStatusCodeSame(405);
        $this->client->request('POST', '/table-safety/table:7/subscription', ['_token' => 'forged']);
        self::assertResponseStatusCodeSame(403);
        self::assertNull($this->client->getResponse()->headers->get('Set-Cookie'));

        $this->client->request('POST', '/table-safety/table:7/subscription?game-master=1', ['_token' => $token]);
        self::assertResponseIsSuccessful();
        self::assertStringContainsString('no-store', (string) $this->client->getResponse()->headers->get('Cache-Control'));
        self::assertSame(['hub' => 'https://hub.test/.well-known/mercure?match=urn%3Atilttek%3Atable-safety%3Atable%253A7%2F5981712', 'renew_in' => 300], $this->json());

        $this->tables->gameMaster = true;
        $clock = self::getContainer()->get('clock');
        self::assertInstanceOf(MockClock::class, $clock);
        $clock->sleep(310);
        $this->client->request('POST', '/table-safety/table:7/subscription?game-master=1', ['_token' => $token]);
        self::assertSame([
            'hub' => 'https://hub.test/.well-known/mercure?match=urn%3Atilttek%3Atable-safety%3Atable%253A7%2F5981713&match=urn%3Atilttek%3Atable-safety%3Atable%253A7%2Fgame-master%2F5981713',
            'renew_in' => 290,
        ], $this->json());

        $this->tables->participant = null;
        $this->client->request('POST', '/table-safety/table:7/subscription', ['_token' => $token]);
        self::assertResponseStatusCodeSame(403);
    }

    public function testASignalIsAcknowledgedFromAScript(): void
    {
        $this->client->request('POST', '/table-safety/table:7/signals', ['_token' => $this->token(), 'kind' => 'pause'], server: ['HTTP_ACCEPT' => 'application/json']);
        $body = $this->json();
        self::assertIsArray($body['signal']);
        $id = $body['signal']['id'];
        self::assertIsString($id);

        $this->tables->gameMaster = true;
        $crawler = $this->client->request('GET', '/table-safety/table:7/game-master');
        $token = $crawler->filter('form[action*="/acknowledge"] input[name="_token"]')->attr('value');

        $this->client->request('POST', '/table-safety/table:7/signals/'.$id.'/acknowledge', ['_token' => 'forged'], server: ['HTTP_ACCEPT' => 'application/json']);
        self::assertResponseStatusCodeSame(403);
        $this->client->request('POST', '/table-safety/table:7/signals/'.$id.'/acknowledge', ['_token' => $token], server: ['HTTP_ACCEPT' => 'application/json']);
        self::assertResponseStatusCodeSame(204);
        $this->assertVariesOnAccept();
        $hub = self::getContainer()->get(HubInterface::class);
        self::assertInstanceOf(RecordingHub::class, $hub);
        self::assertStringContainsString('"acknowledged_at":"2026-11-12T20:00:00+00:00"', $hub->updates[1]->getData());
    }

    public function testTheCardsArePrintedBlank(): void
    {
        $this->tables->participant = null;
        $this->client->request('GET', '/table-safety/table:7/cards');
        self::assertResponseStatusCodeSame(403);
        $this->client->request('GET', '/table-safety/table:7/cards.pdf');
        self::assertResponseStatusCodeSame(403);

        $this->tables->participant = 'member:ana';
        $this->safety()->configure(ResourceReference::of('table', '7'), new TableSettings([SafetyTool::XCard, SafetyTool::LinesAndVeils, SafetyTool::ConsentChecklist, SafetyTool::OpenDoor], customThemes: ['table-clowns' => 'Clowns']));
        $this->client->request('GET', '/table-safety/table:7/cards');

        self::assertResponseIsSuccessful();
        self::assertStringContainsString('no-store', (string) $this->client->getResponse()->headers->get('Cache-Control'));
        self::assertSelectorTextContains('h1', 'Printable cards');
        self::assertSelectorExists('nav a[href="/table-safety/table:7/cards"]');
        self::assertSelectorExists('a[href="/table-safety/table:7/cards.pdf"][type="application/pdf"]');
        self::assertSelectorCount(3, 'section.tilttek-table-safety__card');
        self::assertSelectorTextContains('section.tilttek-table-safety__card--x-card h2', 'X-card');
        self::assertSelectorExists('section.tilttek-table-safety__card--lines-and-veils table thead th:nth-child(3)');
        self::assertSelectorTextContains('section.tilttek-table-safety__card--consent-checklist table thead th:nth-child(4)', 'Red');
        self::assertSelectorTextContains('section.tilttek-table-safety__card--lines-and-veils table:last-of-type caption', "This table's themes");
        self::assertSelectorTextContains('section.tilttek-table-safety__card--lines-and-veils table:last-of-type tbody th', 'Clowns');
        self::assertSelectorExists('span.tilttek-table-safety__box[role="img"][aria-label="Veil"]');
        self::assertSelectorNotExists('section.tilttek-table-safety__card--open-door');
        self::assertSelectorNotExists('script');

        $this->client->request('GET', '/table-safety/table:7/cards.pdf');
        self::assertResponseIsSuccessful();
        $response = $this->client->getResponse();
        self::assertSame('application/pdf', $response->headers->get('Content-Type'));
        self::assertSame('inline; filename="table-safety-cards.pdf"', $response->headers->get('Content-Disposition'));
        self::assertSame('nosniff', $response->headers->get('X-Content-Type-Options'));
        self::assertStringContainsString('no-store', (string) $response->headers->get('Cache-Control'));
        self::assertStringStartsWith('%PDF-', (string) $response->getContent());
        // The X-card, then the catalogue's themes over several pages for each sheet.
        self::assertGreaterThan(3, preg_match_all('~/Type /Page\b~', (string) $response->getContent()));
        self::assertStringContainsString('/Title (Printable cards)', (string) $response->getContent());

        $this->safety()->configure(ResourceReference::of('table', '7'), new TableSettings([SafetyTool::OpenDoor]));
        $this->client->request('GET', '/table-safety/table:7/cards');
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('main', 'This table uses no tool with a printable card.');
        self::assertSelectorNotExists('a[href$="/cards.pdf"]');
        self::assertSelectorNotExists('section.tilttek-table-safety__card');

        $this->client->request('GET', '/table-safety/table:7/cards.pdf');
        self::assertResponseStatusCodeSame(404);
    }

    public function testTheToolsAreListedInTemplates(): void
    {
        $twig = self::getContainer()->get('twig');
        self::assertInstanceOf(Environment::class, $twig);

        self::assertSame('lines-and-veils x-card stars-and-wishes ui:Card', $twig->createTemplate("{{ table_safety_tools()|filter(t => t.value in ['lines-and-veils', 'x-card', 'stars-and-wishes'])|map(t => t.value)|join(' ') }} {{ table_safety_kit('Card') }}")->render());
    }

    /**
     * An answer chosen by `Accept` names it in `Vary`, so that a shared cache keeps the HTML and JSON variants apart.
     */
    private function assertVariesOnAccept(): void
    {
        self::assertContains('Accept', $this->client->getResponse()->getVary());
    }

    /**
     * @return array<array-key, mixed> the JSON of the last response
     *
     * @phpstan-impure
     */
    private function json(): array
    {
        $body = json_decode((string) $this->client->getResponse()->getContent(), true, 512, \JSON_THROW_ON_ERROR);
        self::assertIsArray($body);

        return $body;
    }

    private function safety(): TableSafety
    {
        $safety = self::getContainer()->get(TableSafety::class);
        self::assertInstanceOf(TableSafety::class, $safety);

        return $safety;
    }

    private function token(): string
    {
        $crawler = $this->client->request('GET', '/table-safety/table:7');

        return (string) $crawler->filter('form[data-tilttek-table-safety-signal] input[name="_token"]')->attr('value');
    }
}
