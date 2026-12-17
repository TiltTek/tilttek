<?php

declare(strict_types=1);

namespace Tilttek\TableSafetyBundle\Infrastructure\Http;

use DateMalformedStringException;
use DateTimeImmutable;
use Phil\Resource\ResourceReference;
use Psr\Clock\ClockInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\Exception\TooManyRequestsHttpException;
use Symfony\Component\RateLimiter\RateLimiterFactoryInterface;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Tilttek\TableSafety\Exception\NotGameMaster;
use Tilttek\TableSafety\Exception\StaleCheckIn;
use Tilttek\TableSafety\Exception\ToolNotEnabled;
use Tilttek\TableSafety\Signal\Signal;
use Tilttek\TableSafety\Signal\SignalKind;
use Tilttek\TableSafety\TableSafety;
use Tilttek\TableSafetyBundle\Infrastructure\Mercure\SignalSubscriptions;

/**
 * The table's screen during play and its signals:
 *
 * - `GET /table-safety/{table}`: what the table agreed, its tools, the signals the table sees, and a button per
 *   signal — plain forms that work without JavaScript;
 * - `POST /table-safety/{table}/signals`: raises a signal, then returns to the screen, or answers the JSON of the signal
 *   to a script; a participant who raises more than the cadence allows is answered 429. An answer sends the check-in
 *   its form showed, `check_in`: one to a check-in that is over, or past the answers a participant gives to one
 *   check-in, is refused — 409 to a script, the screen with the reason otherwise;
 * - `GET /table-safety/{table}/signals?after=…`: the signals the viewer sees, after a moment, as JSON;
 * - `POST /table-safety/{table}/signals/{id}/acknowledge`: the game master marks a signal as seen;
 * - `GET /table-safety/{table}/subscription[?game-master=1]`: renews the viewer's subscription to the hub, their role
 *   checked again, and answers the hub's URL and how many seconds it lasts, as JSON.
 */
