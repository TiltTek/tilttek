<?php

declare(strict_types=1);

namespace Tilttek\CharacterRetirement;

use DateTimeImmutable;
use Tilttek\CharacterRetirement\Contract\EndingObserverInterface;
use Tilttek\CharacterRetirement\Contract\EndingStoreInterface;
use Tilttek\CharacterRetirement\Event\CharacterEnded;
use Tilttek\CharacterRetirement\Event\CharacterReturned;
use Tilttek\CharacterRetirement\Event\EndingChanged;
use Tilttek\CharacterRetirement\Event\EndingEventInterface;
use Tilttek\CharacterRetirement\Event\EndingRemoved;
use Tilttek\CharacterRetirement\Exception\EndingConflict;
use Tilttek\CharacterRetirement\Exception\EndingNotFound;
use Tilttek\CharacterRetirement\Exception\EndingRefused;
use Tilttek\CharacterRetirement\Exception\InvalidEnding;
use Tilttek\CharacterRetirement\Internal\Identifier;
use Tilttek\CharacterSheet\CharacterSheets;
use Tilttek\CharacterSheet\Exception\InvalidFormula;
use Tilttek\CharacterSheet\Exception\SheetNotFound;

/**
 * The ends of characters' stories: a character retired, dead or lost in a campaign, its sheet frozen as it stood, its
 * cause and the epitaph its owner writes, shared with the campaign or the public when its owner chooses, listed in the
 * memorial of the campaign, and brought back when the story allows it.
 *
 * Each change reads the ending, checks it, keeps it at the next version and tells the observer once; a change that
 * changes nothing keeps and tells nothing. Who may end a character, write its epitaph or bring it back — its owner, the
 * game master of the campaign — is the application's to check before calling. Nothing here rewards an ending: a tool
 * of play gives nothing for a character's death. The service keeps no state between calls.
 */
