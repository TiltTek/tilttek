<?php

declare(strict_types=1);

use Symfony\Bundle\FrameworkBundle\FrameworkBundle;
use Symfony\Bundle\TwigBundle\TwigBundle;
use Symfony\UX\StimulusBundle\StimulusBundle;
use Symfony\UX\TwigComponent\TwigComponentBundle;
use Tilttek\DiceBundle\TilttekDiceBundle;
use Tilttek\DiceTowerBundle\TilttekDiceTowerBundle;

return [
    FrameworkBundle::class => ['all' => true],
    TwigBundle::class => ['all' => true],
    StimulusBundle::class => ['all' => true],
    TwigComponentBundle::class => ['all' => true],
    TilttekDiceBundle::class => ['all' => true],
    TilttekDiceTowerBundle::class => ['all' => true],
];
