<?php

declare(strict_types=1);

namespace Tilttek\SoundboardBundle\Tests\Functional;

use Override;
use PHPUnit\Framework\Attributes\CoversClass;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\EventDispatcher\EventDispatcher;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Session\Session;
use Symfony\Component\HttpFoundation\Session\Storage\MockArraySessionStorage;
use Symfony\Component\HttpKernel\KernelInterface;
use Symfony\Component\Mercure\Authorization;
use Symfony\Component\Mercure\HubInterface;
use Symfony\Component\Mercure\HubRegistry;
use Tilttek\SoundboardBundle\Application\SoundboardTopics;
use Tilttek\SoundboardBundle\Infrastructure\DependencyInjection\SoundboardServices;
use Tilttek\SoundboardBundle\Infrastructure\Http\PlayerController;
use Tilttek\SoundboardBundle\Infrastructure\Http\RemoteController;
use Tilttek\SoundboardBundle\Infrastructure\Http\Routes;
use Tilttek\SoundboardBundle\Infrastructure\Mercure\SoundboardSubscriptions;
use Tilttek\SoundboardBundle\Infrastructure\Twig\SoundboardExtension;
use Tilttek\SoundboardBundle\Infrastructure\Twig\SoundboardViews;
use Tilttek\SoundboardBundle\Tests\Functional\App\TestKernel;
use Tilttek\SoundboardBundle\Tests\Unit\Fixture\Boards;
use Tilttek\SoundboardBundle\Tests\Unit\Fixture\RecordingHub;
use Tilttek\SoundboardBundle\Tests\Unit\Fixture\RecordingTokenFactory;
use Tilttek\SoundboardBundle\Tests\Unit\Fixture\Seats;
use Tilttek\SoundboardBundle\TilttekSoundboardBundle;
use Twig\Environment;

/**
 * The bundle in an application: the player and the remote control drawn with the PHIL UX kit, in French, for the
 * listener the application seats at the table; each press of the remote control checked against its stateless CSRF
 * token and pushed to the hub, without the name of a hidden sound; and every refusal answered.
 */
