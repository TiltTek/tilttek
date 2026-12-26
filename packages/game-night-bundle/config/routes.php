<?php

declare(strict_types=1);

use Symfony\Component\Routing\Loader\Configurator\RoutingConfigurator;
use Tilttek\GameNightBundle\Infrastructure\Http\GamesController;
use Tilttek\GameNightBundle\Infrastructure\Http\NightsController;
use Tilttek\GameNightBundle\Infrastructure\Http\PlanningController;
use Tilttek\GameNightBundle\Infrastructure\Http\PlaysController;
use Tilttek\GameNightBundle\Infrastructure\Http\SignUpController;
use Tilttek\GameNightBundle\Infrastructure\Http\TablesController;

/*
 * The routes of the screens, under a prefix the application chooses:
 *
 *     # config/routes/tilttek_game_night.yaml
 *     tilttek_game_night:
 *         resource: '@TilttekGameNightBundle/config/routes.php'
 *         prefix: /game-nights
 */
return static function (RoutingConfigurator $routes): void {
    // An identifier, as the library takes it; that of a game may hold an "@".
    $identifier = '[A-Za-z][A-Za-z0-9_.:-]{0,127}';
    $night = ['night' => $identifier];
    $table = ['night' => $identifier, 'table' => $identifier];
    $form = ['GET', 'POST'];

    $routes->add(NightsController::CSS, '/_assets/game-night.css')->controller([NightsController::class, 'css'])->methods(['GET']);

    $routes->add(NightsController::INDEX, '/upcoming')->controller([NightsController::class, 'index'])->methods(['GET']);
    $routes->add(NightsController::MINE, '/mine')->controller([NightsController::class, 'mine'])->methods(['GET']);
    $routes->add(NightsController::HOSTED, '/hosted')->controller([NightsController::class, 'hosted'])->methods(['GET']);
    $routes->add(PlanningController::PLAN, '/plan')->controller([PlanningController::class, 'plan'])->methods($form);

    $routes->add(NightsController::SHOW, '/night/{night}')->controller([NightsController::class, 'show'])->methods(['GET'])->requirements($night);
    $routes->add(SignUpController::REGISTER, '/night/{night}/sign-up')->controller([SignUpController::class, 'register'])->methods(['POST'])->requirements($night);
    $routes->add(SignUpController::WITHDRAW, '/night/{night}/withdraw')->controller([SignUpController::class, 'withdraw'])->methods(['POST'])->requirements($night);
    $routes->add(SignUpController::SIT, '/night/{night}/sit')->controller([SignUpController::class, 'sit'])->methods(['POST'])->requirements($night);
    $routes->add(SignUpController::VOTE, '/night/{night}/vote')->controller([SignUpController::class, 'vote'])->methods(['POST'])->requirements($night);
    $routes->add(SignUpController::UNVOTE, '/night/{night}/unvote')->controller([SignUpController::class, 'unvote'])->methods(['POST'])->requirements($night);
    $routes->add(GamesController::SUGGEST, '/night/{night}/suggestions')->controller([GamesController::class, 'suggest'])->methods(['GET'])->requirements($night);

    $routes->add(PlanningController::MANAGE, '/night/{night}/manage')->controller([PlanningController::class, 'manage'])->methods(['GET'])->requirements($night);
    $routes->add(PlanningController::AGAIN, '/night/{night}/again')->controller([PlanningController::class, 'again'])->methods($form)->requirements($night);
    $routes->add(PlanningController::PUBLISH, '/night/{night}/publish')->controller([PlanningController::class, 'publish'])->methods(['POST'])->requirements($night);
    $routes->add(PlanningController::CANCEL, '/night/{night}/cancel')->controller([PlanningController::class, 'cancel'])->methods(['POST'])->requirements($night);
    $routes->add(PlanningController::DELETE, '/night/{night}/delete')->controller([PlanningController::class, 'delete'])->methods(['POST'])->requirements($night);

    $routes->add(TablesController::ADD, '/night/{night}/tables/add')->controller([TablesController::class, 'add'])->methods($form)->requirements($night);
    $routes->add(TablesController::EDIT, '/night/{night}/table/{table}')->controller([TablesController::class, 'edit'])->methods($form)->requirements($table);
    $routes->add(TablesController::REMOVE, '/night/{night}/table/{table}/remove')->controller([TablesController::class, 'remove'])->methods(['POST'])->requirements($table);
    $routes->add(TablesController::SEAT, '/night/{night}/seat')->controller([TablesController::class, 'seat'])->methods(['POST'])->requirements($night);
    $routes->add(TablesController::UNREGISTER, '/night/{night}/unregister')->controller([TablesController::class, 'unregister'])->methods(['POST'])->requirements($night);

    $routes->add(GamesController::SEARCH, '/night/{night}/games')->controller([GamesController::class, 'search'])->methods(['GET'])->requirements($night);
    $routes->add(GamesController::PROPOSE, '/night/{night}/propose')->controller([GamesController::class, 'propose'])->methods(['POST'])->requirements($night);
    $routes->add(GamesController::DROP, '/night/{night}/drop')->controller([GamesController::class, 'drop'])->methods(['POST'])->requirements($night);
    $routes->add(PlaysController::RECORD, '/night/{night}/played/{game}')->controller([PlaysController::class, 'record'])->methods($form)->requirements([...$night, 'game' => '[A-Za-z][A-Za-z0-9_.:@-]{0,127}']);
};
