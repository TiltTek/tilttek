<?php

declare(strict_types=1);

use Doctrine\Bundle\DoctrineBundle\DoctrineBundle;
use Phil\PrivacyBundle\PhilPrivacyBundle;
use Symfony\Bundle\FrameworkBundle\FrameworkBundle;
use Symfony\Bundle\TwigBundle\TwigBundle;
use Symfony\UX\TwigComponent\TwigComponentBundle;
use Tilttek\SessionSchedulerBundle\TilttekSessionSchedulerBundle;

return [
    FrameworkBundle::class => ['all' => true],
    TwigBundle::class => ['all' => true],
    TwigComponentBundle::class => ['all' => true],
    DoctrineBundle::class => ['all' => true],
    PhilPrivacyBundle::class => ['privacy' => true],
    TilttekSessionSchedulerBundle::class => ['all' => true],
];
