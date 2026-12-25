<?php

declare(strict_types=1);

namespace Tilttek\SessionSchedulerBundle\Infrastructure\Http;

use SensitiveParameter;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Tilttek\SessionScheduler\SessionScheduler;
use Tilttek\SessionSchedulerBundle\Application\CalendarFeeds;
use Tilttek\SessionSchedulerBundle\Application\ScheduleReader;
use Tilttek\SessionSchedulerBundle\Application\SeriesSession;
use Tilttek\SessionSchedulerBundle\Application\SessionCalendar;

/**
 * The secret address of a member's sessions, for their calendar application, and the iCalendar file it gives. A secret
 * malformed, unknown or revoked is answered 404, as any address that does not exist.
 */
final readonly class CalendarController
{
    public const string SHOW = 'tilttek_session_scheduler_calendar';

    public const string ISSUE = 'tilttek_session_scheduler_calendar_issue';

    public const string REVOKE = 'tilttek_session_scheduler_calendar_revoke';

    public const string FEED = 'tilttek_session_scheduler_feed';

    public function __construct(
        private Screens $screens,
        private CalendarFeeds $feeds,
        private ScheduleReader $reader,
        private ScheduleLines $lines,
        private UrlGeneratorInterface $urls,
    ) {
    }

    public function show(Request $request): Response
    {
        return $this->screens->render($request, 'calendar.html.twig', ['givenAt' => $this->feeds->givenAt($this->screens->member()), 'address' => null]);
    }

    /**
     * Draws a new address and shows it, once: it is not kept, so the page answers the form itself.
     */
    public function issue(Request $request): Response
    {
        $member = $this->screens->member();
        $this->screens->checkToken($request);
        $secret = $this->feeds->issue($member);

        return $this->screens->render($request, 'calendar.html.twig', [
            'givenAt' => $this->feeds->givenAt($member),
            'address' => $this->urls->generate(self::FEED, ['secret' => $secret], UrlGeneratorInterface::ABSOLUTE_URL),
        ]);
    }

    public function revoke(Request $request): RedirectResponse
    {
        $member = $this->screens->member();

        return $this->screens->act($request, function () use ($member): void {
            $this->feeds->revoke($member);
        }, self::SHOW, []);
    }

    public function feed(Request $request, #[SensitiveParameter] string $secret): Response
    {
        $member = $this->feeds->memberOf($secret);

        if (null === $member) {
            return $this->closed(new Response('', Response::HTTP_NOT_FOUND));
        }

        $sessions = $this->reader->calendar($member, SessionScheduler::MAX_READ);
        $titles = [];

        foreach ($sessions as $read) {
            $titles[$read->series->campaign] ??= $this->lines->campaign($read->series->campaign);
        }

        $response = $this->closed(new Response());
        $response->setEtag(hash('sha256', implode("\n", [
            $request->getSchemeAndHttpHost(),
            ...array_map(static fn (SeriesSession $read): string => $read->session->id.' '.$read->session->version.' '.$titles[$read->series->campaign], $sessions),
        ])));

        if ($response->isNotModified($request)) {
            return $response;
        }

        $response->headers->set('Content-Type', 'text/calendar; charset=UTF-8');
        $response->headers->set('Content-Disposition', 'inline; filename="sessions.ics"');
        $response->setContent(SessionCalendar::file(
            $sessions,
            $this->reader->now(),
            static fn (SeriesSession $read): string => $titles[$read->series->campaign],
            fn (SeriesSession $read): string => $this->urls->generate(SessionsController::SHOW, ['session' => $read->session->id], UrlGeneratorInterface::ABSOLUTE_URL),
        ));

        return $response;
    }

    /**
     * For the member's own application only: no shared cache keeps the answer, no robot indexes it, and no page learns the
     * address.
     */
    private function closed(Response $response): Response
    {
        $response->setPrivate();
        $response->headers->addCacheControlDirective('no-cache');
        $response->headers->set('X-Robots-Tag', 'noindex, nofollow');
        $response->headers->set('Referrer-Policy', 'no-referrer');
        $response->headers->set('X-Content-Type-Options', 'nosniff');

        return $response;
    }
}
