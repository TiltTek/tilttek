<?php

declare(strict_types=1);

namespace Tilttek\CosplayContestBundle\Infrastructure\Http;

use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Tilttek\CosplayContestBundle\Application\NewId;
use Tilttek\CosplayContestBundle\Application\Stage;

/**
 * The running order: drawn, changed by hand, published.
 */
final readonly class StageController
{
    public const string ORDER = 'tilttek_cosplay_contest_order';

    public const string DRAW = 'tilttek_cosplay_contest_draw';

    public const string MOVE = 'tilttek_cosplay_contest_move';

    public const string SCRATCH = 'tilttek_cosplay_contest_scratch';

    public const string PUBLISH = 'tilttek_cosplay_contest_publish';

    public function __construct(
        private Screens $screens,
        private Stage $stage,
    ) {
    }

    public function order(Request $request, string $contest): Response
    {
        return $this->screens->render($request, 'order.html.twig', $this->screens->run($contest), ['drawn' => NewId::key()]);
    }

    public function draw(Request $request, string $contest): RedirectResponse
    {
        $this->screens->run($contest);

        return $this->screens->act($request, function () use ($contest, $request): null {
            $this->stage->draw($contest, $request->request->getString('seed'), $this->number($request, 'break', 3_600));

            return null;
        }, self::ORDER, ['contest' => $contest]);
    }

    public function move(Request $request, string $contest): RedirectResponse
    {
        $this->screens->run($contest);

        return $this->screens->act($request, function () use ($contest, $request): null {
            $this->stage->move($contest, $request->request->getString('entry'), $this->number($request, 'position', 5_000));

            return null;
        }, self::ORDER, ['contest' => $contest]);
    }

    public function scratch(Request $request, string $contest): RedirectResponse
    {
        $this->screens->run($contest);

        return $this->screens->act($request, function () use ($contest, $request): null {
            $this->stage->scratch($contest, $request->request->getString('entry'));

            return null;
        }, self::ORDER, ['contest' => $contest]);
    }

    public function publish(Request $request, string $contest): RedirectResponse
    {
        $this->screens->run($contest);

        return $this->screens->act($request, function () use ($contest, $request): null {
            $this->stage->publish($contest, '1' === $request->request->getString('published'));

            return null;
        }, self::ORDER, ['contest' => $contest]);
    }

    /**
     * A whole number as a form gives it; one past the bound, which the library refuses, when it is not one.
     */
    private function number(Request $request, string $field, int $max): int
    {
        $value = $request->request->getString($field);

        return 1 === preg_match('/^\d{1,5}$/D', $value) ? (int) $value : $max + 1;
    }
}
