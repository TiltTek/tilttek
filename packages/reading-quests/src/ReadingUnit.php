<?php

declare(strict_types=1);

namespace Tilttek\ReadingQuests;

/**
 * What an amount of reading counts: the pages of the printed book, or the minutes a reader takes at a set speed.
 */
enum ReadingUnit: string
{
    case Pages = 'pages';
    case Minutes = 'minutes';
}
