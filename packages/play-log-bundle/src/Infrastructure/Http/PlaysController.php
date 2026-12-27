<?php

declare(strict_types=1);

namespace Tilttek\PlayLogBundle\Infrastructure\Http;

use Symfony\Component\HttpFoundation\HeaderUtils;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Tilttek\PlayLog\Play;
use Tilttek\PlayLog\PlayQuery;
use Tilttek\PlayLogBundle\Application\Contract\PlayerAccess;
use Tilttek\PlayLogBundle\Application\PlayReader;

/**
 * What a member reads: their plays, those they logged, those of their groups, one of them, and the file they take home.
 */
final readonly class PlaysController
{
    public const string CSS = 'tilttek_play_log_css';

    public const string INDEX = 'tilttek_play_log_index';

    public const string RECORDED = 'tilttek_play_log_recorded';

    public const string GROUP = 'tilttek_play_log_group';

    public const string SHOW = 'tilttek_play_log_play';

    public const string EXPORT = 'tilttek_play_log_export';

    /** The plays one page of a list shows. */
    private const int LISTED = 25;

    private const string STYLE = <<<'CSS'
        .tilttek-play-log__nav ul, .tilttek-play-log__actions { display: flex; flex-wrap: wrap; align-items: center; gap: .5rem 1rem; list-style: none; padding: 0; }
        .tilttek-play-log__nav a, .tilttek-play-log__actions a { display: inline-block; min-block-size: 24px; }
        .tilttek-play-log__plays { list-style: none; padding: 0; }
        .tilttek-play-log__plays > li { margin-block: 1rem; overflow-wrap: anywhere; }
        .tilttek-play-log__table { overflow-x: auto; }
        .tilttek-play-log__table table { border-collapse: collapse; }
        .tilttek-play-log__table :is(th, td) { padding: .25rem .75rem; text-align: start; border-block-end: 1px solid; }
        .tilttek-play-log__seats { border: 0; padding: 0; margin: 0; }
        .tilttek-play-log__seat { display: flex; flex-wrap: wrap; align-items: end; gap: .5rem 1rem; margin-block: .75rem; }

        CSS;

    public function __construct(
        private Screens $screens,
        private PlayReader $reader,
        private PlayLines $lines,
        private PlayExport $export,
        private PlayerAccess $access,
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
     * The plays where the member holds a seat they confirmed.
     */
    public function index(Request $request): Response
    {
        return $this->list($request, 'index', PlayQuery::ofMember($this->screens->member()), self::INDEX);
    }

    public function recorded(Request $request): Response
    {
        return $this->list($request, 'recorded', PlayQuery::recordedBy($this->screens->member()), self::RECORDED);
    }

    public function group(Request $request, string $group): Response
    {
        $name = $this->access->groups($this->screens->member())[$group] ?? throw new NotFoundHttpException('No such group.');

        return $this->list($request, 'group', PlayQuery::ofGroup($group), self::GROUP, ['group' => $group], $name);
    }

    public function show(Request $request, string $play): Response
    {
        $member = $this->screens->member();
        $read = $this->screens->found(fn (): Play => $this->reader->play($play, $member));

        return $this->screens->render($request, 'play.html.twig', ['play' => $this->lines->of([$read], $member)[0]]);
    }

    /**
     * The plays of the member, to take home, of the period of the address when it has one.
     */
    public function export(Request $request, string $format): Response
    {
        $member = $this->screens->member();
        $query = Period::of($request)->narrow(PlayQuery::ofMember($member));
        $csv = 'csv' === $format;

        return Screens::private(new Response($csv ? $this->export->csv($query, $member) : $this->export->json($query, $member), Response::HTTP_OK, [
            'Content-Type' => $csv ? 'text/csv; charset=UTF-8' : 'application/json',
            'Content-Disposition' => HeaderUtils::makeDisposition(HeaderUtils::DISPOSITION_ATTACHMENT, 'plays.'.$format),
            'X-Content-Type-Options' => 'nosniff',
        ]));
    }

    /**
     * @param array<string, string> $parameters
     */
    private function list(Request $request, string $current, PlayQuery $query, string $route, array $parameters = [], ?string $group = null): Response
    {
        $member = $this->screens->member();
        $period = Period::of($request);
        $query = $period->narrow($query);
        $paging = Paging::of($request, max(0, $this->reader->count($query)), self::LISTED);

        return $this->screens->render($request, 'index.html.twig', [
            'current' => $current,
            'route' => $route,
            'parameters' => $parameters,
            'group' => $group,
            'period' => $period,
            'paging' => $paging,
            'plays' => 0 === $paging->count ? [] : $this->lines->of($this->reader->page($query, $member, $paging->offset(), $paging->size), $member),
        ]);
    }
}
