<?php

declare(strict_types=1);

namespace Tilttek\CosplayProgress\Tests\Unit\Fixture;

use DateTimeImmutable;
use DateTimeZone;
use Tilttek\CosplayProgress\Budget;
use Tilttek\CosplayProgress\Material;
use Tilttek\CosplayProgress\Project;
use Tilttek\CosplayProgress\Stash;
use Tilttek\CosplayProgress\Step;
use Tilttek\CosplayProgress\Target;

/**
 * The project of the tests: Aloy of Horizon Zero Dawn, made by u-201 in three steps — the bow, the armour, the wig —
 * on a budget of 450 CAD, for Otakuthon 2027; and the stash of u-201, three sheets of EVA foam and one of worbla.
 */
final class Workshop
{
    private function __construct()
    {
    }

    public static function at(string $instant): DateTimeImmutable
    {
        return new DateTimeImmutable($instant, new DateTimeZone('America/Toronto'));
    }

    public static function project(): Project
    {
        return Project::start('aloy', 'u-201', 'Aloy', 'Horizon Zero Dawn')
            ->withBudget(new Budget('CAD', 45_000))
            ->addStep(Step::of('bow', 'The bow'))
            ->addStep(Step::of('armour', 'The armour'))
            ->addStep(Step::of('wig', 'The wig'));
    }

    public static function target(): Target
    {
        return new Target('otakuthon-2027', 'Otakuthon 2027', self::at('2027-08-06 10:00'));
    }

    /**
     * The project with every step done.
     */
    public static function done(): Project
    {
        return self::project()
            ->completeStep('bow', self::at('2027-03-20 18:00'))
            ->completeStep('armour', self::at('2027-05-02 18:00'))
            ->completeStep('wig', self::at('2027-06-10 18:00'));
    }

    public static function stash(): Stash
    {
        return new Stash('u-201', [
            new Material('eva-10mm', 'EVA foam 10 mm', 'sheet', 3),
            new Material('worbla', 'Worbla', 'sheet', 1),
        ]);
    }
}
