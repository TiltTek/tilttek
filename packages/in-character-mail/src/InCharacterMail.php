<?php

declare(strict_types=1);

namespace Tilttek\InCharacterMail;

use DateTimeImmutable;
use Tilttek\InCharacterMail\Contract\GameCipherInterface;
use Tilttek\InCharacterMail\Contract\MailStoreInterface;
use Tilttek\InCharacterMail\Exception\CampaignNotFound;
use Tilttek\InCharacterMail\Exception\InvalidMail;
use Tilttek\InCharacterMail\Exception\LetterNotFound;
use Tilttek\InCharacterMail\Exception\MailConflict;
use Tilttek\InCharacterMail\Exception\NotAllowed;
use Tilttek\InCharacterMail\Internal\Guard;

/**
 * The mail of a campaign between sessions: characters write to each other, and to the characters of the game master;
 * a letter takes days of the campaign to arrive, the game master may hold, delay or lose it on its way, and reads every
 * one of them — which each writer is told before sending.
 */
final readonly class InCharacterMail
{
    public const int MAX_CORRESPONDENTS = 50;

    public const int MAX_LETTERS = 10_000;

    /** @var array<string, GameCipherInterface> */
    private array $ciphers;

    /**
     * @param iterable<GameCipherInterface> $ciphers the game ciphers a letter may be written in
     *
     * @throws InvalidMail when two ciphers share a name, or a name is out of the shape of an identifier
     */
    public function __construct(
        private MailStoreInterface $store,
        iterable $ciphers = [],
    ) {
        $byName = [];

        foreach ($ciphers as $cipher) {
            $name = Guard::identifier($cipher->name(), 'a cipher');

            if (isset($byName[$name])) {
                throw InvalidMail::because(\sprintf('Two ciphers are named "%s".', $name));
            }

            $byName[$name] = $cipher;
        }

        $this->ciphers = $byName;
    }

    /**
     * @throws InvalidMail  when the campaign is not new
     * @throws MailConflict when a campaign already has the identifier
     */
    public function createCampaign(Campaign $campaign): Campaign
    {
        if (0 !== $campaign->revision) {
            throw InvalidMail::because('A campaign is created new, never saved before.');
        }

        if ($this->store->campaign($campaign->id) instanceof Campaign) {
            throw MailConflict::because(\sprintf('A campaign "%s" already exists.', $campaign->id));
        }

        $kept = $campaign->savedOn($campaign->today);
        $this->store->saveCampaign($kept);

        return $kept;
    }

    /**
     * @throws CampaignNotFound when no campaign has the identifier
     */
    public function campaign(string $id): Campaign
    {
        return $this->store->campaign($id) ?? throw CampaignNotFound::withId($id);
    }

    /**
     * Moves the story on to a later day: the letters due by then arrive.
     *
     * @throws CampaignNotFound when no campaign has the identifier
     * @throws NotAllowed       when the member is not the game master
     * @throws MailConflict     when the day comes before the one the campaign has reached
     * @throws InvalidMail      when the day is out of range
     */
    public function advanceTo(string $campaign, int $day, string $by): Campaign
    {
        $kept = $this->gameMaster($campaign, $by);

        if ($day < $kept->today) {
            throw MailConflict::because(\sprintf('The campaign "%s" is on day %d: its days only go forward.', $campaign, $kept->today));
        }

        $moved = $kept->savedOn($day);
        $this->store->saveCampaign($moved);

        return $moved;
    }

    /**
     * Enrols a member and their character as a correspondent of the campaign.
     *
     * @throws CampaignNotFound when no campaign has the identifier
     * @throws NotAllowed       when the member enrolling them is not the game master
     * @throws MailConflict     when the member is the game master or already enrolled, or another has the character
     * @throws InvalidMail      when the campaign already has its 50 correspondents
     */
    public function enrol(Correspondent $correspondent, string $by): Correspondent
    {
        $campaign = $this->gameMaster($correspondent->campaign, $by);
        $enrolled = $this->store->correspondents($campaign->id);

        if ($correspondent->member === $campaign->gameMaster) {
            throw MailConflict::because('The game master runs the campaign and writes as the characters it voices.');
        }

        foreach ($enrolled as $other) {
            if ($other->member === $correspondent->member || $other->character === $correspondent->character) {
                throw MailConflict::because(\sprintf('"%s" or the character "%s" is already a correspondent.', $correspondent->member, $correspondent->character));
            }
        }

        if (\count($enrolled) >= self::MAX_CORRESPONDENTS) {
            throw InvalidMail::because(\sprintf('A campaign has %d correspondents at most.', self::MAX_CORRESPONDENTS));
        }

        $this->store->saveCorrespondent($correspondent);

        return $correspondent;
    }

    /**
     * Takes a correspondent out of the campaign: they write and receive no more letters, those on their way to them
     * included, and keep reading those they wrote or that reached them.
     *
     * @throws CampaignNotFound when no campaign has the identifier
     * @throws NotAllowed       when the member is not the game master
     * @throws MailConflict     when the member is not a correspondent, or a letter was saved by another writer first
     */
    public function withdraw(string $campaign, string $member, string $by): void
    {
        $kept = $this->gameMaster($campaign, $by);
        $this->correspondent($campaign, $member);

        foreach ($this->store->letters($campaign) as $letter) {
            // A letter keeps the mark of an earlier withdrawal: a member enrolled again may meet it here.
            $marked = \in_array($member, $letter->withdrawnRecipients, true);

            if ($letter->isRecipient($member) && !$marked && !$letter->isDeliveredOn($kept->today)) {
                $this->store->saveLetter($letter->withdrawnFrom($member));
            }
        }

        $this->store->removeCorrespondent($campaign, $member);
    }

    /**
     * @return list<Correspondent> in the order they were enrolled
     */
    public function correspondents(string $campaign): array
    {
        return $this->store->correspondents($campaign);
    }

    /**
     * Sends a letter on the day the campaign has reached; it arrives the days of the campaign later. A correspondent
     * signs with their character; the game master signs with the name of the character it voices.
     *
     * @param bool         $toldGameMasterReads whether the writer was shown, before sending, that the game master
     *                                          reads every letter: a letter is refused otherwise
     * @param list<string> $to                  the correspondents it goes to
     * @param list<string> $toNpcs              the characters of the game master it goes to, by name
     * @param bool         $sealed              a sealed letter opened on its way arrives with its seal broken
     * @param string|null  $npc                 the character the game master signs as; for the game master only
     * @param string|null  $inReplyTo           a letter the writer received
     * @param string|null  $cipher              the name of a game cipher given to the service, with $cipherKey
     *
     * @throws CampaignNotFound when no campaign has the identifier
     * @throws NotAllowed       when the writer was not told the game master reads it, is not a correspondent, or answers
     *                          a letter they did not receive or that does not exist: one refusal for both
     * @throws MailConflict     when a letter already has the identifier, or a recipient is not a correspondent
     * @throws InvalidMail      when the letter does not hold together, the cipher is unknown, or the campaign already
     *                          holds its 10,000 letters
     */
    public function send(
        string $id,
        string $campaign,
        string $author,
        string $subject,
        string $body,
        DateTimeImmutable $at,
        bool $toldGameMasterReads,
        array $to = [],
        array $toNpcs = [],
        bool $sealed = true,
        ?string $npc = null,
        ?string $inReplyTo = null,
        ?string $cipher = null,
        ?string $cipherKey = null,
    ): Letter {
        $kept = $this->campaign($campaign);

        if (!$toldGameMasterReads) {
            throw NotAllowed::because('A writer is told, before sending, that the game master reads every letter.');
        }

        [$character, $signature] = $this->signature($kept, $author, $npc, $to);

        foreach ($to as $recipient) {
            $this->correspondent($campaign, $recipient);
        }

        if ($this->store->letter($id) instanceof Letter) {
            throw MailConflict::because(\sprintf('A letter "%s" already exists.', $id));
        }

        if (\count($this->store->letters($campaign)) >= self::MAX_LETTERS) {
            throw InvalidMail::because(\sprintf('A campaign holds %d letters at most.', self::MAX_LETTERS));
        }

        if (null !== $inReplyTo) {
            $answered = $this->store->letter($inReplyTo);

            if (!$answered instanceof Letter || $answered->campaign !== $campaign || ($author !== $kept->gameMaster && !$answered->reaches($author, $kept->today))) {
                throw NotAllowed::because(\sprintf('"%s" answers only a letter they received.', $author));
            }
        }

        $arrivesOn = $kept->today + $kept->deliveryDays;
        $letter = new Letter(
            $id,
            $campaign,
            $author,
            $character,
            $signature,
            $to,
            $toNpcs,
            $subject,
            $body,
            $at,
            $kept->today,
            $arrivesOn,
            $arrivesOn,
            $sealed,
            $inReplyTo,
            $cipher,
            $cipherKey,
            $this->encipher($body, $cipher, $cipherKey),
            revision: 1,
        );
        $this->store->saveLetter($letter);

        return $letter;
    }

    /**
     * The letter as it truly stands, whoever asks: for the application and the game master's own tools, never for a
     * member's request, which goes through view().
     *
     * @throws LetterNotFound when no letter has the identifier
     */
    public function letter(string $id): Letter
    {
        return $this->store->letter($id) ?? throw LetterNotFound::withId($id);
    }

    /**
     * Every letter of the campaign, as it truly stands, for the game master.
     *
     * @return list<Letter> in the order they were written
     *
     * @throws CampaignNotFound when no campaign has the identifier
     * @throws NotAllowed       when the member is not the game master
     */
    public function letters(string $campaign, string $by): array
    {
        $this->gameMaster($campaign, $by);

        return $this->store->letters($campaign);
    }

    /**
     * The letters still on their way, which the game master may intercept, delay or lose.
     *
     * @return list<Letter> in the order they were written
     *
     * @throws CampaignNotFound when no campaign has the identifier
     * @throws NotAllowed       when the member is not the game master
     */
    public function inTransit(string $campaign, string $by): array
    {
        $today = $this->gameMaster($campaign, $by)->today;

        return array_values(array_filter($this->store->letters($campaign), static fn (Letter $letter): bool => $letter->isInTransitOn($today)));
    }

    /**
     * The letters of the correspondents that reached a character of the game master and await an answer: neither
     * answered to their writer, by any character the game master voices, nor left without an answer.
     *
     * @return list<Letter> in the order they arrived
     *
     * @throws CampaignNotFound when no campaign has the identifier
     * @throws NotAllowed       when the member is not the game master
     */
    public function awaitingAnswer(string $campaign, string $by): array
    {
        $awaiting = $this->unanswered($this->gameMaster($campaign, $by));
        // usort() numbers the list again from 0.
        usort($awaiting, static fn (Letter $a, Letter $b): int => $a->arrivesOn <=> $b->arrivesOn);

        return $awaiting;
    }

    /**
     * Files a letter as read, without an answer: it leaves the letters awaiting one, and its writer is not told. The
     * game master may still answer it.
     *
     * @throws LetterNotFound when no letter has the identifier, or the member is not the game master of its campaign
     * @throws MailConflict   when the letter awaits no answer of the game master
     */
    public function leaveUnanswered(string $letter, string $by): Letter
    {
        [$kept, $campaign] = $this->handledBy($letter, $by);

        if (!array_any($this->unanswered($campaign), static fn (Letter $awaiting): bool => $awaiting->id === $letter)) {
            throw MailConflict::because(\sprintf('The letter "%s" awaits no answer.', $letter));
        }

        $left = $kept->leftWithoutAnswer();
        $this->store->saveLetter($left);

        return $left;
    }

    /**
     * The letters that reached the member, in the order they arrived.
     *
     * @return list<LetterView>
     *
     * @throws CampaignNotFound when no campaign has the identifier
     */
    public function inbox(string $campaign, string $member): array
    {
        $kept = $this->campaign($campaign);
        $received = array_filter(
            $this->store->letters($campaign),
            static fn (Letter $letter): bool => $letter->reaches($member, $kept->today),
        );
        // usort() numbers the list again from 0.
        usort($received, static fn (Letter $a, Letter $b): int => $a->arrivesOn <=> $b->arrivesOn);

        return array_map(fn (Letter $letter): LetterView => $this->viewOf($kept, $letter, $member), $received);
    }

    /**
     * The letters the member wrote, as their writer sees them.
     *
     * @return list<LetterView> in the order they were written
     *
     * @throws CampaignNotFound when no campaign has the identifier
     */
    public function outbox(string $campaign, string $member): array
    {
        $kept = $this->campaign($campaign);

        return array_values(array_map(
            fn (Letter $letter): LetterView => $this->viewOf($kept, $letter, $member),
            array_filter($this->store->letters($campaign), static fn (Letter $letter): bool => $letter->author === $member),
        ));
    }

    /**
     * The letter as the member reads it, without marking it read.
     *
     * @throws LetterNotFound when no letter has the identifier, or the member does not read it: not its writer, not a
     *                        recipient it reached, not the interceptor who opened it, nor the game master
     */
    public function view(string $letter, string $member): LetterView
    {
        $kept = $this->letter($letter);

        return $this->viewOf($this->campaign($kept->campaign), $kept, $member);
    }

    /**
     * Opens the letter: a recipient who opens it counts as having read it.
     *
     * @throws LetterNotFound when no letter has the identifier, or the member does not read it
     */
    public function open(string $letter, string $member): LetterView
    {
        $kept = $this->letter($letter);
        $campaign = $this->campaign($kept->campaign);
        $view = $this->viewOf($campaign, $kept, $member);

        if ($kept->isRecipient($member) && !\in_array($member, $kept->readBy, true)) {
            $kept = $kept->openedBy($member);
            $this->store->saveLetter($kept);
            $view = $this->viewOf($campaign, $kept, $member);
        }

        return $view;
    }

    /**
     * Tries to solve the cipher of a letter. Letters, digits and their case are compared, nothing else: "Meet at dawn"
     * solves "MEET AT DAWN!". A reader who solves it then reads the plain text.
     *
     * @throws LetterNotFound when no letter has the identifier, or the member does not read it
     * @throws MailConflict   when the letter is not in cipher
     * @throws InvalidMail    when the attempt is blank or too long
     */
    public function solve(string $letter, string $member, string $attempt): bool
    {
        $kept = $this->letter($letter);
        $view = $this->viewOf($this->campaign($kept->campaign), $kept, $member);
        Guard::text($attempt, Letter::MAX_BODY_BYTES, 'An attempt at a cipher', lines: true);

        if (null === $kept->cipher) {
            throw MailConflict::because(\sprintf('The letter "%s" is not in cipher.', $letter));
        }

        if ($this->solution($attempt) !== $this->solution($kept->body)) {
            return false;
        }

        if ($view->enciphered) {
            $this->store->saveLetter($kept->solvedByMember($member));
        }

        return true;
    }

    /**
     * Stops a letter on its way. A correspondent who intercepts it and opens it reads it; a sealed letter opened arrives,
     * if it is released, with its seal broken. A letter is intercepted once.
     *
     * @param string|null $interceptor the correspondent whose character takes it; null for a hand of the game master's
     *                                 world
     *
     * @throws LetterNotFound when no letter has the identifier, or the member is not the game master of its campaign
     * @throws MailConflict   when the letter is no longer on its way or was intercepted before, or the interceptor is
     *                        not a correspondent or writes or receives it
     */
    public function intercept(string $letter, string $by, ?string $interceptor = null, bool $opened = true): Letter
    {
        [$kept, $campaign] = $this->onItsWay($letter, $by);

        if ($kept->interception instanceof Interception) {
            throw MailConflict::because(\sprintf('The letter "%s" was intercepted once already.', $letter));
        }

        if (null !== $interceptor) {
            $this->correspondent($campaign->id, $interceptor);

            if ($interceptor === $kept->author || $kept->isRecipient($interceptor)) {
                throw MailConflict::because(\sprintf('"%s" writes or receives the letter "%s": another character intercepts it.', $interceptor, $letter));
            }
        }

        $intercepted = $kept->intercepted(new Interception($interceptor, $opened, $campaign->today));
        $this->store->saveLetter($intercepted);

        return $intercepted;
    }

    /**
     * Lets an intercepted letter go on, to arrive on a day from the one the campaign has reached up to a year after it.
     *
     * @throws LetterNotFound when no letter has the identifier, or the member is not the game master of its campaign
     * @throws MailConflict   when the letter is not held
     * @throws InvalidMail    when the day is out of range
     */
    public function release(string $letter, string $by, int $arrivesOn): Letter
    {
        [$kept, $campaign] = $this->handledBy($letter, $by);

        if (LetterStatus::Intercepted !== $kept->status) {
            throw MailConflict::because(\sprintf('The letter "%s" is not held.', $letter));
        }

        return $this->sendOn($kept, $campaign, $arrivesOn);
    }

    /**
     * Delays or hastens a letter on its way, to arrive on a day from the one the campaign has reached up to a year
     * after it; its writer keeps the day it was due.
     *
     * @throws LetterNotFound when no letter has the identifier, or the member is not the game master of its campaign
     * @throws MailConflict   when the letter is no longer on its way
     * @throws InvalidMail    when the day is out of range
     */
    public function reschedule(string $letter, string $by, int $arrivesOn): Letter
    {
        [$kept, $campaign] = $this->onItsWay($letter, $by);

        return $this->sendOn($kept, $campaign, $arrivesOn);
    }

    /**
     * Loses a letter on its way or held: it never arrives, and its writer is not told.
     *
     * @throws LetterNotFound when no letter has the identifier, or the member is not the game master of its campaign
     * @throws MailConflict   when the letter has arrived or is lost already
     */
    public function lose(string $letter, string $by): Letter
    {
        [$kept, $campaign] = $this->handledBy($letter, $by);

        if (!$kept->isInTransitOn($campaign->today) && LetterStatus::Intercepted !== $kept->status) {
            throw MailConflict::because(\sprintf('The letter "%s" has arrived or is lost already.', $letter));
        }

        $lost = $kept->lost();
        $this->store->saveLetter($lost);

        return $lost;
    }

    /**
     * Who signs: the correspondent's character, or the character the game master voices.
     *
     * @param list<string> $to
     *
     * @return array{?string, string} the character's sheet and the signature
     */
    private function signature(Campaign $campaign, string $author, ?string $npc, array $to): array
    {
        if ($author === $campaign->gameMaster) {
            if (null === $npc) {
                throw InvalidMail::because('The game master signs a letter with the name of the character it voices.');
            }

            if ([] === $to) {
                throw InvalidMail::because('A letter of the game master goes to a correspondent.');
            }

            return [null, $npc];
        }

        $correspondent = $this->findCorrespondent($campaign->id, $author)
            ?? throw NotAllowed::because(\sprintf('"%s" is not a correspondent of the campaign "%s".', $author, $campaign->id));

        if (null !== $npc) {
            throw InvalidMail::because('Only the game master signs as another character.');
        }

        return [$correspondent->character, $correspondent->characterName];
    }

    private function encipher(string $body, ?string $cipher, ?string $key): ?string
    {
        if (null === $cipher && null === $key) {
            return null;
        }

        if (null === $cipher || null === $key) {
            throw InvalidMail::because('A letter in cipher names its cipher and its key.');
        }

        $game = $this->ciphers[$cipher] ?? throw InvalidMail::because(\sprintf('No cipher "%s".', $cipher));

        return $game->encipher($body, $key);
    }

    /**
     * @return array<int, Letter> in the order they were written
     */
    private function unanswered(Campaign $campaign): array
    {
        $letters = $this->store->letters($campaign->id);
        $answeredTo = [];

        foreach ($letters as $answer) {
            if ($answer->author === $campaign->gameMaster && null !== $answer->inReplyTo) {
                $answeredTo[$answer->inReplyTo] = [...$answeredTo[$answer->inReplyTo] ?? [], ...$answer->recipients];
            }
        }

        return array_filter($letters, static fn (Letter $letter): bool => [] !== $letter->npcRecipients
            && $letter->author !== $campaign->gameMaster
            && !$letter->leftUnanswered
            && $letter->isDeliveredOn($campaign->today)
            && !\in_array($letter->author, $answeredTo[$letter->id] ?? [], true));
    }

    private function viewOf(Campaign $campaign, Letter $letter, string $member): LetterView
    {
        $gameMaster = $member === $campaign->gameMaster;
        // The game master reads its own letters as it reads all others: as they truly stand.
        $writer = $member === $letter->author && !$gameMaster;
        $recipient = $letter->reaches($member, $campaign->today);
        $interception = $letter->interception;
        $interceptor = $interception instanceof Interception && $interception->opened && $interception->by === $member;

        if (!$gameMaster && !$writer && !$recipient && !$interceptor) {
            // The refusal of a letter that does not exist: it never tells the member a letter is there.
            throw LetterNotFound::withId($letter->id);
        }

        $enciphered = null !== $letter->cipherText && !$gameMaster && !$writer && !\in_array($member, $letter->solvedBy, true);

        return new LetterView(
            $letter->id,
            $letter->campaign,
            $letter->signature,
            $letter->character,
            $letter->recipients,
            $letter->npcRecipients,
            $letter->subject,
            $enciphered ? $letter->cipherText : $letter->body,
            $letter->cipher,
            $enciphered,
            $letter->sealed,
            !$writer && $letter->isSealBroken(),
            $letter->writtenOn,
            $writer ? $letter->expectedOn : $letter->arrivesOn,
            $letter->inReplyTo,
            $writer || $interceptor || \in_array($member, $letter->readBy, true),
        );
    }

    /**
     * The letter and its campaign for its game master. Anyone else gets the refusal of a letter that does not exist,
     * which never tells them a letter is there, nor its campaign.
     *
     * @return array{Letter, Campaign}
     */
    private function handledBy(string $id, string $by): array
    {
        $kept = $this->letter($id);
        $campaign = $this->campaign($kept->campaign);

        if ($by !== $campaign->gameMaster) {
            throw LetterNotFound::withId($id);
        }

        return [$kept, $campaign];
    }

    /**
     * @return array{Letter, Campaign}
     */
    private function onItsWay(string $letter, string $by): array
    {
        [$kept, $campaign] = $this->handledBy($letter, $by);

        if (!$kept->isInTransitOn($campaign->today)) {
            throw MailConflict::because(\sprintf('The letter "%s" is no longer on its way.', $letter));
        }

        return [$kept, $campaign];
    }

    private function sendOn(Letter $letter, Campaign $campaign, int $arrivesOn): Letter
    {
        Guard::range($arrivesOn, $campaign->today, $campaign->today + Campaign::MAX_DELIVERY_DAYS, 'The day a letter arrives');
        $sent = $letter->sentOn($arrivesOn);
        $this->store->saveLetter($sent);

        return $sent;
    }

    private function gameMaster(string $campaign, string $member): Campaign
    {
        $kept = $this->campaign($campaign);

        if ($member !== $kept->gameMaster) {
            throw NotAllowed::because(\sprintf('Only the game master of "%s" does this.', $campaign));
        }

        return $kept;
    }

    private function findCorrespondent(string $campaign, string $member): ?Correspondent
    {
        foreach ($this->store->correspondents($campaign) as $correspondent) {
            if ($correspondent->member === $member) {
                return $correspondent;
            }
        }

        return null;
    }

    private function correspondent(string $campaign, string $member): Correspondent
    {
        return $this->findCorrespondent($campaign, $member)
            ?? throw MailConflict::because(\sprintf('"%s" is not a correspondent of the campaign "%s".', $member, $campaign));
    }

    /** The letters and digits of a text, in lower case: what a solution must match. */
    private function solution(string $text): string
    {
        return mb_strtolower((string) preg_replace('/[^\p{L}\p{N}]+/u', '', $text));
    }
}
