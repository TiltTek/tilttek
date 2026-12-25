<?php

declare(strict_types=1);

use Doctrine\Bundle\DoctrineBundle\DoctrineBundle;
use Phil\MatchmakingBundle\PhilMatchmakingBundle;
use Phil\PrivacyBundle\PhilPrivacyBundle;
use Symfony\Bundle\FrameworkBundle\FrameworkBundle;
use Tilttek\LookingForGroupBundle\TilttekLookingForGroupBundle;

return [
    FrameworkBundle::class => ['all' => true],
    DoctrineBundle::class => ['all' => true],
    PhilPrivacyBundle::class => ['all' => true],
    PhilMatchmakingBundle::class => ['all' => true],
    TilttekLookingForGroupBundle::class => ['all' => true],
];
