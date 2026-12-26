<?php

declare(strict_types=1);

namespace Tilttek\CosplayContestBundle\Infrastructure\Http;

use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Tilttek\CosplayContestBundle\Application\Ceremony;
use Tilttek\CosplayContestBundle\Application\JuryRoom;
use Tilttek\CosplayContestBundle\Application\PublicPoll;

/**
 * The awards as the organisers read them before the ceremony, announced or taken back.
 */
final readonly class AwardsController
{
    public const string AWARDS = 'tilttek_cosplay_contest_awards';

    public const string ANNOUNCE = 'tilttek_cosplay_contest_announce';

    public const string RETRACT = 'tilttek_cosplay_contest_retract';

    public function __construct(
        private Screens $screens,
        private Ceremony $ceremony,
        private JuryRoom $jury,
        private PublicPoll $poll,
    ) {
    }

    public function awards(Request $request, string $contest): Response
    {
        $show = $this->screens->run($contest);

        return $this->screens->render($request, 'awards.html.twig', $show, [
            'preview' => $this->ceremony->preview($show),
            'standings' => $this->jury->standings($show),
            'count' => $this->poll->count($show),
            'may_announce' => $this->ceremony->mayAnnounce($show),
        ]);
    }

    public function announce(Request $request, string $contest): RedirectResponse
    {
        $this->screens->run($contest);

        return $this->screens->act($request, function () use ($contest): null {
            $this->ceremony->announce($contest);

            return null;
        }, self::AWARDS, ['contest' => $contest]);
    }

    public function retract(Request $request, string $contest): RedirectResponse
    {
        $this->screens->run($contest);

        return $this->screens->act($request, function () use ($contest): null {
            $this->ceremony->retract($contest);

            return null;
        }, self::AWARDS, ['contest' => $contest]);
    }
}
