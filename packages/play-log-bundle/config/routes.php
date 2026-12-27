<?php

declare(strict_types=1);

use Symfony\Component\Routing\Loader\Configurator\RoutingConfigurator;
use Tilttek\PlayLogBundle\Infrastructure\Http\PlaysController;
use Tilttek\PlayLogBundle\Infrastructure\Http\SeatsController;
use Tilttek\PlayLogBundle\Infrastructure\Http\StatisticsController;
use Tilttek\PlayLogBundle\Infrastructure\Http\WritingController;

/*
 * The routes of the screens, under a prefix the application chooses:
 *
 *     # config/routes/tilttek_play_log.yaml
 *     tilttek_play_log:
 *         resource: '@TilttekPlayLogBundle/config/routes.php'
 *         prefix: /plays
 */
return static function (RoutingConfigurator $routes): void {
    // An identifier, as the library takes it; that of a game may hold an "@".
    $identifier = '[A-Za-z][A-Za-z0-9_.:-]{0,127}';
    $play = ['play' => $identifier];
    $group = ['group' => $identifier];
    $form = ['GET', 'POST'];

    $routes->add(PlaysController::CSS, '/_assets/play-log.css')->controller([PlaysController::class, 'css'])->methods(['GET']);

    $routes->add(PlaysController::INDEX, '/mine')->controller([PlaysController::class, 'index'])->methods(['GET']);
    $routes->add(PlaysController::RECORDED, '/logged')->controller([PlaysController::class, 'recorded'])->methods(['GET']);
    $routes->add(PlaysController::EXPORT, '/export.{format}')->controller([PlaysController::class, 'export'])->methods(['GET'])->requirements(['format' => 'csv|json']);
    $routes->add(PlaysController::GROUP, '/groups/{group}')->controller([PlaysController::class, 'group'])->methods(['GET'])->requirements($group);

    $routes->add(StatisticsController::MEMBER, '/statistics')->controller([StatisticsController::class, 'member'])->methods(['GET']);
    $routes->add(StatisticsController::GROUP, '/groups/{group}/statistics')->controller([StatisticsController::class, 'group'])->methods(['GET'])->requirements($group);

    $routes->add(SeatsController::PENDING, '/to-confirm')->controller([SeatsController::class, 'pending'])->methods(['GET']);
    $routes->add(SeatsController::DECLINED, '/declined')->controller([SeatsController::class, 'declined'])->methods(['GET']);

    $routes->add(WritingController::CHOOSE, '/add')->controller([WritingController::class, 'choose'])->methods(['GET']);
    $routes->add(WritingController::CREATE, '/add/{game}')->controller([WritingController::class, 'create'])->methods($form)->requirements(['game' => '[A-Za-z][A-Za-z0-9_.:@-]{0,127}']);

    $routes->add(PlaysController::SHOW, '/play/{play}')->controller([PlaysController::class, 'show'])->methods(['GET'])->requirements($play);
    $routes->add(WritingController::EDIT, '/play/{play}/edit')->controller([WritingController::class, 'edit'])->methods($form)->requirements($play);
    $routes->add(WritingController::GAME, '/play/{play}/game')->controller([WritingController::class, 'game'])->methods(['GET'])->requirements($play);
    $routes->add(WritingController::DELETE, '/play/{play}/delete')->controller([WritingController::class, 'delete'])->methods(['POST'])->requirements($play);
    $routes->add(SeatsController::CONFIRM, '/play/{play}/confirm')->controller([SeatsController::class, 'confirm'])->methods(['POST'])->requirements($play);
    $routes->add(SeatsController::DECLINE, '/play/{play}/decline')->controller([SeatsController::class, 'decline'])->methods(['POST'])->requirements($play);
    $routes->add(SeatsController::LIFT, '/play/{play}/lift')->controller([SeatsController::class, 'lift'])->methods(['POST'])->requirements($play);
};
