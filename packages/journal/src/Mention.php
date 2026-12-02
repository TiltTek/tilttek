<?php

declare(strict_types=1);

namespace Tilttek\Journal;

use Tilttek\Journal\Exception\InvalidJournal;
use Tilttek\Journal\Internal\Text;

/**
 * A page of the campaign's world named in the text of a block, as `[[Name]]` or `[[Name|text shown]]`: the name it was
 * typed with, the text it shows, and the source it was read from. Which page the name leads to is the directory's to
 * say, for each reader.
 */
final readonly class Mention
{
    /**
     * @param string $name   the name of the page, as typed
     * @param string $label  the text the mention shows
     * @param string $source the text it was read from, brackets included
     *
     * @throws InvalidJournal when the name or the text shown is not a name
     */
    public function __construct(public string $name, public string $label, public string $source)
    {
        Text::name($name, 'the name a mention gives');
        Text::name($label, 'the text a mention shows');
    }
}
