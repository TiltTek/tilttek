<?php

declare(strict_types=1);

namespace Tilttek\PlayLogBundle\Infrastructure\Http;

use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Tilttek\PlayLog\Exception\PlayConflict;
use Tilttek\PlayLog\Play;
use Tilttek\PlayLog\PlayLog;
use Tilttek\PlayLog\PlayQuery;
use Tilttek\PlayLogBundle\Application\PlayReader;

/**
 * The seats others gave the member: they confirm each or decline it, and may lift a refusal.
 */
final readonly class SeatsController
{
    public const string PENDING = 'tilttek_play_log_pending';

    public const string DECLINED = 'tilttek_play_log_declined';

    public const string CONFIRM = 'tilttek_play_log_confirm';

    public const string DECLINE = 'tilttek_play_log_decline';

    public const string LIFT = 'tilttek_play_log_lift';

    private const int LISTED = 25;

    public function __construct(
        private Screens $screens,
        private PlayLog $log,
        private PlayReader $reader,
        private PlayLines $lines,
    ) {
    }

    public function pending(Request $request): Response
    {
        return $this->list($request, 'pending', PlayQuery::pendingFor($this->screens->member()));
    }

    public function declined(Request $request): Response
    {
        return $this->list($request, 'declined', PlayQuery::declinedBy($this->screens->member()));
    }

    /**
     * The member agrees to the readers the page showed: when another group reads the play since, they are asked again.
     */
    public function confirm(Request $request, string $play): RedirectResponse
    {
        $member = $this->screens->member();
        $shown = $request->request->getString('readers');

        return $this->answer($request, $play, $member, function (Play $read) use ($shown, $play, $member): void {
            if ($shown !== $this->lines->of([$read], $member)[0]->readers) {
                throw PlayConflict::changed($play);
            }

            $this->log->confirm($play, $member, $read->version);
        }, self::PENDING);
    }

    public function decline(Request $request, string $play): RedirectResponse
    {
        $member = $this->screens->member();

        return $this->answer($request, $play, $member, fn (): Play => $this->log->decline($play, $member), self::PENDING);
    }

    public function lift(Request $request, string $play): RedirectResponse
    {
        $member = $this->screens->member();

        return $this->answer($request, $play, $member, fn (): Play => $this->log->lift($play, $member), self::DECLINED);
    }

    /**
     * @param callable(Play): mixed $change given the play as the member reads it
     */
    private function answer(Request $request, string $play, string $member, callable $change, string $route): RedirectResponse
    {
        return $this->screens->act($request, function () use ($play, $member, $change): void {
            // A play the member may not read is not found, rather than refused.
            $change($this->reader->play($play, $member));
        }, [$route, []]);
    }

    private function list(Request $request, string $current, PlayQuery $query): Response
    {
        $member = $this->screens->member();
        $paging = Paging::of($request, max(0, $this->reader->count($query)), self::LISTED);

        return $this->screens->render($request, 'seats.html.twig', [
            'current' => $current,
            'paging' => $paging,
            'plays' => 0 === $paging->count ? [] : $this->lines->of($this->reader->page($query, $member, $paging->offset(), $paging->size), $member),
        ]);
    }
}
