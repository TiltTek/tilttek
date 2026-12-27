<?php

declare(strict_types=1);

namespace Tilttek\WritingGoals;

/**
 * What a goal counts, always in whole numbers. In revision the words go down as the work moves forward: chapters, scenes
 * or minutes then show it.
 */
enum Unit: string
{
    case Words = 'words';

    case Pages = 'pages';

    case Chapters = 'chapters';

    case Scenes = 'scenes';

    /** Lines of verse, of dialogue or of a script. */
    case Lines = 'lines';

    /** Time spent writing or revising. */
    case Minutes = 'minutes';
}
