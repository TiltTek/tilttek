<?php

declare(strict_types=1);

use Symfony\Component\Routing\Loader\Configurator\RoutingConfigurator;
use Tilttek\RandomCharacterBundle\Infrastructure\Http\CharacterController;

/*
 * The pages that roll a character, under a prefix the application chooses; they answer 404 until
 * `tilttek_random_character.pages.enabled`:
 *
 *     # config/routes/tilttek_random_character.yaml
 *     tilttek_random_character:
 *         resource: '@TilttekRandomCharacterBundle/config/routes.php'
 *         prefix: /characters/random
 */
return static function (RoutingConfigurator $routes): void {
    // The keys of the creation rules, as `tilttek/random-character` takes them.
    $rules = ['rules' => '[a-z0-9](?:[a-z0-9_-]|\.(?=[a-z0-9])){0,95}'];

    $routes->add(CharacterController::INDEX, '/')->controller([CharacterController::class, 'index'])->methods(['GET']);
    $routes->add(CharacterController::ROLL, '/')->controller([CharacterController::class, 'roll'])->methods(['POST']);
    $routes->add(CharacterController::SHOW, '/{rules}')->controller([CharacterController::class, 'show'])->methods(['GET'])->requirements($rules);
    $routes->add(CharacterController::TAKE, '/{rules}/sheet')->controller([CharacterController::class, 'take'])->methods(['POST'])->requirements($rules);
};
