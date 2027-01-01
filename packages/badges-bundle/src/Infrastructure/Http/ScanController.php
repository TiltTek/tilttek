<?php

declare(strict_types=1);

namespace Tilttek\BadgesBundle\Infrastructure\Http;

use DateTimeImmutable;
use Phil\Resource\ResourceReference;
use Psr\Clock\ClockInterface;
use SensitiveParameter;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Security\Csrf\CsrfToken;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;
use Tilttek\Badges\Badge;
use Tilttek\Badges\Badges;
use Tilttek\Badges\ScanCodes;
use Tilttek\Badges\Scanned;
use Tilttek\BadgesBundle\Application\Contract\MemberResolver;
use Tilttek\BadgesBundle\Infrastructure\Scan\ScanAttempts;
use Tilttek\BadgesBundle\Infrastructure\Scan\ScanDesk;
use Twig\Environment;

/**
 * Where the QR code of a badge leads:
 *
 * - `GET /badges/scan/{code}`: the badge and a button to receive it, or a word that the member holds it;
 * - `POST /badges/scan/{code}`: gives it to the member; a visitor's request waits in their session while they sign in
 *   or create their account.
 *
 * A code that gives nothing answers the same 404 whatever the reason, and too many of them 429. No answer is cached.
 */
final readonly class ScanController
{
    public const string SCREEN = 'tilttek_badges_scan';

    public const string RECEIVE = 'tilttek_badges_scan_receive';

    public const string TOKEN = 'tilttek_badges_scan';

    public function __construct(
        private ScanCodes $codes,
        private ScanDesk $desk,
        private ScanAttempts $attempts,
        private Badges $badges,
        private MemberResolver $members,
        private CsrfTokenManagerInterface $tokens,
        private UrlGeneratorInterface $urls,
        private Environment $twig,
        private ClockInterface $clock,
        private string $signInRoute,
        private string $layout,
    ) {
    }

    public function screen(Request $request, #[SensitiveParameter] string $code): Response
    {
        $member = $this->members->current();
        $blocked = $this->attempts->blockedUntil($request, $member);

        if ($blocked instanceof DateTimeImmutable) {
            return $this->blocked($blocked);
        }

        $badge = $this->codes->find($code);

        if (!$badge instanceof Badge) {
            return $this->nothing($request, $member);
        }

        $held = $member instanceof ResourceReference && $this->badges->has($member, $badge->code);

        return $this->render($held ? 'held' : 'offered', Response::HTTP_OK, ['badge' => $badge, 'code' => $code, 'visitor' => !$member instanceof ResourceReference]);
    }

    public function receive(Request $request, #[SensitiveParameter] string $code): Response
    {
        if (!$this->tokens->isTokenValid(new CsrfToken(self::TOKEN, $request->request->getString('_token')))) {
            throw new AccessDeniedHttpException('The form has expired; scan the code again.');
        }

        $member = $this->members->current();
        $blocked = $this->attempts->blockedUntil($request, $member);

        if ($blocked instanceof DateTimeImmutable) {
            return $this->blocked($blocked);
        }

        if (!$member instanceof ResourceReference) {
            if (!$this->codes->find($code) instanceof Badge) {
                return $this->nothing($request, null);
            }

            $this->desk->keep($request->getSession(), $code);

            return $this->closed(new RedirectResponse($this->urls->generate($this->signInRoute), Response::HTTP_SEE_OTHER));
        }

        if (!$this->desk->redeem($member, $code) instanceof Scanned) {
            return $this->nothing($request, $member);
        }

        return $this->closed(new RedirectResponse($this->urls->generate(self::SCREEN, ['code' => $code]), Response::HTTP_SEE_OTHER));
    }

    private function nothing(Request $request, ?ResourceReference $member): Response
    {
        $this->attempts->failed($request, $member);

        return $this->render('nothing', Response::HTTP_NOT_FOUND);
    }

    private function blocked(DateTimeImmutable $until): Response
    {
        $response = $this->render('blocked', Response::HTTP_TOO_MANY_REQUESTS);
        $response->headers->set('Retry-After', (string) max(1, $until->getTimestamp() - $this->clock->now()->getTimestamp()));

        return $response;
    }

    /**
     * @param array<string, mixed> $context
     */
    private function render(string $state, int $status, array $context = []): Response
    {
        return $this->closed(new Response($this->twig->render('@TilttekBadges/scan.html.twig', ['layout' => $this->layout, 'state' => $state] + $context), $status));
    }

    /**
     * The address holds the code: it is kept by no cache or search engine, and given to no other site.
     */
    private function closed(Response $response): Response
    {
        $response->headers->addCacheControlDirective('no-store');
        $response->headers->set('X-Robots-Tag', 'noindex');
        $response->headers->set('Referrer-Policy', 'same-origin');

        return $response;
    }
}
