<?php

declare(strict_types=1);

namespace Tilttek\CosplayContestBundle\Infrastructure\Http;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Tilttek\CosplayContest\Entry;
use Tilttek\CosplayContestBundle\Application\PublicPoll;

/**
 * The vote of the public: the page the QR code of a badge opens, and its answer. It asks no account.
 */
final readonly class VoteController
{
    public const string VOTE = 'tilttek_cosplay_contest_vote';

    public const string CAST = 'tilttek_cosplay_contest_cast';

    private const int CODE = 200;

    public function __construct(
        private Screens $screens,
        private PublicPoll $poll,
    ) {
    }

    /**
     * The code comes in the address of the QR code; it goes in the form, and the page tells no other site its address.
     * "no-referrer" would hide the origin of the form too, which a check of the origin refuses.
     */
    public function vote(Request $request, string $contest): Response
    {
        $show = $this->screens->show($contest);
        $isOpen = $this->poll->isOpen($show);
        $response = $this->screens->render($request, 'vote.html.twig', $show, [
            'voting' => $isOpen,
            'badge' => mb_substr(mb_scrub($request->query->getString('badge'), 'UTF-8'), 0, self::CODE, 'UTF-8'),
            'entries' => $isOpen ? array_map(static fn (string $id): Entry => $show->registrations->entry($id), $this->poll->ballot($show)?->entries() ?? []) : [],
        ]);
        $response->headers->set('Referrer-Policy', 'same-origin');

        return $response;
    }

    /**
     * Refused, the vote is asked again without the code: an address never holds one the form sent.
     */
    public function cast(Request $request, string $contest): Response
    {
        $show = $this->screens->show($contest);

        return $this->screens->act($request, function () use ($show, $request): null {
            $this->poll->cast($show, trim($request->request->getString('badge')), $request->request->getString('entry'));

            return null;
        }, self::VOTE, ['contest' => $contest]);
    }
}
