<?php

declare(strict_types=1);

namespace Tilttek\CampaignWiki;

use Tilttek\CampaignWiki\Exception\InvalidWiki;
use Tilttek\CampaignWiki\Internal\Name;
use Tilttek\CampaignWiki\Internal\Text;

/**
 * A page named in the text of a block, as `[[Name]]` or `[[Name|text shown]]`: the name it was typed with, the text it
 * shows, the key the name is compared by, and the source it was read from.
 */
final readonly class Mention
{
    /** The key the name is compared by: the same for "Duke  Orlo" and "duke orlo". */
    public string $key;

    /**
     * @param string $name   the name of the page, as typed
     * @param string $label  the text the mention shows
     * @param string $source the text it was read from, brackets included
     *
     * @throws InvalidWiki when the name or the text shown is not a name
     */
    public function __construct(public string $name, public string $label, public string $source)
    {
        Text::name($name, 'the name a mention gives');
        Text::name($label, 'the text a mention shows');
        $this->key = Name::key($name);
    }
}
