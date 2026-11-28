<?php

declare(strict_types=1);

namespace Tilttek\HomebrewHub\View;

use Tilttek\HomebrewHub\Subscription;
use Tilttek\TableRules\Diff\RulebookDiff;

/**
 * A homebrew a table follows, as plain data: the release adopted, the latest one, where the table stands, and what
 * changed from the release adopted to the latest when an update is available.
 */
final readonly class SubscriptionView
{
    /**
     * @param ?int          $latest  the number of the latest release, null when the homebrew is no longer found
     * @param ?string       $title   the title of the homebrew, null when it is no longer found
     * @param ?RulebookDiff $changes from the release adopted to the latest, when an update is available
     */
    public function __construct(
        public Subscription $subscription,
        public SubscriptionState $state,
        public ?int $latest = null,
        public ?string $title = null,
        public ?RulebookDiff $changes = null,
    ) {
    }

    /**
     * @return array{homebrew: string, title: ?string, adopted: int, latest: ?int, state: string, adoptedAt: string, adoptedBy: string, changes: ?array<string, mixed>}
     */
    public function toArray(): array
    {
        return [
            'homebrew' => $this->subscription->homebrew,
            'title' => $this->title,
            'adopted' => $this->subscription->release,
            'latest' => $this->latest,
            'state' => $this->state->value,
            'adoptedAt' => $this->subscription->adoptedAt->format(\DATE_ATOM),
            'adoptedBy' => $this->subscription->adoptedBy,
            'changes' => $this->changes?->toArray(),
        ];
    }
}
