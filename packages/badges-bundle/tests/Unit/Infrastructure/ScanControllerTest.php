<?php

declare(strict_types=1);

namespace Tilttek\BadgesBundle\Tests\Unit\Infrastructure;

use Override;
use Phil\Resource\ResourceReference;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Application;
use Symfony\Component\Console\Tester\CommandTester;
use Symfony\Component\EventDispatcher\EventDispatcher;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Session\Session;
use Symfony\Component\HttpFoundation\Session\Storage\MockArraySessionStorage;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\RateLimiter\Policy\NoLimiter;
use Symfony\Component\RateLimiter\RateLimiterFactory;
use Symfony\Component\RateLimiter\RateLimiterFactoryInterface;
use Symfony\Component\RateLimiter\Storage\InMemoryStorage;
use Symfony\Component\Routing\Generator\UrlGenerator;
use Symfony\Component\Routing\RequestContext;
use Symfony\Component\Routing\Route;
use Symfony\Component\Routing\RouteCollection;
use Symfony\Component\Security\Csrf\CsrfTokenManager;
use Symfony\Component\Security\Csrf\TokenGenerator\UriSafeTokenGenerator;
use Symfony\Component\Security\Csrf\TokenStorage\SessionTokenStorage;
use Tilttek\Badges\Badges;
use Tilttek\Badges\ScanCodes;
use Tilttek\BadgesBundle\Application\Contract\MemberResolver;
use Tilttek\BadgesBundle\Infrastructure\Console\ScanUrlCommand;
use Tilttek\BadgesBundle\Infrastructure\Event\BadgeAwarded;
use Tilttek\BadgesBundle\Infrastructure\Http\ScanController;
use Tilttek\BadgesBundle\Infrastructure\Scan\ScanAttempts;
use Tilttek\BadgesBundle\Infrastructure\Scan\ScanDesk;
use Tilttek\BadgesBundle\Infrastructure\Scan\ScanLinks;
use Tilttek\BadgesBundle\Tests\Unit\Fixture\Clock;
use Tilttek\BadgesBundle\Tests\Unit\Fixture\Kit;
use Twig\Environment;
use Twig\Loader\ArrayLoader;

/**
 * What each request answers, with a template that prints the state it is given.
 */
#[CoversClass(ScanController::class)]
#[CoversClass(ScanAttempts::class)]
#[CoversClass(ScanDesk::class)]
#[CoversClass(ScanLinks::class)]
#[CoversClass(ScanUrlCommand::class)]
final class ScanControllerTest extends TestCase
{
    private Badges $badges;

    private ScanCodes $codes;

    private ScanDesk $desk;

    private ScanAttempts $attempts;

    private UrlGenerator $urls;

    private CsrfTokenManager $tokens;

    private Session $session;

    /**
     * @var list<string>
     */
    private array $awarded = [];

    #[Override]
    protected function setUp(): void
    {
        $clock = new Clock();
        $this->badges = Kit::badges($clock);
        $this->codes = new ScanCodes($this->badges, str_repeat('k', 32), $clock);
        $dispatcher = new EventDispatcher();
        $dispatcher->addListener(BadgeAwarded::class, function (BadgeAwarded $event): void {
            $this->awarded[] = $event->award->member->toString().' '.$event->badge->code;
        });
        $this->desk = new ScanDesk($this->codes, $dispatcher, $clock);
        $this->attempts = new ScanAttempts(new RateLimiterFactory(['id' => 'scan', 'policy' => 'fixed_window', 'limit' => 2, 'interval' => '1 hour'], new InMemoryStorage()));
        $routes = new RouteCollection();
        $routes->add(ScanController::SCREEN, new Route('/scan/{code}'));
        $routes->add('sign_in', new Route('/sign-in'));

        $this->urls = new UrlGenerator($routes, new RequestContext(host: 'example.org'));
        $this->session = new Session(new MockArraySessionStorage());
        $request = new Request();
        $request->setSession($this->session);

        $this->tokens = new CsrfTokenManager(new UriSafeTokenGenerator(), new SessionTokenStorage(new RequestStack([$request])), '');
    }

    public function testAMemberIsOfferedTheBadgeThenHoldsIt(): void
    {
        $code = $this->codes->of('met');

        $this->assertAnswer(200, 'layout offered met '.$code.' member', $this->controller('1')->screen($this->request(), $code));
        self::assertFalse($this->badges->has(ResourceReference::of('member', '1'), 'met'));

        $received = $this->receive('1', $code);
        $this->assertAnswer(303, null, $received);
        self::assertSame('/scan/'.$code, $received->headers->get('Location'));

        $this->receive('1', $code);
        self::assertSame(['member:1 met'], $this->awarded);
        $this->assertAnswer(200, 'layout held met '.$code.' member', $this->controller('1')->screen($this->request(), $code));
    }

    public function testAVisitorIsSentToSignInWithTheCodeKept(): void
    {
        $code = $this->codes->of('met');
        $this->assertAnswer(200, 'layout offered met '.$code.' visitor', $this->controller(null)->screen($this->request(), $code));

        $received = $this->receive(null, $code);
        $this->assertAnswer(303, null, $received);
        self::assertSame('/sign-in', $received->headers->get('Location'));
        self::assertSame(['code' => $code, 'at' => new Clock()->now()->getTimestamp()], $this->session->get(ScanDesk::SESSION_KEY));
        self::assertSame([], $this->awarded);
    }

