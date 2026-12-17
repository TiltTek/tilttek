<?php

declare(strict_types=1);

namespace Tilttek\LarpCharacters;

/**
 * What a field of a sheet holds, and the PHP value it keeps.
 */
enum FieldType: string
{
    /** One line of text: a `string`. */
    case Text = 'text';

    /** A text on several lines, as a background or a secret: a `string`. */
    case LongText = 'long-text';

    /** A whole number between two bounds, as hit points or a purse: an `int`. */
    case Number = 'number';

    /** One option of a list the game declares, as a faction: a `string`. */
    case Choice = 'choice';

    /** Some options of a list the game declares, as skills: a `list<string>` in the order of the options. */
    case Choices = 'choices';

    /** Yes or no, as "may be killed": a `bool`. */
    case YesNo = 'yes-no';

    /** Lines the organisers write, as contacts or items held: a `list<string>`. */
    case List = 'list';
}