final readonly class CharacterEndings
{
    /** The most endings a campaign keeps, open or not. */
    public const int MAX_ENDINGS_PER_CAMPAIGN = 5_000;

    /** The most endings of one sheet: a character that comes back and ends again. */
    public const int MAX_ENDINGS_PER_SHEET = 50;

    /** The most endings of one page of a memorial. */
    public const int MAX_PAGE = 200;

    public function __construct(
        private EndingStoreInterface $store,
        private CharacterSheets $sheets,
        private ?EndingObserverInterface $observer = null,
    ) {
    }

    /**
     * Ends the story of the character of the sheet in a campaign it joined: freezes the sheet as it stands, computed
     * by its rules, with the fields the campaign keeps on it. The ending is private to its owner and the game master.
     *
     * @throws InvalidEnding  when a value is out of its shape
     * @throws SheetNotFound  when no sheet has the identifier, or no rules are known for its system
     * @throws InvalidFormula when a formula of its rules cannot be computed
     * @throws EndingRefused  when the sheet did not join the campaign, its character already ended and has not come
     *                        back, the sheet has 50 endings, or the campaign 5 000
     * @throws EndingConflict when an ending has the identifier, or another request ended the character
     */
    public function end(
        string $id,
        string $sheet,
        string $campaign,
        Fate $fate,
        DateTimeImmutable $at,
        ?string $cause = null,
        ?string $session = null,
    ): Ending {
        Identifier::check($id, 'an ending');
        Identifier::check($campaign, 'a campaign');
        $character = $this->sheets->get(Identifier::check($sheet, 'a sheet'));

        if (!$character->joined($campaign)) {
            throw EndingRefused::because(\sprintf('The sheet %s did not join the campaign %s.', $sheet, $campaign));
        }

        $endings = $this->store->endingsOf($sheet);
        foreach ($endings as $ending) {
            if ($ending->isOpen()) {
                // The open ending may belong to a campaign the caller has no part in: never name it.
                throw EndingRefused::because(\sprintf('The character of the sheet %s already ended and has not come back.', $sheet));
            }
        }

        if (\count($endings) >= self::MAX_ENDINGS_PER_SHEET) {
            throw EndingRefused::because(\sprintf('A sheet ends %d times at most.', self::MAX_ENDINGS_PER_SHEET));
        }

        if ($this->store->countIn($campaign) >= self::MAX_ENDINGS_PER_CAMPAIGN) {
            throw EndingRefused::because(\sprintf('A campaign keeps %d endings at most.', self::MAX_ENDINGS_PER_CAMPAIGN));
        }

        $frozen = FrozenSheet::of($character, $this->sheets->compute($sheet), $campaign);
        $kept = $this->store->save(new Ending($id, $sheet, $character->owner, $campaign, $fate, $at, $frozen, $cause, session: $session));
        $this->tell(new CharacterEnded($id, $sheet, $campaign, $fate));

        return $kept;
    }

    /**
     * @throws EndingNotFound when no ending has the identifier
     */
    public function get(string $id): Ending
    {
        return $this->store->ending($id) ?? throw EndingNotFound::ending($id);
    }

    /**
     * The open ending of the sheet, or null when its character's story goes on: an application refuses the changes it
     * would not make to a character no longer in play.
     */
    public function current(string $sheet): ?Ending
    {
        foreach ($this->store->endingsOf($sheet) as $ending) {
            if ($ending->isOpen()) {
                return $ending;
            }
        }

        return null;
    }

    /**
     * Every ending of the sheet, open or not, by the date it ended, the earliest first.
     *
     * @return list<Ending>
     */
    public function history(string $sheet): array
    {
        $endings = $this->store->endingsOf($sheet);
        usort($endings, static fn (Ending $one, Ending $other): int => $one->at <=> $other->at);

        return $endings;
    }

    /**
     * Sets what ended the character, or erases it when null.
     *
     * @throws EndingNotFound
     * @throws InvalidEnding  when the cause is out of its shape
     * @throws EndingConflict when another request changed the ending
     */
    public function setCause(string $id, ?string $cause): Ending
    {
        $ending = $this->get($id);

        return $this->keep($ending, $ending->withCause($cause), Change::Cause);
    }

    /**
     * Sets the epitaph its owner wrote, or erases it when null.
     *
     * @throws EndingNotFound
     * @throws InvalidEnding  when the epitaph is out of its shape
     * @throws EndingConflict when another request changed the ending
     */
    public function writeEpitaph(string $id, ?string $epitaph): Ending
    {
        $ending = $this->get($id);

        return $this->keep($ending, $ending->withEpitaph($epitaph), Change::Epitaph);
    }

    /**
     * Shares the ending with the campaign or the public, or keeps it private again.
     *
     * @throws EndingNotFound
     * @throws EndingConflict when another request changed the ending
     */
    public function share(string $id, Visibility $visibility): Ending
    {
        $ending = $this->get($id);

        return $this->keep($ending, $ending->withVisibility($visibility), Change::Visibility);
    }

    /**
     * Brings the character back — raised, out of retirement, found —: the ending leaves the memorial and stays in the
     * history of the sheet, and the character goes on from its sheet.
     *
     * @throws EndingNotFound
     * @throws EndingRefused  when the character already came back, or the return comes before the end
     * @throws EndingConflict when another request changed the ending
     */
    public function bringBack(string $id, DateTimeImmutable $at): Ending
    {
        $ending = $this->get($id);

        if (!$ending->isOpen()) {
            throw EndingRefused::because(\sprintf('The character of the ending %s already came back.', $id));
        }

        if ($at < $ending->at) {
            throw EndingRefused::because(\sprintf('The character of the ending %s cannot come back before it ended.', $id));
        }

        $kept = $this->store->save($ending->withReturn($at));
        $this->tell(new CharacterReturned($id, $ending->sheet));

        return $kept;
    }

    /**
     * Erases the ending, with its frozen sheet, its cause and its epitaph.
     *
     * @throws EndingNotFound
     * @throws EndingConflict when another request changed the ending
     */
    public function remove(string $id): void
    {
        $this->erase($this->get($id));
    }

    /**
     * Erases every ending of the sheet — once the sheet itself is erased —, and says how many there were.
     *
     * @throws EndingConflict when another request changed one of them; those erased before it stay erased
     */
    public function forgetSheet(string $sheet): int
    {
        return $this->eraseAll($this->store->endingsOf($sheet));
    }

    /**
     * Erases every ending of the sheets the member keeps, in every campaign — once the member is erased —, and says how
     * many there were.
     *
     * @throws EndingConflict when another request changed one of them; those erased before it stay erased
     */
    public function forgetOwner(string $owner): int
    {
        return $this->eraseAll($this->store->endingsOwnedBy($owner));
    }

    /**
     * A page of the memorial of the campaign: the open endings the viewer reads, by the date they ended, the latest
     * first, those of the same date in the order they were kept.
     *
     * @return list<Ending>
     *
     * @throws InvalidEnding when the limit is not 1 to 200, or the offset negative
     */
    public function memorial(string $campaign, Viewer $viewer, int $limit = 50, int $offset = 0): array
    {
        if ($limit < 1 || $limit > self::MAX_PAGE) {
            throw InvalidEnding::because(\sprintf('A page of a memorial holds 1 to %d endings.', self::MAX_PAGE));
        }

        if ($offset < 0) {
            throw InvalidEnding::because('The offset of a page of a memorial is 0 or more.');
        }

        $endings = $this->visible($campaign, $viewer);
        usort($endings, static fn (Ending $one, Ending $other): int => $other->at <=> $one->at);

        return \array_slice($endings, $offset, $limit);
    }

    /**
     * How many endings of the memorial of the campaign the viewer reads.
     */
    public function countMemorial(string $campaign, Viewer $viewer): int
    {
        return \count($this->visible($campaign, $viewer));
    }

    /**
     * @return array<int, Ending>
     */
    private function visible(string $campaign, Viewer $viewer): array
    {
        return array_filter($this->store->openIn($campaign), $viewer->sees(...));
    }

    /**
     * @param list<Ending> $endings
     *
     * @throws EndingConflict
     */
    private function eraseAll(array $endings): int
    {
        foreach ($endings as $ending) {
            $this->erase($ending);
        }

        return \count($endings);
    }

    /**
     * @throws EndingConflict
     */
    private function erase(Ending $ending): void
    {
        $this->store->delete($ending);
        $this->tell(new EndingRemoved($ending->id, $ending->sheet));
    }

    /**
     * @throws EndingConflict
     */
    private function keep(Ending $ending, Ending $changed, Change $change): Ending
    {
        if ($changed->cause === $ending->cause && $changed->epitaph === $ending->epitaph && $changed->visibility === $ending->visibility) {
            return $ending;
        }

        $kept = $this->store->save($changed);
        $this->tell(new EndingChanged($ending->id, $ending->sheet, $change));

        return $kept;
    }

    private function tell(EndingEventInterface $event): void
    {
        $this->observer?->notify($event);
    }
}