#[CoversClass(TilttekSoundboardBundle::class)]
#[CoversClass(SoundboardServices::class)]
#[CoversClass(PlayerController::class)]
#[CoversClass(RemoteController::class)]
#[CoversClass(Routes::class)]
#[CoversClass(SoundboardExtension::class)]
#[CoversClass(SoundboardViews::class)]
final class SoundboardBundleTest extends KernelTestCase
{
    private const string ORIGIN = 'http://localhost';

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
    }

    public function testThePlayerOfAListener(): void
    {
        $kernel = $this->kernel(Boards::LISTENER);
        $response = $kernel->handle(Request::create('http://localhost/soundboard/table:7'));
        $html = (string) $response->getContent();

        self::assertSame(200, $response->getStatusCode());
        self::assertStringContainsString('no-store', (string) $response->headers->get('Cache-Control'));
        self::assertStringContainsString('<html lang="fr">', $html);
        self::assertStringContainsString('<title>Son de la table</title>', $html);
        self::assertStringContainsString('<section data-slot="card" data-size="default" class="tilttek-soundboard-player" aria-labelledby="tilttek-soundboard-player-table%3A7-title" data-controller="tilttek--soundboard-bundle--player"', $html);
        self::assertStringContainsString('data-tilttek--soundboard-bundle--player-hub-value="https://hub.test/.well-known/mercure?match=urn%3Atilttek%3Asoundboard%3Atable%253A7"', $html);
        self::assertStringContainsString('data-tilttek--soundboard-bundle--player-renew-url-value="/soundboard/table:7/subscription"', $html);
        self::assertStringContainsString('data-tilttek--soundboard-bundle--player-table-value="table:7"', $html);
        self::assertStringContainsString('data-tilttek--soundboard-bundle--player-hidden-value="Un son caché"', $html);
        self::assertStringContainsString('id="tilttek-soundboard-player-table%3A7-title">Son de la table</h3>', $html);
        self::assertStringContainsString('data-tilttek--soundboard-bundle--player-target="script">Le lecteur a besoin de JavaScript', $html);
        self::assertMatchesRegularExpression('{<button [^>]*data-action="tilttek--soundboard-bundle--player#join"[^>]*hidden[^>]*>Rejoindre le son de la table</button>}', $html);
        self::assertStringContainsString('<legend>Vos volumes</legend>', $html);
        self::assertStringContainsString('<label for="tilttek-soundboard-player-table%3A7-music">Musique</label>', $html);
        self::assertStringContainsString('<input type="range" id="tilttek-soundboard-player-table%3A7-music" min="0" max="100" step="5" value="100" data-channel="music" data-tilttek--soundboard-bundle--player-target="volume" data-action="input->tilttek--soundboard-bundle--player#mix">', $html);
        self::assertStringContainsString('role="status" data-tilttek--soundboard-bundle--player-target="status"', $html);
        self::assertStringNotContainsString('Ouvrir la télécommande', $html);
        self::assertSame(4, substr_count($html, 'type="range"'));

        $player = (string) $this->kernel(Boards::PLAYER)->handle(Request::create('http://localhost/soundboard/table:7'))->getContent();
        self::assertStringContainsString('<a href="/soundboard/table:7/remote">Ouvrir la télécommande</a>', $player);
    }

    public function testThePlayerIsDrawnWithoutItsLiveSoundWhenTheHubIsOnAnotherDomain(): void
    {
        $kernel = $this->kernel(Boards::LISTENER);
        $hub = new RecordingHub(factory: new RecordingTokenFactory());
        $requests = self::getContainer()->get('request_stack');
        self::assertInstanceOf(RequestStack::class, $requests);
        self::getContainer()->set(SoundboardSubscriptions::class, new SoundboardSubscriptions(new SoundboardTopics(), $hub, new Authorization(new HubRegistry($hub)), $requests));

        $response = $kernel->handle(Request::create('http://localhost/soundboard/table:7'));
        self::assertSame(200, $response->getStatusCode());
        self::assertStringContainsString('data-tilttek--soundboard-bundle--player-hub-value=""', (string) $response->getContent());
        self::assertStringContainsString('<p class="tilttek-soundboard-player__offline">', (string) $response->getContent());

        $renewal = $kernel->handle(Request::create('http://localhost/soundboard/table:7/subscription'));
        self::assertSame(200, $renewal->getStatusCode());
        self::assertSame('{"hub":null}', $renewal->getContent());
    }

    public function testAPlayerRenewsItsSubscriptionWhileItsListenerIsSeated(): void
    {
        $kernel = $this->kernel(Boards::LISTENER);
        $response = $kernel->handle(Request::create('http://localhost/soundboard/table:7/subscription'));

        self::assertSame(200, $response->getStatusCode());
        self::assertStringContainsString('no-store', (string) $response->headers->get('Cache-Control'));
        self::assertJsonStringEqualsJsonString('{"hub": "https://hub.test/.well-known/mercure?match=urn%3Atilttek%3Asoundboard%3Atable%253A7"}', (string) $response->getContent());

        $seats = self::getContainer()->get(Seats::class);
        self::assertInstanceOf(Seats::class, $seats);
        unset($seats->listeners[Boards::TABLE]);
        self::assertSame(403, $kernel->handle(Request::create('http://localhost/soundboard/table:7/subscription'))->getStatusCode());
        self::assertSame(404, $kernel->handle(Request::create('http://localhost/soundboard/Table/subscription'))->getStatusCode());
    }

    public function testTheRemoteControlOfTheGameMaster(): void
    {
        $response = $this->kernel(Boards::GAME_MASTER)->handle(Request::create('http://localhost/soundboard/table:7/remote?sent=ambience'));
        $html = (string) $response->getContent();

        self::assertSame(200, $response->getStatusCode());
        self::assertStringContainsString('no-store', (string) $response->headers->get('Cache-Control'));
        self::assertStringContainsString('<title>Télécommande</title>', $html);
        self::assertStringContainsString('data-controller="tilttek--soundboard-bundle--remote"', $html);
        self::assertStringContainsString('data-tilttek--soundboard-bundle--remote-sent-value="{&quot;effect&quot;:&quot;Effet sonore envoyé.&quot;', $html);
        self::assertStringContainsString('role="status" data-tilttek--soundboard-bundle--remote-target="status">Ambiance lancée.</p>', $html);
        self::assertStringContainsString('<form method="post" action="/soundboard/table:7/remote" data-action="submit->tilttek--soundboard-bundle--remote#press">', $html);
        self::assertStringContainsString('<input type="hidden" name="_token" data-controller="csrf-protection" value="csrf-token">', $html);
        self::assertMatchesRegularExpression('{<input type="hidden" name="action" value="effect">\s*<input type="hidden" name="key" value="roar">\s*<button [^>]*type="submit"[^>]*>🐉 Dragon roars</button>}', $html);
        self::assertStringContainsString('>🦊 The traitor whispers</button>', $html);
        self::assertStringContainsString('<h3 id="tilttek-soundboard-remote-table%3A7-ambiences">Ambiances</h3>', $html);
        self::assertMatchesRegularExpression('{name="key" value="forest">\s*<button [^>]*>Forest</button>}', $html);
        self::assertStringContainsString('Tavern <small>(dans l&#039;ordre)</small></h4>', $html);
        self::assertStringContainsString('>Jouer Tavern</button>', $html);
        self::assertStringContainsString('>Jouer la piste Ballad of the traitor</button>', $html);
        self::assertStringContainsString('Battle <small>(à la demande)</small></h4>', $html);
        self::assertStringNotContainsString('>Jouer Battle</button>', $html);
        self::assertMatchesRegularExpression('{name="key" value="battle">\s*<input type="hidden" name="track" value="0">\s*<button [^>]*>Jouer la piste Drums</button>}', $html);
        self::assertMatchesRegularExpression('{name="action" value="stop">\s*<button [^>]*class="isDanger"[^>]*>Tout arrêter</button>}', $html);
        self::assertStringContainsString('<a href="/soundboard/table:7">Retour au lecteur</a>', $html);
    }

    public function testTheRemoteControlOfAPlayer(): void
    {
        $kernel = $this->kernel(Boards::PLAYER);
        $html = (string) $kernel->handle(Request::create('http://localhost/soundboard/table:7/remote?sent=nothing'))->getContent();

        self::assertStringContainsString('>🐉 Dragon roars</button>', $html);
        self::assertStringContainsString('>Son caché 2</button>', $html);
        self::assertStringNotContainsString('traitor', $html);
        self::assertStringNotContainsString('Ambiances', $html);
        self::assertStringNotContainsString('Tavern', $html);
        self::assertStringNotContainsString('name="action" value="stop"', $html);
        self::assertStringContainsString('data-tilttek--soundboard-bundle--remote-target="status"></p>', $html);

        self::assertSame(403, $this->kernel(Boards::LISTENER)->handle(Request::create('http://localhost/soundboard/table:7/remote'))->getStatusCode());
    }

    public function testAPressIsPushedWithoutTheNameOfAHiddenSound(): void
    {
        $kernel = $this->kernel(Boards::PLAYER);
        $response = $kernel->handle($this->press(['action' => 'effect', 'key' => 'whisper']));

        self::assertSame(303, $response->getStatusCode());
        self::assertSame('/soundboard/table:7/remote?sent=effect', $response->headers->get('Location'));
        self::assertStringContainsString('no-store', (string) $response->headers->get('Cache-Control'));

        $hub = $this->hub();
        self::assertCount(1, $hub->updates);
        self::assertSame(['urn:tilttek:soundboard:table%3A7'], $hub->updates[0]->getTopics());
        self::assertTrue($hub->updates[0]->isPrivate());
        self::assertSame('{"action":"effect","channel":"effects","key":"whisper","name":null,"emoji":null,"sound":{"url":"/media/whisper.ogg","volume":100}}', $hub->updates[0]->getData());
    }

    public function testTheStimulusControllerIsAnsweredTheCue(): void
    {
        $kernel = $this->kernel(Boards::GAME_MASTER);
        $request = $this->press(['action' => 'ambience', 'key' => 'forest']);
        $request->headers->set('Accept', 'application/json');

        $response = $kernel->handle($request);

        self::assertSame(200, $response->getStatusCode());
        self::assertStringContainsString('no-store', (string) $response->headers->get('Cache-Control'));
        self::assertSame(['cue' => json_decode($this->hub()->updates[0]->getData(), true, 512, \JSON_THROW_ON_ERROR)], json_decode((string) $response->getContent(), true, 512, \JSON_THROW_ON_ERROR));
        self::assertStringContainsString('"loop":{"url":"/sounds/loops/forest.ogg","volume":60}', $this->hub()->updates[0]->getData());
    }

    public function testAPressIsTakenOnceAFormSentItsTokenTwice(): void
    {
        $kernel = $this->kernel(Boards::PLAYER);
        $token = str_repeat('a', 24);

        self::assertSame(303, $kernel->handle($this->pressAfterADoubleSubmit($token, 'csrf-token_'.$token))->getStatusCode());
        // What the page sends when the script of Symfony does not know the field: the token as rendered.
        self::assertSame(403, $kernel->handle($this->pressAfterADoubleSubmit('csrf-token', null))->getStatusCode());
    }

    public function testEveryRefusalOfTheRemoteControl(): void
    {
        $kernel = $this->kernel(Boards::PLAYER);

        $foreign = $this->press(['action' => 'effect', 'key' => 'roar']);
        $foreign->headers->set('Origin', 'https://attacker.example');
        self::assertSame(403, $kernel->handle($foreign)->getStatusCode());

        $forged = $this->press(['action' => 'effect', 'key' => 'roar', '_token' => 'guess']);
        self::assertSame(403, $kernel->handle($forged)->getStatusCode());

        $tokenAsList = $this->press(['action' => 'effect', 'key' => 'roar']);
        $tokenAsList->request->set('_token', ['csrf-token']);
        self::assertSame(400, $kernel->handle($tokenAsList)->getStatusCode());

        self::assertSame(403, $kernel->handle($this->press(['action' => 'ambience', 'key' => 'forest']))->getStatusCode());
        self::assertSame(404, $kernel->handle($this->press(['action' => 'effect', 'key' => 'growl']))->getStatusCode());
        self::assertSame(400, $kernel->handle($this->press(['action' => 'roll']))->getStatusCode());
        self::assertSame(403, $kernel->handle($this->press(['action' => 'effect', 'key' => 'roar'], 'table:8'))->getStatusCode());
        self::assertSame(404, $kernel->handle(Request::create('http://localhost/soundboard/Table:7/remote', 'POST'))->getStatusCode());
        self::assertSame(405, $kernel->handle(Request::create('http://localhost/soundboard/table:7', 'POST'))->getStatusCode());
        self::assertSame([], $this->hub()->updates);
    }

    public function testThePagesOfATableThatIsNotTheViewers(): void
    {
        $kernel = $this->kernel(Boards::GAME_MASTER);
        $seats = self::getContainer()->get(Seats::class);
        self::assertInstanceOf(Seats::class, $seats);
        $seats->listeners['table:9'] = Boards::GAME_MASTER;

        self::assertSame(403, $kernel->handle(Request::create('http://localhost/soundboard/table:8'))->getStatusCode());
        self::assertSame(404, $kernel->handle(Request::create('http://localhost/soundboard/table:9'))->getStatusCode());
        self::assertSame(404, $kernel->handle(Request::create('http://localhost/soundboard/table:9/remote'))->getStatusCode());
        self::assertSame(403, $kernel->handle(Request::create('http://localhost/soundboard/table:8/remote'))->getStatusCode());
        self::assertSame(404, $kernel->handle(Request::create('http://localhost/soundboard/Table'))->getStatusCode());
    }

    public function testTheTwigFunctionsInAPageOfTheApplication(): void
    {
        $this->kernel(Boards::GAME_MASTER);
        $twig = self::getContainer()->get('twig');
        self::assertInstanceOf(Environment::class, $twig);
        $html = $twig->render('table.html.twig');

        self::assertSame(1, substr_count($html, 'data-controller="tilttek--soundboard-bundle--player"'));
        self::assertSame(1, substr_count($html, 'data-controller="tilttek--soundboard-bundle--remote"'));
        self::assertStringContainsString('<a href="/soundboard/table:7/remote">Ouvrir la télécommande</a>', $html);
        self::assertSame('ui:Card', $twig->createTemplate("{{ soundboard_kit('Card') }}")->render());

        $seats = self::getContainer()->get(Seats::class);
        self::assertInstanceOf(Seats::class, $seats);
        $seats->listeners[Boards::TABLE] = Boards::LISTENER;
        $listener = $twig->render('table.html.twig');
        self::assertSame(1, substr_count($listener, 'data-controller="tilttek--soundboard-bundle--player"'));
        self::assertStringNotContainsString('tilttek--soundboard-bundle--remote', $listener);
    }

    private function kernel(string $listener): KernelInterface
    {
        self::bootKernel();
        $seats = self::getContainer()->get(Seats::class);
        self::assertInstanceOf(Seats::class, $seats);
        $seats->listeners[Boards::TABLE] = $listener;
        $kernel = self::$kernel;
        self::assertInstanceOf(KernelInterface::class, $kernel);

        return $kernel;
    }

    private function hub(): RecordingHub
    {
        $hub = self::getContainer()->get(HubInterface::class);
        self::assertInstanceOf(RecordingHub::class, $hub);

        return $hub;
    }

    /**
     * A press in a session where another form sent its token both in its field and in a cookie, as a login does with
     * the csrf-protection script of Symfony.
     */
    private function pressAfterADoubleSubmit(string $token, ?string $cookie): Request
    {
        $session = new Session(new MockArraySessionStorage());
        $session->set('csrf-token', 3 | 1 << 8);

        $request = $this->press(['action' => 'effect', 'key' => 'roar', '_token' => $token]);
        $request->setSession($session);
        $request->cookies->set($session->getName(), 'session');

        if (null !== $cookie) {
            $request->cookies->set($cookie, 'csrf-token');
        }

        return $request;
    }

    /**
     * A press of the remote control, sent from the page of the application, as a browser does.
     *
     * @param array<string, string> $fields
     */
    private function press(array $fields, string $table = Boards::TABLE): Request
    {
        $request = Request::create('http://localhost/soundboard/'.$table.'/remote', 'POST', $fields + ['_token' => 'csrf-token']);
        $request->headers->set('Origin', self::ORIGIN);

        return $request;
    }
}
