<?php

declare(strict_types=1);

namespace Tilttek\InCharacterMail\Contract;

use Tilttek\InCharacterMail\Campaign;
use Tilttek\InCharacterMail\Correspondent;
use Tilttek\InCharacterMail\Exception\MailConflict;
use Tilttek\InCharacterMail\Letter;

/**
 * Keeps the campaigns, their correspondents and their letters. The service checks every rule before it writes; the
 * store keeps what it is given, and saves a campaign or a letter only over the revision it was read at, so that two
 * writers never both move the day nor both change one letter.
 */
interface MailStoreInterface
{
    /** The campaign, or null when none has the identifier. */
    public function campaign(string $id): ?Campaign;

    /**
     * @throws MailConflict when the campaign does not follow the revision kept: another writer saved it first
     */
    public function saveCampaign(Campaign $campaign): void;

    /**
     * The correspondents of the campaign, in the order they were enrolled.
     *
     * @return list<Correspondent>
     */
    public function correspondents(string $campaign): array;

    public function saveCorrespondent(Correspondent $correspondent): void;

    public function removeCorrespondent(string $campaign, string $member): void;

    /** The letter, or null when none has the identifier. */
    public function letter(string $id): ?Letter;

    /**
     * The letters of the campaign, in the order they were written.
     *
     * @return list<Letter>
     */
    public function letters(string $campaign): array;

    /**
     * @throws MailConflict when the letter does not follow the revision kept
     */
    public function saveLetter(Letter $letter): void;
}
