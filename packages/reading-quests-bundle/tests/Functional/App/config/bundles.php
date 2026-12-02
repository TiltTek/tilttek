<?php

declare(strict_types=1);

use Doctrine\Bundle\DoctrineBundle\DoctrineBundle;
use Phil\PrivacyBundle\PhilPrivacyBundle;
use Symfony\Bundle\FrameworkBundle\FrameworkBundle;
use Tilttek\ActivityBundle\TilttekActivityBundle;
use Tilttek\ReadingQuestsBundle\TilttekReadingQuestsBundle;

return [
    FrameworkBundle::class => ['all' => true],
    DoctrineBundle::class => ['all' => true],
    PhilPrivacyBundle::class => ['all' => true],
    TilttekActivityBundle::class => ['all' => true],
    TilttekReadingQuestsBundle::class => ['all' => true],
];
