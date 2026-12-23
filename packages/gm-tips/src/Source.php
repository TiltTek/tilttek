<?php

declare(strict_types=1);

namespace Tilttek\GmTips;

use Tilttek\GmTips\Exception\InvalidTip;

/**
 * The work a tip draws on, cited, never quoted: the tip is written in its own words.
 */
final readonly class Source
{
    public string $title;

    public string $author;

    public ?string $url;

    public function __construct(string $title, string $author, ?string $url = null)
    {
        $this->title = Guard::text($title, 'The title of a source', Guard::MAX_LINE_BYTES);
        $this->author = Guard::text($author, 'The author of a source', Guard::MAX_LINE_BYTES);

        // Only a web link: the URL is rendered as a link, and another scheme (javascript:, data:) would run in the page.
        if (null !== $url && (\strlen($url) > Guard::MAX_URL_BYTES || 1 !== preg_match('~\Ahttps?://[^\s/?#]+[^\s]*\z~i', $url))) {
            throw InvalidTip::because(\sprintf('The link of a source is an http or https URL of at most %d bytes, without spaces.', Guard::MAX_URL_BYTES));
        }

        $this->url = $url;
    }
}
