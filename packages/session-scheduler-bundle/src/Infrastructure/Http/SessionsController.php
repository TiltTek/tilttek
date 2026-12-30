<?php

declare(strict_types=1);

namespace Tilttek\SessionSchedulerBundle\Infrastructure\Http;

use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Tilttek\SessionScheduler\Session;
use Tilttek\SessionScheduler\SessionScheduler;
use Tilttek\SessionSchedulerBundle\Application\ScheduleChanges;
use Tilttek\SessionSchedulerBundle\Application\ScheduleReader;
use Tilttek\SessionSchedulerBundle\Application\SeriesSession;

/**
 * The sessions of a member: those to come, one of them, and what they answer. The game master cancels one here, and marks
 * it held once it has started.
 */
final readonly class SessionsController
{
    public const string CSS = 'tilttek_session_scheduler_css';

    public const string INDEX = 'tilttek_session_scheduler_index';

    public const string SHOW = 'tilttek_session_scheduler_session';

    public const string CONFIRM = 'tilttek_session_scheduler_confirm';

    public const string ABSENT = 'tilttek_session_scheduler_absent';

    public const string HOLD = 'tilttek_session_scheduler_hold';

    public const string CANCEL = 'tilttek_session_scheduler_cancel';

    /** The sessions one page of the list shows. */
    private const int LISTED = 20;

    private const string STYLE = <<<'CSS'
        .tilttek-session-scheduler__nav ul, .tilttek-session-scheduler__actions { display: flex; flex-wrap: wrap; align-items: center; gap: .5rem 1rem; list-style: none; padding: 0; }
        .tilttek-session-scheduler__nav a, .tilttek-session-scheduler__actions a { display: inline-block; min-block-size: 24px; }
        .tilttek-session-scheduler__list { list-style: none; padding: 0; }
        .tilttek-session-scheduler__list > li { margin-block: 1rem; overflow-wrap: anywhere; }
        .tilttek-session-scheduler__address { overflow-wrap: anywhere; }

        CSS;

    /**
     * @param bool $proposes whether dates are put to the members
     */
    public function __construct(
        private Screens $screens,
        private ScheduleReader $reader,
        private ScheduleChanges $changes,
        private ScheduleLines $lines,
        private bool $proposes,
    ) {
    }

    public function css(): Response
    {
        $response = new Response(self::STYLE, Response::HTTP_OK, ['Content-Type' => 'text/css; charset=UTF-8', 'X-Content-Type-Options' => 'nosniff']);
        $response->setPublic();
        $response->setMaxAge(86_400);

        return $response;
    }

    public function index(Request $request): Response
    {
        $member = $this->screens->member();
        $paging = Paging::of($request, max(0, $this->reader->countComing($member)), self::LISTED);

        return $this->screens->render($request, 'index.html.twig', [
            'paging' => $paging,
            'sessions' => $this->lines->sessions($this->reader->coming($member, $paging->offset(), $paging->size), $member),
        ]);
    }

    public function show(Request $request, string $session): Response
    {
        $member = $this->screens->member();
        $read = $this->screens->found(fn (): SeriesSession => $this->reader->session($session, $member));

        return $this->screens->render($request, 'session.html.twig', [
            'session' => $this->lines->session($read, $member, $this->reader->sameDay($read)),
            'attendees' => $this->lines->attendees($read, $member),
            'notice' => $read->series->notice,
            'seated' => $read->series->gameMaster === $member || \in_array($member, $read->series->players, true),
            'proposes' => $this->proposes,
        ]);
    }

    public function confirm(Request $request, string $session): RedirectResponse
    {
        return $this->act($request, $session, static fn (SessionScheduler $scheduler, string $member): Session => $scheduler->confirm($session, $member), 'reply');
    }

    public function absent(Request $request, string $session): RedirectResponse
    {
        return $this->act($request, $session, static fn (SessionScheduler $scheduler, string $member): Session => $scheduler->absent($session, $member), 'reply');
    }

    public function hold(Request $request, string $session): RedirectResponse
    {
        return $this->act($request, $session, static fn (SessionScheduler $scheduler, string $member): Session => $scheduler->hold($session, $member), 'held');
    }

    public function cancel(Request $request, string $session): RedirectResponse
    {
        $this->screens->member();

        if ('1' !== $request->request->getString('confirm')) {
            return $this->screens->redirect(self::SHOW, ['session' => $session, 'refused' => 'unconfirmed']);
        }

        return $this->act($request, $session, static fn (SessionScheduler $scheduler, string $member): Session => $scheduler->cancel($session, $member), 'refused', $request->request->getInt('version'));
    }

    /**
     * @param callable(SessionScheduler, string): Session $change
     * @param ?int                                        $shown  the version of the session the page showed, when the
     *                                                            change is refused on another
     */
    private function act(Request $request, string $session, callable $change, string $refused, ?int $shown = null): RedirectResponse
    {
        $member = $this->screens->member();

        return $this->screens->act($request, function () use ($session, $member, $change, $shown): void {
            // A session of another table is not found, rather than refused.
            $this->reader->session($session, $member);
            $made = static fn (SessionScheduler $scheduler): Session => $change($scheduler, $member);
            null === $shown ? $this->changes->make($made) : $this->changes->makeOn($session, $shown, $made);
        }, self::SHOW, ['session' => $session], $refused);
    }
}
