<?php

declare(strict_types=1);

namespace Tilttek\PlayerKnowledge;

use Tilttek\PlayerKnowledge\Exception\InvalidKnowledge;
use Tilttek\PlayerKnowledge\Internal\Identifier;
use Tilttek\PlayerKnowledge\Internal\Text;

/**
 * A secret of a campaign the game master may reveal: a title that names it on the page of what a character knows, and
 * where its text lives. A secret is kept at a version, raised at each save.
 */
final readonly class Secret
{
    /**
     * @throws InvalidKnowledge when an identifier or the title is out of its shape, or the version is negative
     */
    public function __construct(
        public string $id,
        public string $campaign,
        public string $title,
        public ?Origin $origin = null,
        public int $version = 0,
    ) {
        Identifier::check($id, 'a secret');
        Identifier::check($campaign, 'a campaign');
        Text::title($title);

        if ($version < 0) {
            throw InvalidKnowledge::because('The version of a secret is 0 or more.');
        }
    }

    /**
     * A copy with the values given changed; an origin given as null is kept, and removed by $withoutOrigin.
     *
     * @throws InvalidKnowledge when a value is out of its shape
     */
    public function with(?string $title = null, ?Origin $origin = null, bool $withoutOrigin = false, ?int $version = null): self
    {
        return new self(
            $this->id,
            $this->campaign,
            $title ?? $this->title,
            $withoutOrigin ? null : $origin ?? $this->origin,
            $version ?? $this->version,
        );
    }
}
