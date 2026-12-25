<?php

declare(strict_types=1);

namespace Tilttek\WestMarches;

use DateTimeImmutable;
use Tilttek\WestMarches\Contract\WestMarchesStoreInterface;
use Tilttek\WestMarches\Exception\CharacterNotFound;
use Tilttek\WestMarches\Exception\InvalidWestMarches;
use Tilttek\WestMarches\Exception\MarchesConflict;
use Tilttek\WestMarches\Exception\NotAGameMaster;
use Tilttek\WestMarches\Exception\OutingNotFound;
use Tilttek\WestMarches\Exception\RegionNotFound;
use Tilttek\WestMarches\Internal\Guard;

/**
 * An open campaign in the manner of the West Marches: players put outings on a board, any game master of the group
 * takes one, the party changes from one outing to the next, and every outing ends with a report that updates the roster
 * and uncovers the shared map.
 *
 * Every change of a character, an outing, a region or a report is refused with a MarchesConflict when another writer
 * saved it since it was read.
 */
final readonly class WestMarches
{
    public const int MAX_GAME_MASTERS = 50;

    public const int MAX_CHARACTERS = 2_000;

    public const int MAX_REGIONS = 2_000;

    public const int MAX_OUTINGS = 10_000;

    /** Outings proposed or scheduled at once: a board longer than this is no longer read. */
    public const int MAX_OPEN_OUTINGS = 200;

    /**
     * @param int|null $maxScheduledPerGameMaster how many outings one game master may hold scheduled at once, so that the
     *                                            load spreads over the group; null for no limit
     *
     * @throws InvalidWestMarches when the limit is below 1
     */
    public function __construct(
        private WestMarchesStoreInterface $store,
        private ?int $maxScheduledPerGameMaster = null,
    ) {
        if (null !== $maxScheduledPerGameMaster) {
            Guard::range($maxScheduledPerGameMaster, 1, \PHP_INT_MAX, 'The outings a game master holds at once');
        }
    }

    /**
     * Adds a member to the group of game masters, or brings back one who stepped back.
     *
     * @throws MarchesConflict    when the member is already an active game master
     * @throws InvalidWestMarches when the campaign already has its 50 game masters
     */
    public function addGameMaster(string $campaign, string $member): GameMaster
    {
        $known = $this->findGameMaster($campaign, $member);

        if (true === $known?->active) {
            throw MarchesConflict::because(\sprintf('"%s" is already a game master of the campaign.', $member));
        }

        if (!$known instanceof GameMaster && \count($this->store->gameMasters($campaign)) >= self::MAX_GAME_MASTERS) {
            throw InvalidWestMarches::because(\sprintf('A campaign has %d game masters at most.', self::MAX_GAME_MASTERS));
        }

        $gameMaster = new GameMaster($campaign, $member);
        $this->store->saveGameMaster($gameMaster);

        return $gameMaster;
    }

    /**
     * Lets a game master step back. The group keeps at least one, and a game master hands over the outings they hold
     * before leaving.
     *
     * @throws NotAGameMaster  when the member is not an active game master of the campaign
     * @throws MarchesConflict when they are the last one, or still hold a scheduled outing
     */
    public function retireGameMaster(string $campaign, string $member): GameMaster
    {
        $this->gameMaster($campaign, $member);

        if (1 === $this->activeGameMasters($campaign)) {
            throw MarchesConflict::because('The group keeps at least one active game master.');
        }

        if ($this->scheduledBy($campaign, $member) > 0) {
            throw MarchesConflict::because(\sprintf('"%s" hands over the outings they hold before stepping back.', $member));
        }

        $retired = new GameMaster($campaign, $member, false);
        $this->store->saveGameMaster($retired);

        return $retired;
    }

    /**
     * @return list<GameMaster> active or not, in the order they joined
     */
    public function gameMasters(string $campaign): array
    {
        return $this->store->gameMasters($campaign);
    }

    /**
     * How much each game master carries, in the order they joined.
     *
     * @return list<GameMasterLoad>
     */
    public function load(string $campaign): array
    {
        $scheduled = [];
        $played = [];

        foreach ($this->store->outings($campaign) as $outing) {
            $member = $outing->gameMaster;

            if (null === $member) {
                continue;
            }

            if (OutingStatus::Scheduled === $outing->status) {
                $scheduled[$member] = ($scheduled[$member] ?? 0) + 1;
            } elseif (OutingStatus::Played === $outing->status) {
                $played[$member] = ($played[$member] ?? 0) + 1;
            }
        }

        return array_map(
            static fn (GameMaster $gameMaster): GameMasterLoad => new GameMasterLoad($gameMaster->member, $gameMaster->active, $scheduled[$gameMaster->member] ?? 0, $played[$gameMaster->member] ?? 0),
            $this->store->gameMasters($campaign),
        );
    }

    /**
     * The gold and the levels each game master has given in their reports, in the order they joined.
     *
     * @return list<GameMasterRewards>
     */
    public function rewards(string $campaign): array
    {
        $outings = [];
        $characters = [];
        $gold = [];
        $levels = [];

        foreach ($this->store->reports($campaign) as $report) {
            $member = $report->gameMaster;
            $outings[$member] = ($outings[$member] ?? 0) + 1;

            foreach ($report->outcomes as $outcome) {
                $characters[$member] = ($characters[$member] ?? 0) + 1;
                $gold[$member] = ($gold[$member] ?? 0) + max(0, $outcome->gold);
                $levels[$member] = ($levels[$member] ?? 0) + $outcome->levels;
            }
        }

        return array_map(
            static fn (GameMaster $gameMaster): GameMasterRewards => new GameMasterRewards(
                $gameMaster->member,
                $gameMaster->active,
                $outings[$gameMaster->member] ?? 0,
                $characters[$gameMaster->member] ?? 0,
                $gold[$gameMaster->member] ?? 0,
                $levels[$gameMaster->member] ?? 0,
            ),
            $this->store->gameMasters($campaign),
        );
    }

    /**
     * Adds a character to the roster, active.
     *
     * @throws MarchesConflict    when a character already has the identifier
     * @throws InvalidWestMarches when the character is not new, or the roster already has its 2,000 characters
     */
    public function addCharacter(Character $character): Character
    {
        if (0 !== $character->revision || !$character->isActive()) {
            throw InvalidWestMarches::because('A character joins the roster active, never saved before.');
        }

        if ($this->store->character($character->id) instanceof Character) {
            throw MarchesConflict::because(\sprintf('A character "%s" already exists.', $character->id));
        }

        if (\count($this->store->characters($character->campaign)) >= self::MAX_CHARACTERS) {
            throw InvalidWestMarches::because(\sprintf('A roster holds %d characters at most.', self::MAX_CHARACTERS));
        }

        $kept = new Character($character->id, $character->campaign, $character->player, $character->name, $character->level, $character->gold, revision: 1);
        $this->store->saveCharacter($kept);

        return $kept;
    }

    /**
     * @throws CharacterNotFound when no character has the identifier
     */
    public function character(string $id): Character
    {
        return $this->store->character($id) ?? throw CharacterNotFound::withId($id);
    }

    /**
     * The roster of the campaign, as each character stands after its last outing, in the order they joined.
     *
     * @return list<Character>
     */
    public function roster(string $campaign): array
    {
        return $this->store->characters($campaign);
    }

    /**
     * Corrects the name of a character, whatever its status.
     *
     * @param int $revision the revision of the character the game master read
     *
     * @throws CharacterNotFound  when no character has the identifier
     * @throws NotAGameMaster     when the member is not an active game master of the campaign
     * @throws MarchesConflict    when the character has changed since it was read
     * @throws InvalidWestMarches when the name is out of its shape
     */
    public function correctCharacter(string $id, string $by, int $revision, string $name): Character
    {
        $character = $this->character($id);
        $this->mayCorrect($character->campaign, $by, $id, $revision, $character->revision);
        $corrected = $character->withName($name);
        $this->store->saveCharacter($corrected);

        return $corrected;
    }

    /**
     * Retires a character, for good: its player stops playing it. A character out on an outing withdraws first,
     * and one on a waiting list leaves it.
     *
     * @throws CharacterNotFound when no character has the identifier
     * @throws MarchesConflict   when the character is dead or retired, or in the party or on the waiting list of an open
     *                           outing
     */
    public function retireCharacter(string $id): Character
    {
        $character = $this->uncommitted($id);
        $retired = $character->retired();
        $this->store->saveCharacter($retired);

        return $retired;
    }

    /**
     * Hands a character to another player, when its player leaves the campaign; the parties of its past outings keep
     * who played it then.
     *
     * @throws NotAGameMaster    when the member is not an active game master of the campaign
     * @throws CharacterNotFound when no character has the identifier
     * @throws MarchesConflict   when the character is dead or retired, in the party or on the waiting list of an open
     *                           outing, or already the player's
     */
    public function transferCharacter(string $id, string $player, string $by): Character
    {
        $character = $this->uncommitted($id);
        $this->gameMaster($character->campaign, $by);

        if ($character->player === $player) {
            throw MarchesConflict::because(\sprintf('The character "%s" is already played by "%s".', $id, $player));
        }

        $transferred = $character->withPlayer($player);
        $this->store->saveCharacter($transferred);

        return $transferred;
    }

    /**
     * Adds a region to the map the game masters prepare; the players see it once an outing finds it.
     *
     * @throws MarchesConflict    when a region already has the identifier
     * @throws InvalidWestMarches when the region is not new, or the map already has its 2,000 regions
     */
    public function addRegion(Region $region): Region
    {
        if (0 !== $region->revision) {
            throw InvalidWestMarches::because('A region joins the map never saved before.');
        }

        if ($this->store->region($region->id) instanceof Region) {
            throw MarchesConflict::because(\sprintf('A region "%s" already exists.', $region->id));
        }

        if (\count($this->store->regions($region->campaign)) >= self::MAX_REGIONS) {
            throw InvalidWestMarches::because(\sprintf('A map holds %d regions at most.', self::MAX_REGIONS));
        }

        $kept = new Region($region->id, $region->campaign, $region->name, $region->description, $region->secret, 1);
        $this->store->saveRegion($kept);

        return $kept;
    }

    /**
     * Corrects the texts of a region, found or not; a text left null stays as it is.
     *
     * @param int $revision the revision of the region the game master read
     *
     * @throws RegionNotFound     when no region has the identifier
     * @throws NotAGameMaster     when the member is not an active game master of the campaign
     * @throws MarchesConflict    when the region has changed since it was read
     * @throws InvalidWestMarches when a text is out of its shape
     */
    public function correctRegion(string $id, string $by, int $revision, ?string $name = null, ?string $description = null, ?string $secret = null): Region
    {
        $region = $this->region($id);
        $this->mayCorrect($region->campaign, $by, $id, $revision, $region->revision);
        $corrected = $region->corrected($name, $description, $secret);
        $this->store->saveRegion($corrected);

        return $corrected;
    }

    /**
     * @throws RegionNotFound when no region has the identifier
     */
    public function region(string $id): Region
    {
        return $this->store->region($id) ?? throw RegionNotFound::withId($id);
    }

    /**
     * The shared map. The game masters read every region with its secret; the players read the regions found, without
     * their secret.
     *
     * @return list<MapRegion> in the order the regions were added
     */
    public function map(string $campaign, Perspective $perspective): array
    {
        /** @var array<string, array{string, DateTimeImmutable}> $found */
        $found = [];

        foreach ($this->played($campaign) as [$outing, $report]) {
            foreach ($report->discovered as $region) {
                $found[$region] ??= [$outing->id, $report->playedAt];
            }
        }

        $master = Perspective::GameMaster === $perspective;
        $map = [];

        foreach ($this->store->regions($campaign) as $region) {
            $discovery = $found[$region->id] ?? null;

            if ($master || null !== $discovery) {
                $map[] = new MapRegion($region->id, $region->name, $region->description, $master ? $region->secret : null, $discovery[0] ?? null, $discovery[1] ?? null);
            }
        }

        return $map;
    }

    /**
     * Puts an outing on the board, proposed, with an empty party.
     *
     * @throws MarchesConflict    when an outing already has the identifier
     * @throws InvalidWestMarches when the outing is not a new proposal, or the board is full
     */
    public function propose(Outing $outing): Outing
    {
        if (0 !== $outing->revision || OutingStatus::Proposed !== $outing->status || null !== $outing->gameMaster || [] !== $outing->party || [] !== $outing->waiting) {
            throw InvalidWestMarches::because('An outing goes on the board proposed, never saved before, without a game master, a party nor a waiting list.');
        }

        if ($this->store->outing($outing->id) instanceof Outing) {
            throw MarchesConflict::because(\sprintf('An outing "%s" already exists.', $outing->id));
        }

        $outings = $this->store->outings($outing->campaign);

        if (\count($outings) >= self::MAX_OUTINGS) {
            throw InvalidWestMarches::because(\sprintf('A campaign holds %d outings at most.', self::MAX_OUTINGS));
        }

        if (\count(array_filter($outings, static fn (Outing $known): bool => $known->status->isOpen())) >= self::MAX_OPEN_OUTINGS) {
            throw InvalidWestMarches::because(\sprintf('A board holds %d open outings at most.', self::MAX_OPEN_OUTINGS));
        }

        $kept = new Outing($outing->id, $outing->campaign, $outing->proposedBy, $outing->title, $outing->proposedAt, $outing->goal, $outing->minPlayers, $outing->maxPlayers, $outing->minLevel, $outing->maxLevel, revision: 1);
        $this->store->saveOuting($kept);

        return $kept;
    }

    /**
     * @throws OutingNotFound when no outing has the identifier
     */
    public function outing(string $id): Outing
    {
        return $this->store->outing($id) ?? throw OutingNotFound::withId($id);
    }

    /**
     * Corrects the texts of an outing, open, played or cancelled; a text left null stays as it is.
     *
     * @param int $revision the revision of the outing the game master read
     *
     * @throws OutingNotFound     when no outing has the identifier
     * @throws NotAGameMaster     when the member is not an active game master of the campaign
     * @throws MarchesConflict    when the outing has changed since it was read
     * @throws InvalidWestMarches when a text is out of its shape
     */
    public function correctOuting(string $id, string $by, int $revision, ?string $title = null, ?string $goal = null): Outing
    {
        $outing = $this->outing($id);
        $this->mayCorrect($outing->campaign, $by, $id, $revision, $outing->revision);
        $corrected = $outing->corrected($title, $goal);
        $this->store->saveOuting($corrected);

        return $corrected;
    }

    /**
     * The open outings: the scheduled ones by date, then the proposed ones waiting for a game master, oldest first.
     *
     * @return list<Outing>
     */
    public function board(string $campaign): array
    {
        $open = $this->store->openOutings($campaign);
        $scheduled = array_filter($open, static fn (Outing $outing): bool => OutingStatus::Scheduled === $outing->status);
        $proposed = array_filter($open, static fn (Outing $outing): bool => OutingStatus::Proposed === $outing->status);
        usort($scheduled, static fn (Outing $a, Outing $b): int => $a->date() <=> $b->date());
        usort($proposed, static fn (Outing $a, Outing $b): int => $a->proposedAt <=> $b->proposedAt);

        return [...$scheduled, ...$proposed];
    }

    /**
     * Signs a character up for an open outing. A character is out on one outing at a time, a player brings one
     * character, and the game master of the outing plays none. While others wait for a seat, a game master fills it with
     * admit().
     *
     * @throws OutingNotFound    when no outing has the identifier
     * @throws CharacterNotFound when no character has the identifier
     * @throws MarchesConflict   when the outing is closed or full or has a waiting list, the character is of another
     *                           campaign, not active or out on another outing, its player is already in the party, waiting
     *                           or running the outing, or the outing or the character has changed since it was read
     */
    public function signUp(string $outing, string $character, DateTimeImmutable $at): Outing
    {
        $found = $this->open($outing);
        $member = $this->free($character);

        if ($found->isFull()) {
            throw MarchesConflict::because(\sprintf('The party of the outing "%s" is full.', $outing));
        }

        $this->joinable($found, $member);

        if ([] !== $found->waiting) {
            throw MarchesConflict::because(\sprintf('Others wait for a seat in the outing "%s": join its waiting list.', $outing));
        }

        $joined = $found->withSignup(new Signup($character, $member->player, $at));
        $this->store->saveSignup($joined, $member->signedUp());

        return $joined;
    }

    /**
     * Puts a character on the waiting list of an open outing whose party is full, or where others wait already. It may
     * wait for several outings, and play in another meanwhile.
     *
     * @throws OutingNotFound    when no outing has the identifier
     * @throws CharacterNotFound when no character has the identifier
     * @throws MarchesConflict   when the outing is closed, has a seat free for all or 50 characters waiting, the character
     *                           is of another campaign or not active, its player is already in the party, waiting or
     *                           running the outing, or the outing or the character has changed since it was read
     */
    public function joinWaitingList(string $outing, string $character, DateTimeImmutable $at): Outing
    {
        $found = $this->open($outing);
        $member = $this->active($character);
        $this->joinable($found, $member);

        if (!$found->isFull() && [] === $found->waiting) {
            throw MarchesConflict::because(\sprintf('The outing "%s" has a free seat: sign up for it.', $outing));
        }

        if (\count($found->waiting) >= Outing::MAX_WAITING) {
            throw MarchesConflict::because(\sprintf('The waiting list of the outing "%s" is full.', $outing));
        }

        $waiting = $found->withWaiting(new Signup($character, $member->player, $at));
        $this->store->saveSignup($waiting, $member->signedUp());

        return $waiting;
    }

    /**
     * Takes a character off the waiting list of an open outing.
     *
     * @throws OutingNotFound  when no outing has the identifier
     * @throws MarchesConflict when the outing is closed, the character is not on its waiting list, or the outing has
     *                         changed since it was read
     */
    public function leaveWaitingList(string $outing, string $character): Outing
    {
        $found = $this->open($outing);
        $this->waits($found, $character);
        $left = $found->withoutWaiting($character);
        $this->store->saveOuting($left);

        return $left;
    }

    /**
     * Who waits for a seat, first come first, with the last outing of each player, for the game master to choose.
     *
     * @return list<WaitingCharacter>
     *
     * @throws OutingNotFound    when no outing has the identifier
     * @throws CharacterNotFound when the store no longer has a character of the list
     */
    public function waitingList(string $outing): array
    {
        $found = $this->outing($outing);

        if ([] === $found->waiting) {
            return [];
        }

        $lastPlayed = [];

        foreach ($this->played($found->campaign) as [$played, $report]) {
            foreach ($played->players() as $player) {
                $lastPlayed[$player] = $report->playedAt;
            }
        }

        $out = [];

        foreach ($this->store->openOutings($found->campaign) as $open) {
            $out = [...$out, ...$open->characters()];
        }

        return array_map(function (Signup $signup) use ($lastPlayed, $out): WaitingCharacter {
            $character = $this->character($signup->character);

            return new WaitingCharacter($character, $signup->at, $lastPlayed[$signup->player] ?? null, $character->isActive() && !\in_array($character->id, $out, true));
        }, $found->waiting);
    }

    /**
     * Gives a free seat to a character of the waiting list, whatever its place: the game master of the outing chooses,
     * or any active one of the group while nobody has taken it.
     *
     * @throws OutingNotFound    when no outing has the identifier
     * @throws CharacterNotFound when no character has the identifier
     * @throws NotAGameMaster    when the member may not choose
     * @throws MarchesConflict   when the outing is closed or full, the character is not on its waiting list, not active or
     *                           out on another outing, or the outing or the character has changed since it was read
     */
    public function admit(string $outing, string $character, string $by, DateTimeImmutable $at): Outing
    {
        $found = $this->open($outing);

        if (null === $found->gameMaster) {
            $this->gameMaster($found->campaign, $by);
        } elseif ($by !== $found->gameMaster) {
            throw NotAGameMaster::because(\sprintf('Only "%s", who runs the outing "%s", admits a character from its waiting list.', $found->gameMaster, $outing));
        }

        $this->waits($found, $character);

        if ($found->isFull()) {
            throw MarchesConflict::because(\sprintf('The party of the outing "%s" is full.', $outing));
        }

        $member = $this->free($character);
        $admitted = $found->withAdmitted(new Signup($character, $member->player, $at));
        $this->store->saveSignup($admitted, $member->signedUp());

        return $admitted;
    }

    /**
     * Takes a character out of the party of an open outing.
     *
     * @throws OutingNotFound  when no outing has the identifier
     * @throws MarchesConflict when the outing is closed, or the character is not in its party
     */
    public function withdraw(string $outing, string $character): Outing
    {
        $found = $this->open($outing);

        if (!\in_array($character, $found->characters(), true)) {
            throw MarchesConflict::because(\sprintf('The character "%s" is not in the party of the outing "%s".', $character, $outing));
        }

        $left = $found->without($character);
        $this->store->saveOuting($left);

        return $left;
    }

    /**
     * A game master of the group takes a proposed outing and schedules it.
     *
     * @throws OutingNotFound     when no outing has the identifier
     * @throws NotAGameMaster     when the member is not an active game master of the campaign
     * @throws MarchesConflict    when the outing is not proposed, the game master plays in its party or waits for a
     *                            seat, or holds as many outings as the limit allows
     * @throws InvalidWestMarches when the date is before the proposal
     */
    public function take(string $outing, string $gameMaster, DateTimeImmutable $at): Outing
    {
        $found = $this->outing($outing);

        if (OutingStatus::Proposed !== $found->status) {
            throw MarchesConflict::because(\sprintf('The outing "%s" is %s: only a proposed outing is taken.', $outing, $found->status->value));
        }

        return $this->schedule($found, $gameMaster, $at);
    }

    /**
     * Hands a scheduled outing to another game master of the group, on the same date or another.
     *
     * @throws OutingNotFound     when no outing has the identifier
     * @throws NotAGameMaster     when the member is not an active game master of the campaign
     * @throws MarchesConflict    when the outing is not scheduled, the game master plays in its party or waits for a
     *                            seat, or holds as many outings as the limit allows
     * @throws InvalidWestMarches when the date is before the proposal
     */
    public function handOver(string $outing, string $gameMaster, ?DateTimeImmutable $at = null): Outing
    {
        $found = $this->scheduledOuting($outing);

        return $this->schedule($found, $gameMaster, $at ?? $found->date());
    }

    /**
     * Moves a scheduled outing to another date, with the same game master.
     *
     * @throws OutingNotFound     when no outing has the identifier
     * @throws MarchesConflict    when the outing is not scheduled
     * @throws InvalidWestMarches when the date is before the proposal
     */
    public function reschedule(string $outing, DateTimeImmutable $at): Outing
    {
        $found = $this->scheduledOuting($outing);
        $moved = $found->scheduled((string) $found->gameMaster, $this->after($found, $at));
        $this->store->saveOuting($moved);

        return $moved;
    }

    /**
     * Cancels an open outing and empties its waiting list: its proposer while no game master has taken it, or any active
     * game master of the group.
     *
     * @throws OutingNotFound  when no outing has the identifier
     * @throws NotAGameMaster  when the member may not cancel it
     * @throws MarchesConflict when the outing is played or cancelled already
     */
    public function cancel(string $outing, string $by): Outing
    {
        $found = $this->open($outing);

        if (OutingStatus::Proposed !== $found->status || $found->proposedBy !== $by) {
            $this->gameMaster($found->campaign, $by);
        }

        $cancelled = $found->cancelled();
        $this->store->saveOuting($cancelled);

        return $cancelled;
    }

    /**
     * Writes the report of a scheduled outing, by the game master who ran it: the outing is played, each character of
     * the party comes back with its outcome, and the regions it found appear on the map. Nothing counts until then.
     *
     * @throws OutingNotFound     when no outing has the identifier
     * @throws NotAGameMaster     when the report is not by the game master of the outing
     * @throws MarchesConflict    when the outing is not scheduled, or the outcomes do not match its party
     * @throws RegionNotFound     when a region found does not exist
     * @throws InvalidWestMarches when the report is not new, the outing is dated before its proposal, a region belongs to
     *                            another campaign, or a character's gold or level leaves its range
     */
    public function report(OutingReport $report): Outing
    {
        if (0 !== $report->revision) {
            throw InvalidWestMarches::because('A report is written once, never saved before.');
        }

        $outing = $this->scheduledOuting($report->outing);

        if ($report->gameMaster !== $outing->gameMaster) {
            throw NotAGameMaster::because(\sprintf('Only "%s", who runs the outing "%s", writes its report.', (string) $outing->gameMaster, $outing->id));
        }

        $party = $outing->characters();
        $reported = array_map(static fn (CharacterOutcome $outcome): string => $outcome->character, $report->outcomes);
        sort($party);
        sort($reported);

        if ($party !== $reported) {
            throw MarchesConflict::because(\sprintf('The report of the outing "%s" gives one outcome per character of its party, and no other.', $outing->id));
        }

        $this->after($outing, $report->playedAt);

        foreach ($report->discovered as $id) {
            if ($this->region($id)->campaign !== $outing->campaign) {
                throw InvalidWestMarches::because(\sprintf('The region "%s" belongs to another campaign.', $id));
            }
        }

        $characters = array_map(fn (CharacterOutcome $outcome): Character => $this->character($outcome->character)->after($outcome), $report->outcomes);
        $played = $outing->played();
        $kept = new OutingReport($report->outing, $report->gameMaster, $report->playedAt, $report->summary, $report->outcomes, $report->discovered, $report->notes, 1);
        $this->store->saveReport($kept, $played, $characters);

        return $played;
    }

    /**
     * Corrects the texts of a report, by any active game master of the group; a text left null stays as it is. The gold,
     * the levels, the deaths and the regions found are already counted: they never change.
     *
     * @param int $revision the revision of the report the game master read
     *
     * @throws OutingNotFound     when no outing has the identifier
     * @throws NotAGameMaster     when the member is not an active game master of the campaign
     * @throws MarchesConflict    when the outing has no report yet, or its report has changed since it was read
     * @throws InvalidWestMarches when a text is out of its shape
     */
    public function correctReport(string $outing, string $by, int $revision, ?string $summary = null, ?string $notes = null): OutingReport
    {
        $campaign = $this->outing($outing)->campaign;
        $report = $this->store->report($outing) ?? throw MarchesConflict::because(\sprintf('The outing "%s" has no report yet.', $outing));
        $this->mayCorrect($campaign, $by, $outing, $revision, $report->revision);
        $corrected = $report->corrected($summary, $notes);
        $this->store->saveCorrectedReport($corrected);

        return $corrected;
    }

    /**
     * The report of an outing, as the perspective may read it; null until it is played.
     *
     * @throws OutingNotFound when no outing has the identifier
     */
    public function reportOf(string $outing, Perspective $perspective): ?OutingReport
    {
        $this->outing($outing);
        $report = $this->store->report($outing);

        return Perspective::Players === $perspective ? $report?->forPlayers() : $report;
    }

    /**
     * The reports of the campaign, in the order the outings were played, as the perspective may read them.
     *
     * @return list<OutingReport>
     */
    public function reports(string $campaign, Perspective $perspective): array
    {
        return array_map(
            static fn (array $pair): OutingReport => Perspective::Players === $perspective ? $pair[1]->forPlayers() : $pair[1],
            $this->played($campaign),
        );
    }

    /**
     * The outings a character has been on, played, in the order they were played; each keeps who played it then.
     *
     * @return list<Outing>
     *
     * @throws CharacterNotFound when no character has the identifier
     */
    public function outingsOf(string $character): array
    {
        $campaign = $this->character($character)->campaign;
        $outings = array_map(static fn (array $pair): Outing => $pair[0], $this->played($campaign));

        return array_values(array_filter($outings, static fn (Outing $outing): bool => \in_array($character, $outing->characters(), true)));
    }

    /**
     * The played outings with their reports, in the order played, the order kept breaking ties. The store keeps a
     * report only with its outing played.
     *
     * @return list<array{Outing, OutingReport}>
     */
    private function played(string $campaign): array
    {
        $reports = array_column($this->store->reports($campaign), null, 'outing');
        $played = [];

        foreach ($this->store->outings($campaign) as $outing) {
            $report = $reports[$outing->id] ?? null;

            if ($report instanceof OutingReport) {
                $played[] = [$outing, $report];
            }
        }

        usort($played, static fn (array $a, array $b): int => $a[1]->playedAt <=> $b[1]->playedAt);

        return $played;
    }

    private function schedule(Outing $outing, string $gameMaster, DateTimeImmutable $at): Outing
    {
        $this->gameMaster($outing->campaign, $gameMaster);

        if (\in_array($gameMaster, $outing->players(), true)) {
            throw MarchesConflict::because(\sprintf('"%s" plays in the party of the outing "%s" and cannot run it.', $gameMaster, $outing->id));
        }

        if (\in_array($gameMaster, $outing->waitingPlayers(), true)) {
            throw MarchesConflict::because(\sprintf('"%s" waits for a seat in the outing "%s" and cannot run it.', $gameMaster, $outing->id));
        }

        $holding = $gameMaster === $outing->gameMaster ? 1 : 0;

        if (null !== $this->maxScheduledPerGameMaster && $this->scheduledBy($outing->campaign, $gameMaster) - $holding >= $this->maxScheduledPerGameMaster) {
            throw MarchesConflict::because(\sprintf('"%s" already holds %d scheduled outings: another game master of the group takes this one.', $gameMaster, $this->maxScheduledPerGameMaster));
        }

        $scheduled = $outing->scheduled($gameMaster, $this->after($outing, $at));
        $this->store->saveOuting($scheduled);

        return $scheduled;
    }

    private function after(Outing $outing, DateTimeImmutable $at): DateTimeImmutable
    {
        if ($at < $outing->proposedAt) {
            throw InvalidWestMarches::because(\sprintf('The outing "%s" is played at or after it was proposed.', $outing->id));
        }

        return $at;
    }

    private function open(string $outing): Outing
    {
        $found = $this->outing($outing);

        if (!$found->status->isOpen()) {
            throw MarchesConflict::because(\sprintf('The outing "%s" is %s.', $outing, $found->status->value));
        }

        return $found;
    }

    private function scheduledOuting(string $outing): Outing
    {
        $found = $this->outing($outing);

        if (OutingStatus::Scheduled !== $found->status) {
            throw MarchesConflict::because(\sprintf('The outing "%s" is %s: only a scheduled outing is handed over, moved or reported.', $outing, $found->status->value));
        }

        return $found;
    }

    /** The character may join the party or its waiting list: same campaign, one per player, not the game master's. */
    private function joinable(Outing $outing, Character $character): void
    {
        if ($character->campaign !== $outing->campaign) {
            throw MarchesConflict::because(\sprintf('The character "%s" belongs to another campaign.', $character->id));
        }

        if (\in_array($character->player, $outing->players(), true)) {
            throw MarchesConflict::because(\sprintf('"%s" already has a character in the party.', $character->player));
        }

        if (\in_array($character->player, $outing->waitingPlayers(), true)) {
            throw MarchesConflict::because(\sprintf('"%s" already has a character on the waiting list.', $character->player));
        }

        if ($character->player === $outing->gameMaster) {
            throw MarchesConflict::because(\sprintf('"%s" runs the outing and plays no character in it.', $character->player));
        }
    }

    /**
     * Compares the revision on the page with the one kept: the store alone would only see a change made since the service
     * read the record again.
     */
    private function mayCorrect(string $campaign, string $by, string $id, int $read, int $kept): void
    {
        $this->gameMaster($campaign, $by);

        if ($read !== $kept) {
            throw MarchesConflict::because(\sprintf('"%s" has changed since it was read: reload it and try again.', $id));
        }
    }

    private function waits(Outing $outing, string $character): void
    {
        if (!\in_array($character, $outing->waitingCharacters(), true)) {
            throw MarchesConflict::because(\sprintf('The character "%s" is not on the waiting list of the outing "%s".', $character, $outing->id));
        }
    }

    private function active(string $id): Character
    {
        $character = $this->character($id);

        if (!$character->isActive()) {
            throw MarchesConflict::because(\sprintf('The character "%s" is %s.', $id, $character->status->value));
        }

        return $character;
    }

    /** A free character that waits for no seat either: it may retire or change hands. */
    private function uncommitted(string $id): Character
    {
        $character = $this->free($id);

        foreach ($this->store->openOutings($character->campaign) as $outing) {
            if (\in_array($id, $outing->waitingCharacters(), true)) {
                throw MarchesConflict::because(\sprintf('The character "%s" is on the waiting list of the outing "%s".', $id, $outing->id));
            }
        }

        return $character;
    }

    /** An active character in the party of no open outing: free to join one. */
    private function free(string $id): Character
    {
        $character = $this->active($id);

        foreach ($this->store->openOutings($character->campaign) as $outing) {
            if (\in_array($id, $outing->characters(), true)) {
                throw MarchesConflict::because(\sprintf('The character "%s" is signed up for the outing "%s".', $id, $outing->id));
            }
        }

        return $character;
    }

    private function gameMaster(string $campaign, string $member): GameMaster
    {
        $gameMaster = $this->findGameMaster($campaign, $member);

        if (!$gameMaster instanceof GameMaster || !$gameMaster->active) {
            throw NotAGameMaster::because(\sprintf('"%s" is not an active game master of the campaign.', $member));
        }

        return $gameMaster;
    }

    private function findGameMaster(string $campaign, string $member): ?GameMaster
    {
        return array_find($this->store->gameMasters($campaign), static fn (GameMaster $gameMaster): bool => $gameMaster->member === $member);
    }

    private function activeGameMasters(string $campaign): int
    {
        return \count(array_filter($this->store->gameMasters($campaign), static fn (GameMaster $gameMaster): bool => $gameMaster->active));
    }

    private function scheduledBy(string $campaign, string $member): int
    {
        return \count(array_filter($this->store->openOutings($campaign), static fn (Outing $outing): bool => OutingStatus::Scheduled === $outing->status && $outing->gameMaster === $member));
    }
}
