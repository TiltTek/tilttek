<?php

declare(strict_types=1);

use Symfony\Component\Routing\Loader\Configurator\RoutingConfigurator;
use Tilttek\GameShelfBundle\Infrastructure\Http\CopiesController;
use Tilttek\GameShelfBundle\Infrastructure\Http\FilesController;
use Tilttek\GameShelfBundle\Infrastructure\Http\GamesController;
use Tilttek\GameShelfBundle\Infrastructure\Http\MembersController;
use Tilttek\GameShelfBundle\Infrastructure\Http\NotesController;
use Tilttek\GameShelfBundle\Infrastructure\Http\SharingController;
use Tilttek\GameShelfBundle\Infrastructure\Http\WishesController;

/*
 * The routes of the screens, under a prefix the application chooses:
 *
 *     # config/routes/tilttek_game_shelf.yaml
 *     tilttek_game_shelf:
 *         resource: '@TilttekGameShelfBundle/config/routes.php'
 *         prefix: /game-shelf
 */
return static function (RoutingConfigurator $routes): void {
    // The identifiers, as the library takes them: that of a game or a copy may hold an "@".
    $member = ['member' => '[A-Za-z][A-Za-z0-9_.:-]{0,127}'];
    $game = ['game' => '[A-Za-z][A-Za-z0-9_.:@-]{0,127}'];
    $copy = ['copy' => '[A-Za-z][A-Za-z0-9_.:@-]{0,127}'];
    $form = ['GET', 'POST'];

    $routes->add(MembersController::CSS, '/_assets/game-shelf.css')->controller([MembersController::class, 'css'])->methods(['GET']);

    $routes->add(CopiesController::LIST, '/mine')->controller([CopiesController::class, 'list'])->methods(['GET']);
    $routes->add(CopiesController::REMOVE_ALL, '/mine/remove')->controller([CopiesController::class, 'removeAll'])->methods($form);
    $routes->add(CopiesController::ADD, '/game/{game}/copy')->controller([CopiesController::class, 'add'])->methods($form)->requirements($game);
    $routes->add(CopiesController::EDIT, '/copy/{copy}')->controller([CopiesController::class, 'edit'])->methods($form)->requirements($copy);
    $routes->add(CopiesController::REMOVE, '/copy/{copy}/remove')->controller([CopiesController::class, 'remove'])->methods($form)->requirements($copy);

    $routes->add(WishesController::LIST, '/wishes')->controller([WishesController::class, 'list'])->methods(['GET']);
    $routes->add(WishesController::EDIT, '/game/{game}/wish')->controller([WishesController::class, 'edit'])->methods($form)->requirements($game);
    $routes->add(WishesController::REMOVE, '/game/{game}/wish/remove')->controller([WishesController::class, 'remove'])->methods($form)->requirements($game);
    $routes->add(WishesController::UP, '/game/{game}/wish/up')->controller([WishesController::class, 'up'])->methods(['POST'])->requirements($game);
    $routes->add(WishesController::DOWN, '/game/{game}/wish/down')->controller([WishesController::class, 'down'])->methods(['POST'])->requirements($game);

    $routes->add(NotesController::LIST, '/notes')->controller([NotesController::class, 'list'])->methods(['GET']);
    $routes->add(NotesController::EDIT, '/game/{game}/note')->controller([NotesController::class, 'edit'])->methods($form)->requirements($game);
    $routes->add(NotesController::REMOVE, '/game/{game}/note/remove')->controller([NotesController::class, 'remove'])->methods($form)->requirements($game);

    $routes->add(GamesController::SEARCH, '/games')->controller([GamesController::class, 'search'])->methods(['GET']);
    $routes->add(SharingController::SHARE, '/sharing')->controller([SharingController::class, 'share'])->methods($form);
    $routes->add(FilesController::IMPORT, '/import')->controller([FilesController::class, 'import'])->methods($form);
    $routes->add(FilesController::IMPORTED, '/import/report')->controller([FilesController::class, 'imported'])->methods(['GET']);
    $routes->add(FilesController::EXPORT, '/export/{part}.csv')->controller([FilesController::class, 'export'])->methods(['GET'])->requirements(['part' => 'copies|wishlist|notes']);

    $routes->add(MembersController::SHELF, '/member/{member}')->controller([MembersController::class, 'shelf'])->methods(['GET'])->requirements($member);
    $routes->add(MembersController::WISHLIST, '/member/{member}/wishes')->controller([MembersController::class, 'wishlist'])->methods(['GET'])->requirements($member);
};
