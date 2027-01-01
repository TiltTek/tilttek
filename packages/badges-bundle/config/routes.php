<?php

declare(strict_types=1);

use Symfony\Component\Routing\Loader\Configurator\RoutingConfigurator;
use Tilttek\BadgesBundle\Infrastructure\Http\ScanController;

/*
 * The routes of the scan codes, for an application that enables them:
 *
 *     # config/routes/tilttek_badges.yaml
 *     tilttek_badges:
 *         resource: '@TilttekBadgesBundle/config/routes.php'
 */
return static function (RoutingConfigurator $routes): void {
    $routes->add(ScanController::SCREEN, '/badges/scan/{code}')
        ->controller([ScanController::class, 'screen'])->methods(['GET']);
    $routes->add(ScanController::RECEIVE, '/badges/scan/{code}')
        ->controller([ScanController::class, 'receive'])->methods(['POST']);
};
