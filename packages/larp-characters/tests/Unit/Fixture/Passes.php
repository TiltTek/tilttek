<?php

declare(strict_types=1);

namespace Tilttek\LarpCharacters\Tests\Unit\Fixture;

use Tilttek\LarpCharacters\Field;
use Tilttek\LarpCharacters\Section;
use Tilttek\LarpCharacters\SheetTemplate;

/**
 * The sheet template of the tests: a game of the passes, with a field of every type, required and team fields.
 */
final class Passes
{
    private function __construct()
    {
    }

    public static function template(int $version = 1): SheetTemplate
    {
        return SheetTemplate::of(
            'passes',
            $version,
            Section::of(
                'identity',
                'Identity',
                Field::choice('faction', 'Faction', ['North', 'South', 'Free cities'])->required(),
                Field::text('title', 'Title', 40),
                Field::number('hit-points', 'Hit points', 1, 10)->required(),
                Field::yesNo('killable', 'May be killed'),
            ),
            Section::of(
                'story',
                'Story',
                Field::longText('background', 'Background', 500),
                Field::choices('skills', 'Skills', ['Herbalism', 'Lockpicking', 'Sword']),
                Field::list('contacts', 'Contacts', 3, 30),
            ),
            Section::of(
                'team',
                'For the team',
                Field::longText('secret', 'Secret')->forTeam(),
            ),
        );
    }
}
