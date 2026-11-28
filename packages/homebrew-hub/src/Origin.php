<?php

declare(strict_types=1);

namespace Tilttek\HomebrewHub;

use Tilttek\HomebrewHub\Exception\InvalidHomebrew;
use Tilttek\HomebrewHub\Internal\Identifier;
use Tilttek\HomebrewHub\Internal\Text;

/**
 * The credit a remix keeps of what it was made from: the homebrew, the release, its author, its title and its licence
 * as they were when the remix was made, so that the credit stays when the original changes or is retired.
 */
final readonly class Origin
{
    public string $title;

    /**
     * @param string $homebrew the identifier of the homebrew remixed
     * @param int    $release  the number of the release remixed
     * @param string $author   the identifier of its author
     *
     * @throws InvalidHomebrew when a value is out of its shape or its bounds
     */
    public function __construct(
        public string $homebrew,
        public int $release,
        public string $author,
        string $title,
        public Licence $licence,
    ) {
        Identifier::check($homebrew, 'a homebrew', Homebrew::MAX_ID);
        Identifier::check($author, 'an author');
        if ($release < 1 || $release > Homebrew::MAX_RELEASES) {
            throw InvalidHomebrew::because(\sprintf('The number of a release is 1 to %d.', Homebrew::MAX_RELEASES));
        }

        $this->title = Text::line($title, Draft::MAX_TITLE, 'the title of a homebrew');
    }

    /**
     * @return array{homebrew: string, release: int, author: string, title: string, licence: string}
     */
    public function toArray(): array
    {
        return [
            'homebrew' => $this->homebrew,
            'release' => $this->release,
            'author' => $this->author,
            'title' => $this->title,
            'licence' => $this->licence->value,
        ];
    }
}
