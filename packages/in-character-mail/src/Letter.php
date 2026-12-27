<?php

declare(strict_types=1);

namespace Tilttek\InCharacterMail;

use DateTimeImmutable;
use Tilttek\InCharacterMail\Exception\InvalidMail;
use Tilttek\InCharacterMail\Internal\Guard;

/**
 * A letter written in character, as the game master reads it: its plain text, its cipher, where it stands, who opened
 * it and who solved its cipher.
 */
final readonly class Letter
{
    public const int MAX_SUBJECT_BYTES = 200;

    public const int MAX_BODY_BYTES = 20_000;

    /** A cipher may write a letter of the alphabet as several characters, a symbol of another script for instance. */
    public const int MAX_CIPHER_TEXT_BYTES = 4 * self::MAX_BODY_BYTES;

    public const int MAX_CIPHER_KEY_BYTES = 200;

    public const int MAX_NAME_BYTES = 100;

    public const int MAX_RECIPIENTS = 20;

    /**
     * @param string|null  $character           the sheet of the writer's character; null when the game master voices
     *                                          another character
     * @param string       $signature           the name the letter is signed with
     * @param list<string> $recipients          the correspondents it goes to
     * @param list<string> $npcRecipients       the characters of the game master it goes to, by name
     * @param int          $expectedOn          the day it was due to arrive when written, the only one its writer knows
     * @param int          $arrivesOn           the day it arrives, once the game master delays, holds or hastens it
     * @param string|null  $cipher              the name of the game cipher it is written in, with its key and the text
     *                                          its readers see until they solve it
     * @param list<string> $readBy              the recipients who opened it
     * @param list<string> $solvedBy            the readers who solved its cipher
     * @param int          $revision            how many times the store has saved it: 0 for a letter not kept yet
     * @param list<string> $withdrawnRecipients the recipients withdrawn from the campaign before it reached them: it
     *                                          never reaches them, even if they are enrolled again
     * @param bool         $leftUnanswered      whether the game master read it and chose not to answer it
     *
     * @throws InvalidMail when a value is out of its shape, or the letter does not hold together
     */
    public function __construct(
        public string $id,
        public string $campaign,
        public string $author,
        public ?string $character,
        public string $signature,
        public array $recipients,
        public array $npcRecipients,
        public string $subject,
        public string $body,
        public DateTimeImmutable $writtenAt,
        public int $writtenOn,
        public int $expectedOn,
        public int $arrivesOn,
        public bool $sealed = true,
        public ?string $inReplyTo = null,
        public ?string $cipher = null,
        public ?string $cipherKey = null,
        public ?string $cipherText = null,
        public LetterStatus $status = LetterStatus::Posted,
        public ?Interception $interception = null,
        public array $readBy = [],
        public array $solvedBy = [],
        public int $revision = 0,
        public array $withdrawnRecipients = [],
        public bool $leftUnanswered = false,
    ) {
        Guard::identifier($id, 'a letter');
        Guard::identifier($campaign, 'a campaign');
        Guard::identifier($author, 'a writer');
        Guard::text($signature, self::MAX_NAME_BYTES, 'The signature of a letter');
        Guard::text($subject, self::MAX_SUBJECT_BYTES, 'The subject of a letter');
        Guard::text($body, self::MAX_BODY_BYTES, 'The body of a letter', lines: true);
        Guard::range(\count($recipients) + \count($npcRecipients), 1, self::MAX_RECIPIENTS, 'The recipients of a letter');
        Guard::range($writtenOn, -Campaign::MAX_DAY, Campaign::MAX_DAY, 'The day a letter is written');
        Guard::range($expectedOn, $writtenOn, Campaign::MAX_DAY + Campaign::MAX_DELIVERY_DAYS, 'The day a letter is due');
        Guard::range($arrivesOn, $writtenOn, Campaign::MAX_DAY + Campaign::MAX_DELIVERY_DAYS, 'The day a letter arrives');
        Guard::range($revision, 0, \PHP_INT_MAX, 'The revision of a letter');

        if (null !== $character) {
            Guard::identifier($character, 'a character');
        }

        foreach ([...$recipients, ...$readBy, ...$solvedBy, ...$withdrawnRecipients] as $member) {
            Guard::identifier($member, 'a recipient');
        }

        foreach ($npcRecipients as $name) {
            Guard::text($name, self::MAX_NAME_BYTES, 'The name of a character');
        }

        Guard::distinct($recipients, 'A letter');
        Guard::distinct($npcRecipients, 'A letter');
        Guard::distinct($readBy, 'The readers of a letter');
        Guard::distinct($solvedBy, 'The solvers of a letter');
        Guard::distinct($withdrawnRecipients, 'The withdrawn recipients of a letter');

        if ([] !== array_diff($withdrawnRecipients, $recipients)) {
            throw InvalidMail::because('A letter withdraws only its own recipients.');
        }

        if (\in_array($author, $recipients, true)) {
            throw InvalidMail::because('A letter goes to someone other than its writer.');
        }

        if (null !== $inReplyTo) {
            Guard::identifier($inReplyTo, 'the letter answered');
        }

        if (null === $cipher) {
            if (null !== $cipherKey || null !== $cipherText) {
                throw InvalidMail::because('A letter has a key and a text in cipher only with its cipher.');
            }
        } else {
            Guard::identifier($cipher, 'a cipher');
            Guard::text($cipherKey ?? '', self::MAX_CIPHER_KEY_BYTES, 'The key of a cipher');
            Guard::text($cipherText ?? '', self::MAX_CIPHER_TEXT_BYTES, 'The text in cipher of a letter', lines: true);
        }

        if (LetterStatus::Intercepted === $status && !$interception instanceof Interception) {
            throw InvalidMail::because('An intercepted letter says how.');
        }
    }

    public function isRecipient(string $member): bool
    {
        return \in_array($member, $this->recipients, true);
    }

    /** Whether it reached the member as one of its recipients by this day of the campaign. */
    public function reaches(string $member, int $today): bool
    {
        return $this->isRecipient($member) && !\in_array($member, $this->withdrawnRecipients, true) && $this->isDeliveredOn($today);
    }

    /** Whether it reached its recipients by this day of the campaign. */
    public function isDeliveredOn(int $today): bool
    {
        return LetterStatus::Posted === $this->status && $this->arrivesOn <= $today;
    }

    /** Whether it is still on its way on this day of the campaign, and may be intercepted, delayed or lost. */
    public function isInTransitOn(int $today): bool
    {
        return LetterStatus::Posted === $this->status && $this->arrivesOn > $today;
    }

    public function isSealBroken(): bool
    {
        return $this->sealed && true === $this->interception?->opened;
    }

    public function savedFirst(): self
    {
        return $this->with();
    }

    public function intercepted(Interception $interception): self
    {
        return $this->with(status: LetterStatus::Intercepted, interception: $interception);
    }

    /** The letter on its way again, released or delayed, to arrive on this day. */
    public function sentOn(int $arrivesOn): self
    {
        return $this->with(status: LetterStatus::Posted, arrivesOn: $arrivesOn);
    }

    public function lost(): self
    {
        return $this->with(status: LetterStatus::Lost);
    }

    public function openedBy(string $member): self
    {
        return $this->with(readBy: [...$this->readBy, $member]);
    }

    public function solvedByMember(string $member): self
    {
        return $this->with(solvedBy: [...$this->solvedBy, $member]);
    }

    /** The letter for a recipient withdrawn from the campaign before it reached them. */
    public function withdrawnFrom(string $member): self
    {
        return $this->with(withdrawnRecipients: [...$this->withdrawnRecipients, $member]);
    }

    /** The letter the game master read and chose not to answer. */
    public function leftWithoutAnswer(): self
    {
        return $this->with(leftUnanswered: true);
    }

    /**
     * The saved form of a letter, one revision on.
     *
     * @param list<string>|null $readBy
     * @param list<string>|null $solvedBy
     * @param list<string>|null $withdrawnRecipients
     */
    private function with(
        ?LetterStatus $status = null,
        ?Interception $interception = null,
        ?int $arrivesOn = null,
        ?array $readBy = null,
        ?array $solvedBy = null,
        ?array $withdrawnRecipients = null,
        ?bool $leftUnanswered = null,
    ): self {
        return new self(
            $this->id,
            $this->campaign,
            $this->author,
            $this->character,
            $this->signature,
            $this->recipients,
            $this->npcRecipients,
            $this->subject,
            $this->body,
            $this->writtenAt,
            $this->writtenOn,
            $this->expectedOn,
            $arrivesOn ?? $this->arrivesOn,
            $this->sealed,
            $this->inReplyTo,
            $this->cipher,
            $this->cipherKey,
            $this->cipherText,
            $status ?? $this->status,
            $interception ?? $this->interception,
            $readBy ?? $this->readBy,
            $solvedBy ?? $this->solvedBy,
            $this->revision + 1,
            $withdrawnRecipients ?? $this->withdrawnRecipients,
            $leftUnanswered ?? $this->leftUnanswered,
        );
    }
}
