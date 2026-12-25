<?php

declare(strict_types=1);

use Symfony\Component\Routing\Loader\Configurator\RoutingConfigurator;
use Tilttek\SessionSchedulerBundle\Infrastructure\Http\CalendarController;
use Tilttek\SessionSchedulerBundle\Infrastructure\Http\SeriesController;
use Tilttek\SessionSchedulerBundle\Infrastructure\Http\SeriesPlanController;
use Tilttek\SessionSchedulerBundle\Infrastructure\Http\SessionChangeController;
use Tilttek\SessionSchedulerBundle\Infrastructure\Http\SessionsController;

/*
 * The routes of the screens, under a prefix the application chooses:
 *
 *     # config/routes/tilttek_session_scheduler.yaml
 *     tilttek_session_scheduler:
 *         resource: '@TilttekSessionSchedulerBundle/config/routes.php'
 *         prefix: /sessions
 */
return static function (RoutingConfigurator $routes): void {
    // An identifier, as the library takes it.
    $identifier = '[A-Za-z][A-Za-z0-9_.:-]{0,127}';
    $session = ['session' => $identifier];
    $series = ['series' => $identifier];
    $form = ['GET', 'POST'];

    $routes->add(SessionsController::CSS, '/_assets/session-scheduler.css')->controller([SessionsController::class, 'css'])->methods(['GET']);

    $routes->add(SessionsController::INDEX, '/coming')->controller([SessionsController::class, 'index'])->methods(['GET']);
    $routes->add(SessionsController::SHOW, '/session/{session}')->controller([SessionsController::class, 'show'])->methods(['GET'])->requirements($session);
    $routes->add(SessionsController::CONFIRM, '/session/{session}/confirm')->controller([SessionsController::class, 'confirm'])->methods(['POST'])->requirements($session);
    $routes->add(SessionsController::ABSENT, '/session/{session}/absent')->controller([SessionsController::class, 'absent'])->methods(['POST'])->requirements($session);
    $routes->add(SessionsController::HOLD, '/session/{session}/held')->controller([SessionsController::class, 'hold'])->methods(['POST'])->requirements($session);
    $routes->add(SessionsController::CANCEL, '/session/{session}/cancel')->controller([SessionsController::class, 'cancel'])->methods(['POST'])->requirements($session);

    $routes->add(SessionChangeController::MOVE, '/session/{session}/move')->controller([SessionChangeController::class, 'move'])->methods($form)->requirements($session);
    $routes->add(SessionChangeController::POSTPONE, '/session/{session}/postpone')->controller([SessionChangeController::class, 'postpone'])->methods($form)->requirements($session);
    $routes->add(SessionChangeController::SUBSTITUTE, '/session/{session}/substitute')->controller([SessionChangeController::class, 'substitute'])->methods($form)->requirements($session);
    $routes->add(SessionChangeController::PROPOSE, '/session/{session}/propose')->controller([SessionChangeController::class, 'propose'])->methods($form)->requirements($session);

    $routes->add(SeriesController::INDEX, '/series')->controller([SeriesController::class, 'index'])->methods(['GET']);
    $routes->add(SeriesController::CHOOSE, '/new')->controller([SeriesController::class, 'choose'])->methods(['GET']);
    $routes->add(SeriesController::CREATE, '/new/{campaign}')->controller([SeriesController::class, 'create'])->methods($form)->requirements(['campaign' => $identifier]);
    $routes->add(SeriesController::SHOW, '/series/{series}')->controller([SeriesController::class, 'show'])->methods(['GET'])->requirements($series);
    $routes->add(SeriesController::EDIT, '/series/{series}/edit')->controller([SeriesController::class, 'edit'])->methods($form)->requirements($series);
    $routes->add(SeriesPlanController::PLAN, '/series/{series}/plan')->controller([SeriesPlanController::class, 'plan'])->methods($form)->requirements($series);
    $routes->add(SeriesPlanController::ADD, '/series/{series}/add')->controller([SeriesPlanController::class, 'add'])->methods($form)->requirements($series);
    $routes->add(SeriesPlanController::DATES, '/series/{series}/dates')->controller([SeriesPlanController::class, 'dates'])->methods($form)->requirements($series);

    $routes->add(CalendarController::SHOW, '/calendar')->controller([CalendarController::class, 'show'])->methods(['GET']);
    $routes->add(CalendarController::ISSUE, '/calendar/new-address')->controller([CalendarController::class, 'issue'])->methods(['POST']);
    $routes->add(CalendarController::REVOKE, '/calendar/revoke')->controller([CalendarController::class, 'revoke'])->methods(['POST']);
    $routes->add(CalendarController::FEED, '/feed/{secret}.ics')->controller([CalendarController::class, 'feed'])->methods(['GET'])->requirements(['secret' => '[A-Za-z0-9_-]{43}']);
};