final readonly class TableController
{
    public const string SCREEN = 'tilttek_table_safety_table';

    public const string RAISE = 'tilttek_table_safety_raise';

    public const string FEED = 'tilttek_table_safety_signals';

    public const string ACKNOWLEDGE = 'tilttek_table_safety_acknowledge';

    public const string SUBSCRIPTION = 'tilttek_table_safety_subscription';

    /** Why an answer was refused: its check-in is over. */
    public const string OVER = 'check-in-over';

    /** Why an answer was refused: the participant gave every answer they may to its check-in. */
    public const string ANSWERED = 'check-in-answered';

    public function __construct(
        private Screens $screens,
        private TableSafety $safety,
        private ClockInterface $clock,
        private UrlGeneratorInterface $urls,
        private Views $views,
        private SignalSubscriptions $subscriptions,
        private ?RateLimiterFactoryInterface $cadence = null,
        private ?RateLimiterFactoryInterface $answers = null,
    ) {
    }

    public function screen(Request $request, string $table): Response
    {
        $reference = $this->screens->table($table);
        $this->screens->participant($reference);
        $gameMaster = $this->screens->isGameMaster($reference);

        return $this->screens->render('@TilttekTableSafety/table.html.twig', [
            'table' => $reference->toString(),
            'game_master' => $gameMaster,
            'tools' => $this->safety->settings($reference)->tools,
            'signal_kinds' => $this->views->signalKinds($reference, $gameMaster),
            'agreement' => $this->views->agreement($reference, $request->getLocale(), $gameMaster),
            'signals' => $this->safety->signals($reference, false),
            'check_in_id' => $this->safety->lastCheckIn($reference)?->id,
            'refused' => self::refusal($request),
            'live' => $this->views->live($reference, false, $this->subscriptions->subscribe($reference, false), $this->subscriptions->renewIn()),
        ]);
    }

    public function raise(Request $request, string $table): Response
    {
        $reference = $this->screens->table($table);
        $participant = $this->screens->participant($reference);
        $this->screens->assertToken($request, Screens::SIGNAL_TOKEN);
        $this->assertCadence($reference, $participant);
        $kind = SignalKind::tryFrom($request->request->getString('kind')) ?? throw new BadRequestHttpException('No such signal.');
        $checkIn = $kind->isAnswer() ? $request->request->getString('check_in') : '';
        $route = 'game-master' === $request->request->getString('return') && $this->screens->isGameMaster($reference) ? GameMasterController::SCREEN : self::SCREEN;

        // Only an answer to the last check-in uses up the participant's answers; one to an older check-in is refused below.
        if ($this->safety->lastCheckIn($reference)?->id === $checkIn && !$this->admitsAnswer($reference, $participant, $checkIn)) {
            return $this->refused($request, $route, $reference, self::ANSWERED, 'You already answered this check-in.');
        }

        try {
            $signal = $this->safety->raise($reference, $participant, $kind, $this->screens->isGameMaster($reference), $this->clock->now(), '' === $checkIn ? null : $checkIn);
        } catch (ToolNotEnabled $toolNotEnabled) {
            throw new BadRequestHttpException($toolNotEnabled->getMessage(), $toolNotEnabled);
        } catch (NotGameMaster $notGameMaster) {
            throw new AccessDeniedHttpException($notGameMaster->getMessage(), $notGameMaster);
        } catch (StaleCheckIn $staleCheckIn) {
            return $this->refused($request, $route, $reference, self::OVER, $staleCheckIn->getMessage());
        }

        if (Screens::wantsJson($request)) {
            return Screens::negotiated(new JsonResponse(['signal' => $signal->toArray()], Response::HTTP_CREATED));
        }

        return Screens::negotiated(new RedirectResponse($this->urls->generate($route, ['table' => $reference->toString(), 'raised' => $kind->value]), Response::HTTP_SEE_OTHER));
    }

    public function feed(Request $request, string $table): Response
    {
        $reference = $this->screens->table($table);
        $this->screens->participant($reference);
        $after = $request->query->getString('after');

        try {
            $since = '' === $after ? null : new DateTimeImmutable($after);
        } catch (DateMalformedStringException $dateMalformedStringException) {
            throw new BadRequestHttpException('The moment "after" is not a date.', $dateMalformedStringException);
        }

        $signals = $this->safety->signals($reference, $this->screens->isGameMaster($reference), $since);

        return Screens::private(new JsonResponse(['signals' => array_map(static fn (Signal $signal): array => $signal->toArray(), $signals)]));
    }

    public function subscription(Request $request, string $table): Response
    {
        $reference = $this->screens->table($table);
        $this->screens->participant($reference);
        $gameMaster = $request->query->getBoolean('game-master') && $this->screens->isGameMaster($reference);

        return Screens::private(new JsonResponse([
            'hub' => $this->subscriptions->subscribe($reference, $gameMaster),
            'renew_in' => $this->subscriptions->renewIn(),
        ]));
    }

    public function acknowledge(Request $request, string $table, string $id): Response
    {
        $reference = $this->screens->table($table);
        $this->screens->assertGameMaster($reference);
        $this->screens->assertToken($request, Screens::ACKNOWLEDGE_TOKEN);

        if (!$this->safety->acknowledge($reference, $id, $this->clock->now())) {
            throw new NotFoundHttpException('No such signal waits to be seen.');
        }

        if (Screens::wantsJson($request)) {
            return Screens::negotiated(new JsonResponse(null, Response::HTTP_NO_CONTENT));
        }

        return Screens::negotiated(new RedirectResponse($this->urls->generate(GameMasterController::SCREEN, ['table' => $reference->toString()]), Response::HTTP_SEE_OTHER));
    }

    /**
     * Why the last answer was refused, from the query, when it is one of the reasons the screens tell; empty otherwise.
     */
    public static function refusal(Request $request): string
    {
        $reason = $request->query->getString('refused');

        return \in_array($reason, [self::OVER, self::ANSWERED], true) ? $reason : '';
    }

    /**
     * Whether the participant may still answer the check-in: the answers limiter counts, under the check-in and the
     * participant, what the anonymous answers themselves never say.
     */
    private function admitsAnswer(ResourceReference $table, ResourceReference $participant, string $checkIn): bool
    {
        return !$this->answers instanceof RateLimiterFactoryInterface || $this->answers->create($table->toString().' '.$checkIn.' '.$participant->toString())->consume()->isAccepted();
    }

    /**
     * An answer refused: 409 with the reason to a script, the screen saying why otherwise.
     */
    private function refused(Request $request, string $route, ResourceReference $table, string $reason, string $message): Response
    {
        if (Screens::wantsJson($request)) {
            return Screens::negotiated(new JsonResponse(['error' => $message, 'refused' => $reason], Response::HTTP_CONFLICT));
        }

        return Screens::negotiated(new RedirectResponse($this->urls->generate($route, ['table' => $table->toString(), 'refused' => $reason]), Response::HTTP_SEE_OTHER));
    }

    /**
     * So that one participant cannot flood the screens, and push an alert out of the last signals, with signals of
     * their own.
     */
    private function assertCadence(ResourceReference $table, ResourceReference $participant): void
    {
        if (!$this->cadence instanceof RateLimiterFactoryInterface) {
            return;
        }

        $limit = $this->cadence->create($table->toString().' '.$participant->toString())->consume();

        if (!$limit->isAccepted()) {
            throw new TooManyRequestsHttpException(max(1, $limit->getRetryAfter()->getTimestamp() - $this->clock->now()->getTimestamp()), 'Too many signals: wait a moment before raising another.');
        }
    }
}
