<?php

declare(strict_types=1);

namespace Tilttek\CosplayContestBundle\Infrastructure\Http;

use Psr\Clock\ClockInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Tilttek\CosplayContest\Entry;
use Tilttek\CosplayContestBundle\Application\Contract\ContestAccess;
use Tilttek\CosplayContestBundle\Application\Contract\ShowStore;
use Tilttek\CosplayContestBundle\Application\PublicPoll;

/**
 * The contests everybody reads: the list, and the page of one with its divisions, its running order and its awards.
 */
final readonly class ContestsController
{
    public const string CSS = 'tilttek_cosplay_contest_css';

    public const string INDEX = 'tilttek_cosplay_contest_index';

    public const string SHOW = 'tilttek_cosplay_contest_show';

    private const int LISTED = 25;

    /** How many contests not published yet are looked at, the latest first. */
    private const int DRAFTS = 100;

    private const string STYLE = <<<'CSS'
        .tilttek-cosplay-contest__nav ul, .tilttek-cosplay-contest__actions { display: flex; flex-wrap: wrap; align-items: center; gap: .5rem 1rem; list-style: none; padding: 0; }
        .tilttek-cosplay-contest__nav a, .tilttek-cosplay-contest__actions a { display: inline-block; min-block-size: 24px; }
        .tilttek-cosplay-contest li { margin-block: .5rem; overflow-wrap: anywhere; }
        .tilttek-cosplay-contest__table { overflow-x: auto; }
        .tilttek-cosplay-contest__table table { border-collapse: collapse; }
        .tilttek-cosplay-contest__table :is(th, td) { padding: .25rem .75rem; text-align: start; vertical-align: top; border-block-end: 1px solid; }
        .tilttek-cosplay-contest__line { display: flex; flex-wrap: wrap; align-items: end; gap: .5rem 1rem; margin-block: .75rem; }
        .tilttek-cosplay-contest__line input[type="number"] { inline-size: 6rem; }

        CSS;

    public function __construct(
        private Screens $screens,
        private ShowStore $shows,
        private ContestAccess $access,
        private PublicPoll $poll,
        private People $people,
        private ClockInterface $clock,
    ) {
    }

    public function css(): Response
    {
        $response = new Response(self::STYLE, Response::HTTP_OK, ['Content-Type' => 'text/css; charset=UTF-8', 'X-Content-Type-Options' => 'nosniff']);
        $response->setPublic();
        $response->setMaxAge(86_400);

        return $response;
    }

    /**
     * The published contests, and to a member those they run that are not yet.
     */
    public function index(Request $request): Response
    {
        $member = $this->access->member();
        $creates = null !== $member && $this->access->creates($member);
        $drafts = null === $member ? [] : array_filter($this->shows->names(false, 0, self::DRAFTS), fn (int|string $id): bool => $this->access->organizes($member, (string) $id), \ARRAY_FILTER_USE_KEY);
        $paging = Paging::of($request, max(0, $this->shows->count(true)), self::LISTED);
        $contests = $this->shows->names(true, max(0, $paging->offset()), self::LISTED);

        return $this->screens->render($request, 'index.html.twig', null, ['contests' => $contests, 'drafts' => $drafts, 'creates' => $creates, 'paging' => $paging]);
    }

    public function show(Request $request, string $contest): Response
    {
        $show = $this->screens->show($contest);
        $member = $this->access->member();
        $mine = null === $member ? [] : array_values(array_filter($show->registrations->all(), static fn (Entry $entry): bool => $show->isOf($entry, $member)));

        return $this->screens->render($request, 'contest.html.twig', $show, [
            'open' => $show->contest->isOpenAt($this->clock->now()),
            'voting' => $this->poll->isOpen($show),
            'mine' => $mine,
            'names' => $this->people->names(array_merge(...array_map(static fn (Entry $entry): array => $entry->contestants, $mine))),
        ]);
    }
}
