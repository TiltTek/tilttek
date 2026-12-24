<?php

declare(strict_types=1);

use Symfony\Component\Routing\Loader\Configurator\RoutingConfigurator;
use Tilttek\SoundboardBundle\Infrastructure\Http\PlayerController;
use Tilttek\SoundboardBundle\Infrastructure\Http\RemoteController;
use Tilttek\SoundboardBundle\Infrastructure\Http\Routes;
use Tilttek\SoundboardBundle\Infrastructure\Http\SubscriptionController;

/*
 * The routes of the player and of the remote control of a table:
 *
 *     # config/routes/tilttek_soundboard.yaml
 *     tilttek_soundboard:
 *         resource: '@TilttekSoundboardBundle/config/routes.php'
 */
return static function (RoutingConfigurator $routes): void {
    $routes->add(Routes::PLAYER, '/soundboard/{table}')
        ->controller(PlayerController::class)
        ->methods(['GET'])
        ->requirements(['table' => Routes::TABLE]);
    $routes->add(Routes::SUBSCRIPTION, '/soundboard/{table}/subscription')
        ->controller(SubscriptionController::class)
        ->methods(['GET'])
        ->requirements(['table' => Routes::TABLE]);
    $routes->add(Routes::REMOTE, '/soundboard/{table}/remote')
        ->controller([RemoteController::class, 'show'])
        ->methods(['GET'])
        ->requirements(['table' => Routes::TABLE]);
    $routes->add(Routes::PRESS, '/soundboard/{table}/remote')
        ->controller([RemoteController::class, 'press'])
        ->methods(['POST'])
        ->requirements(['table' => Routes::TABLE]);
};
