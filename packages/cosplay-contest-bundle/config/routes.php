<?php

declare(strict_types=1);

use Symfony\Component\Routing\Loader\Configurator\RoutingConfigurator;
use Tilttek\CosplayContestBundle\Infrastructure\Http\AwardsController;
use Tilttek\CosplayContestBundle\Infrastructure\Http\ContestsController;
use Tilttek\CosplayContestBundle\Infrastructure\Http\DeskController;
use Tilttek\CosplayContestBundle\Infrastructure\Http\EntriesController;
use Tilttek\CosplayContestBundle\Infrastructure\Http\JuryController;
use Tilttek\CosplayContestBundle\Infrastructure\Http\StageController;
use Tilttek\CosplayContestBundle\Infrastructure\Http\VoteController;

/*
 * The routes of the pages, under a prefix the application chooses:
 *
 *     # config/routes/tilttek_cosplay_contest.yaml
 *     tilttek_cosplay_contest:
 *         resource: '@TilttekCosplayContestBundle/config/routes.php'
 *         prefix: /costume-contests
 */
return static function (RoutingConfigurator $routes): void {
    // An identifier, as the library takes it.
    $identifier = '[A-Za-z0-9][A-Za-z0-9._-]{0,63}';
    $contest = ['contest' => $identifier];
    $entry = ['contest' => $identifier, 'entry' => $identifier];

    $routes->add(ContestsController::CSS, '/_assets/cosplay-contest.css')->controller([ContestsController::class, 'css'])->methods(['GET']);
    $routes->add(ContestsController::INDEX, '/')->controller([ContestsController::class, 'index'])->methods(['GET']);
    $routes->add(DeskController::CREATE, '/new')->controller([DeskController::class, 'create'])->methods(['GET', 'POST']);
    $routes->add(ContestsController::SHOW, '/contest/{contest}')->controller([ContestsController::class, 'show'])->methods(['GET'])->requirements($contest);
    $routes->add(EntriesController::ENTER, '/contest/{contest}/enter')->controller([EntriesController::class, 'enter'])->methods(['GET', 'POST'])->requirements($contest);
    $routes->add(EntriesController::EDIT, '/contest/{contest}/entry/{entry}')->controller([EntriesController::class, 'edit'])->methods(['GET', 'POST'])->requirements($entry);
    $routes->add(EntriesController::WITHDRAW, '/contest/{contest}/entry/{entry}/withdraw')->controller([EntriesController::class, 'withdraw'])->methods(['POST'])->requirements($entry);
    $routes->add(EntriesController::LEAVE, '/contest/{contest}/entry/{entry}/leave')->controller([EntriesController::class, 'leave'])->methods(['POST'])->requirements($entry);
    $routes->add(VoteController::VOTE, '/contest/{contest}/vote')->controller([VoteController::class, 'vote'])->methods(['GET'])->requirements($contest);
    $routes->add(VoteController::CAST, '/contest/{contest}/vote/cast')->controller([VoteController::class, 'cast'])->methods(['POST'])->requirements($contest);
    $routes->add(JuryController::INDEX, '/contest/{contest}/jury')->controller([JuryController::class, 'index'])->methods(['GET'])->requirements($contest);
    $routes->add(JuryController::SCORE, '/contest/{contest}/jury/{entry}')->controller([JuryController::class, 'score'])->methods(['GET', 'POST'])->requirements($entry);
    $routes->add(JuryController::RECUSE, '/contest/{contest}/jury/{entry}/recuse')->controller([JuryController::class, 'recuse'])->methods(['POST'])->requirements($entry);
    $routes->add(DeskController::DESK, '/contest/{contest}/desk')->controller([DeskController::class, 'desk'])->methods(['GET'])->requirements($contest);
    $routes->add(DeskController::SETTINGS, '/contest/{contest}/settings')->controller([DeskController::class, 'settings'])->methods(['GET', 'POST'])->requirements($contest);
    $routes->add(DeskController::DELETE, '/contest/{contest}/delete')->controller([DeskController::class, 'delete'])->methods(['POST'])->requirements($contest);
    $routes->add(DeskController::JUDGE, '/contest/{contest}/judge')->controller([DeskController::class, 'judge'])->methods(['POST'])->requirements($contest);
    $routes->add(DeskController::EXPORT, '/contest/{contest}/entries.csv')->controller([DeskController::class, 'export'])->methods(['GET'])->requirements($contest);
    $routes->add(StageController::ORDER, '/contest/{contest}/order')->controller([StageController::class, 'order'])->methods(['GET'])->requirements($contest);
    $routes->add(StageController::DRAW, '/contest/{contest}/order/draw')->controller([StageController::class, 'draw'])->methods(['POST'])->requirements($contest);
    $routes->add(StageController::MOVE, '/contest/{contest}/order/move')->controller([StageController::class, 'move'])->methods(['POST'])->requirements($contest);
    $routes->add(StageController::SCRATCH, '/contest/{contest}/order/scratch')->controller([StageController::class, 'scratch'])->methods(['POST'])->requirements($contest);
    $routes->add(StageController::PUBLISH, '/contest/{contest}/order/publish')->controller([StageController::class, 'publish'])->methods(['POST'])->requirements($contest);
    $routes->add(AwardsController::AWARDS, '/contest/{contest}/awards')->controller([AwardsController::class, 'awards'])->methods(['GET'])->requirements($contest);
    $routes->add(AwardsController::ANNOUNCE, '/contest/{contest}/awards/announce')->controller([AwardsController::class, 'announce'])->methods(['POST'])->requirements($contest);
    $routes->add(AwardsController::RETRACT, '/contest/{contest}/awards/retract')->controller([AwardsController::class, 'retract'])->methods(['POST'])->requirements($contest);
};
