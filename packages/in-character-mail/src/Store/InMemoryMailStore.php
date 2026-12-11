<?php

declare(strict_types=1);

namespace Tilttek\InCharacterMail\Store;

use Override;
use Tilttek\InCharacterMail\Campaign;
use Tilttek\InCharacterMail\Contract\MailStoreInterface;
use Tilttek\InCharacterMail\Correspondent;
use Tilttek\InCharacterMail\Exception\MailConflict;
use Tilttek\InCharacterMail\Letter;

/**
 * The campaigns in memory, for tests: they last as long as the object.
 */
final class InMemoryMailStore implements MailStoreInterface
{
    /** @var array<string, Campaign> */
    private array $campaigns = [];

    /** @var array<string, Correspondent> by campaign and member, in the order first kept */
    private array $correspondents = [];

    /** @var array<string, Letter> by identifier, in the order first kept */
    private array $letters = [];

    #[Override]
    public function campaign(string $id): ?Campaign
    {
        return $this->campaigns[$id] ?? null;
    }

    #[Override]
    public function saveCampaign(Campaign $campaign): void
    {
        if ($campaign->revision !== ($this->campaign($campaign->id)->revision ?? 0) + 1) {
            throw MailConflict::because(\sprintf('The campaign "%s" has changed since it was read: reload it and try again.', $campaign->id));
        }

        $this->campaigns[$campaign->id] = $campaign;
    }

    #[Override]
    public function correspondents(string $campaign): array
    {
        return array_values(array_filter($this->correspondents, static fn (Correspondent $correspondent): bool => $correspondent->campaign === $campaign));
    }

    #[Override]
    public function saveCorrespondent(Correspondent $correspondent): void
    {
        $this->correspondents[$correspondent->campaign."\n".$correspondent->member] = $correspondent;
    }

    #[Override]
    public function removeCorrespondent(string $campaign, string $member): void
    {
        unset($this->correspondents[$campaign."\n".$member]);
    }

    #[Override]
    public function letter(string $id): ?Letter
    {
        return $this->letters[$id] ?? null;
    }

    #[Override]
    public function letters(string $campaign): array
    {
        return array_values(array_filter($this->letters, static fn (Letter $letter): bool => $letter->campaign === $campaign));
    }

    #[Override]
    public function saveLetter(Letter $letter): void
    {
        if ($letter->revision !== ($this->letter($letter->id)->revision ?? 0) + 1) {
            throw MailConflict::because(\sprintf('The letter "%s" has changed since it was read: reload it and try again.', $letter->id));
        }

        $this->letters[$letter->id] = $letter;
    }
}