    public function testACodeThatGivesNothingCountsOnEveryRequest(): void
    {
        $good = $this->codes->of('met');
        $this->assertAnswer(404, 'layout nothing', $this->controller('1')->screen($this->request(), 'bad'));
        $this->assertAnswer(404, 'layout nothing', $this->receive('1', 'bad'));

        $blocked = $this->controller('1')->screen($this->request(), $good);
        $this->assertAnswer(429, 'layout blocked', $blocked);
        // The clock of the kit is in the past of the limiter's: the wait is long, and never under a second.
        self::assertGreaterThan(1, (int) $blocked->headers->get('Retry-After'));
        $this->assertAnswer(429, 'layout blocked', $this->receive('1', $good));

        // Another member behind the same address, and a visitor, have their own counts.
        $this->assertAnswer(303, null, $this->receive('2', $good));
        $this->assertAnswer(404, 'layout nothing', $this->receive(null, 'bad'));
        self::assertFalse($this->session->has(ScanDesk::SESSION_KEY));
        $this->assertAnswer(404, 'layout nothing', $this->controller(null)->screen($this->request(), 'bad'));
        $this->assertAnswer(429, 'layout blocked', $this->controller(null)->screen($this->request(), $good));
        $this->assertAnswer(200, 'layout offered met '.$good.' visitor', $this->controller(null)->screen($this->request('203.0.113.9'), $good));
    }

    public function testAMemberAndAnAddressAreNeverCountedTogether(): void
    {
        $factory = $this->createMock(RateLimiterFactoryInterface::class);
        $keys = [];
        $factory->expects(self::exactly(2))->method('create')->willReturnCallback(static function (?string $key) use (&$keys): NoLimiter {
            $keys[] = $key;

            return new NoLimiter();
        });
        $attempts = new ScanAttempts($factory);
        $attempts->failed($this->request(), ResourceReference::of('member', '1'));
        $attempts->failed($this->request(), null);

        self::assertSame(['member member:1', 'address 203.0.113.7'], $keys);
    }

    public function testTheWaitIsNeverUnderASecond(): void
    {
        $this->controller('1', '2100-01-01 00:00:00 UTC')->screen($this->request(), 'bad');
        $this->controller('1', '2100-01-01 00:00:00 UTC')->screen($this->request(), 'bad');

        self::assertSame('1', $this->controller('1', '2100-01-01 00:00:00 UTC')->screen($this->request(), 'bad')->headers->get('Retry-After'));
    }

    public function testAFormWithoutItsTokenIsRefused(): void
    {
        $this->expectExceptionObject(new AccessDeniedHttpException('The form has expired; scan the code again.'));
        $this->controller('1')->receive($this->request(), $this->codes->of('met'));
    }

    public function testTheAddressOfABadgeIsPrinted(): void
    {
        $address = 'http://example.org/scan/'.$this->codes->of('met');
        $links = new ScanLinks($this->codes, $this->urls);
        self::assertSame($address, $links->url('met'));

        $application = new Application();
        $application->addCommand(new ScanUrlCommand($links));

        $tester = new CommandTester($application->find('tilttek:badges:scan-url'));
        self::assertSame(0, $tester->execute(['badge' => 'met']));
        self::assertSame($address, trim($tester->getDisplay()));
        self::assertSame(1, $tester->execute(['badge' => 'organiser']));
        self::assertStringContainsString('The badge "organiser" has no scan code', $tester->getDisplay());
    }

    private function receive(?string $member, string $code): Response
    {
        $request = $this->request();
        $request->request->set('_token', $this->tokens->refreshToken(ScanController::TOKEN)->getValue());

        return $this->controller($member)->receive($request, $code);
    }

    private function request(string $address = '203.0.113.7'): Request
    {
        $request = Request::create('/', server: ['REMOTE_ADDR' => $address]);
        $request->setSession($this->session);

        return $request;
    }

    private function controller(?string $member, string $now = '2026-11-07 12:00:00 UTC'): ScanController
    {
        $resolver = new readonly class($member) implements MemberResolver {
            public function __construct(private ?string $member)
            {
            }

            #[Override]
            public function current(): ?ResourceReference
            {
                return null === $this->member ? null : ResourceReference::of('member', $this->member);
            }
        };
        $twig = new Environment(new ArrayLoader(['@TilttekBadges/scan.html.twig' => '{{ layout }} {{ state }}{% if badge is defined %} {{ badge.code }} {{ code }} {{ visitor ? "visitor" : "member" }}{% endif %}']));

        return new ScanController($this->codes, $this->desk, $this->attempts, $this->badges, $resolver, $this->tokens, $this->urls, $twig, new Clock($now), 'sign_in', 'layout');
    }

    private function assertAnswer(int $status, ?string $content, Response $response): void
    {
        self::assertSame($status, $response->getStatusCode());
        self::assertSame('no-store, private', $response->headers->get('Cache-Control'));
        self::assertSame('noindex', $response->headers->get('X-Robots-Tag'));
        self::assertSame('same-origin', $response->headers->get('Referrer-Policy'));

        if (null !== $content) {
            self::assertSame($content, $response->getContent());
        }
    }
}
