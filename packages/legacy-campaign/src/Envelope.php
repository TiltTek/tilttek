<?php

declare(strict_types=1);

namespace Tilttek\LegacyCampaign;

use Tilttek\LegacyCampaign\Exception\InvalidLegacyCampaign;
use Tilttek\LegacyCampaign\Internal\Guard;

/**
 * A sealed envelope: what its outside says, the condition that opens it, and what it holds — a text kept from the
 * players until then, and the elements it unlocks.
 */
final readonly class Envelope
{
    public const int MAX_LABEL_BYTES = 255;

    public const int MAX_CONTENT_BYTES = 20_000;

    public const int MAX_UNLOCKS = 64;

    public string $content;

    /** @var list<string> */
    public array $unlocks;

    /**
     * @param string       $label   what the players read on the outside: "Open when the city falls"
     * @param string       $content what they read once it is open; line feeds allowed, a "\r\n" kept as "\n"
     * @param list<string> $unlocks the elements the envelope unlocks when it opens
     *
     * @throws InvalidLegacyCampaign when a value is out of its shape
     */
    public function __construct(
        public string $id,
        public string $campaign,
        public string $label,
        public Condition $condition,
        string $content = '',
        array $unlocks = [],
    ) {
        Guard::identifier($id, 'an envelope');
        Guard::identifier($campaign, 'a campaign');
        Guard::text($label, self::MAX_LABEL_BYTES, 'The label of an envelope');
        $this->content = Guard::text($content, self::MAX_CONTENT_BYTES, 'The content of an envelope', blank: true, lines: true);
        $this->unlocks = Guard::elements($unlocks, self::MAX_UNLOCKS, 'An envelope');
    }
}
