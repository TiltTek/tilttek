<?php

declare(strict_types=1);

use Phil\UxKitBundle\PhilUxKitBundle;
use Symfony\Bundle\FrameworkBundle\FrameworkBundle;
use Symfony\Bundle\TwigBundle\TwigBundle;
use Symfony\UX\TwigComponent\TwigComponentBundle;
use Tilttek\GeneratorBundle\TilttekGeneratorBundle;
use Tilttek\RandomCharacterBundle\TilttekRandomCharacterBundle;

return [
    FrameworkBundle::class => ['all' => true],
    TwigBundle::class => ['all' => true],
    TwigComponentBundle::class => ['all' => true],
    PhilUxKitBundle::class => ['all' => true],
    TilttekGeneratorBundle::class => ['all' => true],
    TilttekRandomCharacterBundle::class => ['all' => true],
];
