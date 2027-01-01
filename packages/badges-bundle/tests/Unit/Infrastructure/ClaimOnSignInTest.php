<?php

declare(strict_types=1);

namespace Tilttek\BadgesBundle\Tests\Unit\Infrastructure;

use LogicException;
use Override;
use Phil\Resource\ResourceReference;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\EventDispatcher\EventDispatcher;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Session\Session;
use Symfony\Component\HttpFoundation\Session\Storage\MockArraySessionStorage;
use Symfony\Component\Security\Core\Authentication\Token\UsernamePasswordToken;
use Symfony\Component\Security\Core\User\InMemoryUser;
use Symfony\Component\Security\Http\Authenticator\AuthenticatorInterface;
use Symfony\Component\Security\Http\Authenticator\Passport\Badge\UserBadge;
use Symfony\Component\Security\Http\Authenticator\Passport\SelfValidatingPassport;
use Symfony\Component\Security\Http\Event\LoginSuccessEvent;
use Tilttek\Badges\Badges;
use Tilttek\Badges\ScanCodes;
use Tilttek\BadgesBundle\Application\Contract\MemberResolver;
use Tilttek\BadgesBundle\Infrastructure\Event\BadgeAwarded;
use Tilttek\BadgesBundle\Infrastructure\Scan\ClaimOnSignIn;
use Tilttek\BadgesBundle\Infrastructure\Scan\ScanDesk;
use Tilttek\BadgesBundle\Tests\Unit\Fixture\Clock;
use Tilttek\BadgesBundle\Tests\Unit\Fixture\Kit;
use Tilttek\BadgesBundle\Tests\Unit\Fixture\MemoryLogger;

#[CoversClass(ClaimOnSignIn::class)]
#[CoversClass(ScanDesk::class)]
final class ClaimOnSignInTest extends TestCase
{
    private Badges $badges;

    private EventDispatcher $dispatcher;

    private ScanDesk $desk;

    private Session $session;

    private MemoryLogger $logger;

    #[Override]
    protected function setUp(): void
    {
        $clock = new Clock();
        $this->badges = Kit::badges($clock);
        $this->dispatcher = new EventDispatcher();
        $codes = new ScanCodes($this->badges, str_repeat('k', 32), $clock);
        $this->desk = new ScanDesk($codes, $this->dispatcher, $clock);
        $this->session = new Session(new MockArraySessionStorage());
        $this->logger = new MemoryLogger();
        $this->desk->keep($this->session, $codes->of('met'));
    }

    public function testTheBadgeScannedBeforeIsGivenOnSignIn(): void
    {
        $this->signIn('1');

        self::assertTrue($this->badges->has(ResourceReference::of('member', '1'), 'met'));
        self::assertFalse($this->session->has(ScanDesk::SESSION_KEY));
    }

    public function testASignInNotFinishedKeepsTheCode(): void
    {
        $this->signIn(null);

        self::assertTrue($this->session->has(ScanDesk::SESSION_KEY));
    }

    public function testAClientWithoutASessionStartsNone(): void
    {
        $request = Request::create('/api');
        $session = new Session(new MockArraySessionStorage());
        $request->setSession($session);
        $this->signIn('1', $request);

        self::assertFalse($this->badges->has(ResourceReference::of('member', '1'), 'met'));
        self::assertFalse($session->isStarted());
        self::assertSame([], $this->logger->lines);
    }

    public function testAFailureIsLoggedAndTheSignInGoesOn(): void
    {
        $this->dispatcher->addListener(BadgeAwarded::class, static fn (): never => throw new LogicException('The mail server is down.'));
        $this->signIn('1');

        self::assertCount(1, $this->logger->lines);
        self::assertSame('error', $this->logger->lines[0][0]);
        self::assertInstanceOf(LogicException::class, $this->logger->lines[0][2]['exception'] ?? null);
        self::assertTrue($this->session->has(ScanDesk::SESSION_KEY));
    }

    public function testAFailureWithoutALoggerDoesNotStopTheSignIn(): void
    {
        $this->dispatcher->addListener(BadgeAwarded::class, static fn (): never => throw new LogicException('The mail server is down.'));
        $this->signIn('1', logged: false);

        self::assertTrue($this->session->has(ScanDesk::SESSION_KEY));
    }

    public function testAKeptCodeThatGivesNothingIsForgotten(): void
    {
        $this->desk->keep($this->session, 'replaced');

        self::assertNull($this->desk->claim($this->session, ResourceReference::of('member', '1')));
        self::assertFalse($this->session->has(ScanDesk::SESSION_KEY));
    }

    #[DataProvider('spoiled')]
    public function testASessionThatHoldsSomethingElseGivesNothing(mixed $kept): void
    {
        $this->session->set(ScanDesk::SESSION_KEY, $kept);

        self::assertNull($this->desk->claim($this->session, ResourceReference::of('member', '1')));
    }

    /**
     * @return iterable<string, array{mixed}>
     */
    public static function spoiled(): iterable
    {
        yield 'nothing' => [null];
        yield 'a text' => ['code'];
        yield 'no moment' => [['code' => 'x']];
        yield 'no code' => [['at' => 1]];
        yield 'a code that is not one' => [['code' => 1, 'at' => 1]];
        yield 'a moment that is not one' => [['code' => 'x', 'at' => '1']];
    }

    private function signIn(?string $member, ?Request $request = null, bool $logged = true): void
    {
        if (!$request instanceof Request) {
            $request = Request::create('/sign-in', 'POST', cookies: [$this->session->getName() => 'id']);
            $request->setSession($this->session);
        }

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

        $user = new InMemoryUser('ann', null);
        $event = new LoginSuccessEvent(self::createStub(AuthenticatorInterface::class), new SelfValidatingPassport(new UserBadge('ann')), new UsernamePasswordToken($user, 'main'), $request, null, 'main');
        new ClaimOnSignIn($this->desk, $resolver, $logged ? $this->logger : null)($event);
    }
}
