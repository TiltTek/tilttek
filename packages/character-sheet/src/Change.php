<?php

declare(strict_types=1);

namespace Tilttek\CharacterSheet;

/**
 * What changed on a sheet.
 */
enum Change: string
{
    case Name = 'name';
    case Attribute = 'attribute';
    case Level = 'level';
    case Equipment = 'equipment';
    case Charges = 'charges';
    case Field = 'field';
}
