<?php

declare(strict_types=1);

use Phil\ContentWarningsBundle\PhilContentWarningsBundle;
use Symfony\Bundle\FrameworkBundle\FrameworkBundle;
use Symfony\Bundle\TwigBundle\TwigBundle;
use Symfony\Component\AssetMapper\AssetMapperBundle;
use Symfony\UX\StimulusBundle\StimulusBundle;
use Symfony\UX\TwigComponent\TwigComponentBundle;
use Tilttek\TableSafetyBundle\TilttekTableSafetyBundle;

return [
    AssetMapperBundle::class => ['all' => true],
    FrameworkBundle::class => ['all' => true],
    TwigBundle::class => ['all' => true],
    StimulusBundle::class => ['all' => true],
    TwigComponentBundle::class => ['all' => true],
    PhilContentWarningsBundle::class => ['all' => true],
    TilttekTableSafetyBundle::class => ['all' => true],
];
