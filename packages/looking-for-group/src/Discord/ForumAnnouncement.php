<?php

declare(strict_types=1);

namespace Tilttek\LookingForGroup\Discord;

use Phil\Listings\Location;
use Phil\Listings\Title;
use Phil\Url\Url;
use Tilttek\LookingForGroup\Exception\InvalidPost;
use Tilttek\LookingForGroup\GameFormat;
use Tilttek\LookingForGroup\PostKind;
use Tilttek\LookingForGroup\TableDetails;
use Tilttek\LookingForGroup\Values;
use Tilttek\RpgSystems\Systems;

/**
 * A post announced in a Discord forum channel, as the body of an execute-webhook request: a thread named after the
 * post, its tags, and a link back to the site where members answer. The application sends it with its own HTTP client.
 *
 * Only the area of a place is shown, never the exact place, and no mention pings anyone, whatever the title says. The
 * area is a member's own words: its punctuation is escaped, so that it shows as text, never as a link.
 *
 * @see https://docs.discord.com/developers/resources/webhook#execute-webhook
 */
final readonly class ForumAnnouncement
{
    /** The most characters of a thread name. */
    public const int MAX_THREAD_NAME = 100;

    /** The most characters of a message. */
    public const int MAX_CONTENT = 2_000;

    private function __construct(
        private Title $title,
        private TableDetails $details,
        private Location $location,
        private Url $url,
        private ForumTags $tags,
        private Systems $systems,
        private string $locale,
    ) {
    }

    /**
     * @param Url    $url    the post on the site
     * @param string $locale the locale of the system names, as tilttek/rpg-systems reads it
     *
     * @throws InvalidPost when the URL is not in https
     */
    public static function of(Title $title, TableDetails $details, Location $location, Url $url, ForumTags $tags, Systems $systems, string $locale = 'en'): self
    {
        if ('https' !== $url->scheme) {
            throw InvalidPost::because(\sprintf('A Discord announcement links to the post in https; "%s" is not.', $url->toString()));
        }

        return new self($title, $details, $location, $url, $tags, $systems, $locale);
    }

    /**
     * The message in English, cut so that the link at its end always fits. An application that speaks another
     * language passes its own to {@see self::payload()}, with what members wrote in it escaped.
     */
    public function content(): string
    {
        $details = $this->details;
        $names = array_map(fn (string $system): string => $this->systems->has($system) ? $this->systems->get($system)->name($this->locale) : $system, $details->systems);
        $lines = [
            'Systems: '.implode(', ', $names),
            'Languages: '.implode(', ', $details->languages),
            (PostKind::Table === $details->kind ? 'Open seats: ' : 'Players: ').$details->seats->count,
            'Where: '.(null === $this->location->area ? 'online' : self::escaped($this->location->area)),
        ];

        if ($details->forBeginners) {
            $lines[] = PostKind::Table === $details->kind ? 'Beginners welcome' : 'Beginners';
        }

        if ($details->format instanceof GameFormat) {
            $lines[] = 'Format: '.(GameFormat::Campaign === $details->format ? 'campaign' : 'one-shot');
        }

        if ([] !== $details->safetyTools) {
            $lines[] = 'Safety tools: '.implode(', ', Values::toolValues($details->safetyTools));
        }

        // A canonical Url is ASCII, percent-encoded: its bytes are its characters.
        $link = "\n".$this->url->toString();

        return mb_substr(implode("\n", $lines), 0, self::MAX_CONTENT - \strlen($link), 'UTF-8').$link;
    }

    /**
     * The JSON body of the webhook request.
     *
     * @return array{thread_name: string, content: string, applied_tags: list<string>, allowed_mentions: array{parse: list<never>}}
     */
    public function payload(?string $content = null): array
    {
        return [
            'thread_name' => mb_substr($this->title->value, 0, self::MAX_THREAD_NAME, 'UTF-8'),
            'content' => mb_substr($content ?? $this->content(), 0, self::MAX_CONTENT, 'UTF-8'),
            'applied_tags' => $this->tags->for($this->details, $this->location->isOnline()),
            'allowed_mentions' => ['parse' => []],
        ];
    }

    /**
     * Every ASCII punctuation escaped, which Discord's Markdown then shows as itself, a bare address included.
     */
    private static function escaped(string $text): string
    {
        return addcslashes($text, '!../:..@[..`{..~');
    }
}
