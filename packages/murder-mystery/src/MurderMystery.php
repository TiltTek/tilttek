<?php

declare(strict_types=1);

namespace Tilttek\MurderMystery;

use Tilttek\MurderMystery\Contract\MysteryStoreInterface;
use Tilttek\MurderMystery\Exception\InvalidMystery;
use Tilttek\MurderMystery\Exception\MysteryConflict;
use Tilttek\MurderMystery\Exception\MysteryNotFound;
use Tilttek\MurderMystery\Exception\NotAllowed;
use Tilttek\MurderMystery\Exception\PartyNotFound;

/**
 * The evenings of a murder mystery: the roles handed out, the rounds opened at the host's signal with their parts of the
 * booklets and their clues, the clues the host hands out, the accusations, then the reveal.
 *
 * Each guest reads only their own booklet and the clues they received; nobody sees another's accusation, nor the
 * solution, before the host reveals it. A member who takes no part in a party does not see it exists.
 */
final readonly class MurderMystery
{
    public function __construct(
        private MysteryStoreInterface $store,
    ) {
    }

    /**
     * @throws MysteryConflict when a mystery already has the identifier
     */
    public function addMystery(Mystery $mystery): Mystery
    {
        if ($this->store->mystery($mystery->id) instanceof Mystery) {
            throw MysteryConflict::because(\sprintf('A mystery "%s" already exists.', $mystery->id));
        }

        $this->store->saveMystery($mystery);

        return $mystery;
    }

    /**
     * The whole script, solution included: the application shows it to the host only.
     *
     * @throws MysteryNotFound when no mystery has the identifier
     */
    public function mystery(string $id): Mystery
    {
        return $this->store->mystery($id) ?? throw MysteryNotFound::withId($id);
    }

    /**
     * Plans an evening of a mystery; the roles may already be handed out.
     *
     * @throws InvalidMystery  when the party is not new, or a guest plays a role the mystery does not have
     * @throws MysteryNotFound when no mystery has the identifier
     * @throws MysteryConflict when a party already has the identifier
     */
    public function plan(Party $party): Party
    {
        if (0 !== $party->revision || PartyStage::Casting !== $party->stage || 0 !== $party->round || [] !== $party->handedOut || [] !== $party->accusations) {
            throw InvalidMystery::because('A party is planned new: never saved, at its casting, nothing handed out nor accused.');
        }

        $mystery = $this->mystery($party->mystery);

        foreach ($party->cast as $character) {
            $this->role($mystery, $character);
        }

        if ($this->store->party($party->id) instanceof Party) {
            throw MysteryConflict::because(\sprintf('A party "%s" already exists.', $party->id));
        }

        return $this->save($party);
    }

    /**
     * The whole party, the accusations included.
     *
     * @throws PartyNotFound when no party has the identifier, or the member takes no part in it
     * @throws NotAllowed    when the member is not its host
     */
    public function party(string $id, string $by): Party
    {
        return $this->hosted($id, $by);
    }

    /**
     * @throws PartyNotFound when no party has the identifier, or the member takes no part in it
     */
    public function stage(string $id, string $viewer): PartyStage
    {
        return $this->seen($id, $viewer)->stage;
    }

    /**
     * Who plays which character: every guest knows it.
     *
     * @return array<string, string> the character of each guest, by guest
     *
     * @throws PartyNotFound when no party has the identifier, or the member takes no part in it
     */
    public function roles(string $id, string $viewer): array
    {
        return $this->seen($id, $viewer)->cast;
    }

    /**
     * Gives the guest a role, or another one; only while the roles are handed out.
     *
     * @throws PartyNotFound   when no party has the identifier, or the member takes no part in it
     * @throws NotAllowed      when the member is not its host
     * @throws InvalidMystery  when the mystery has no such character, or the guest is the host
     * @throws MysteryConflict when the evening has started, or another guest plays the character
     */
    public function cast(string $id, string $guest, string $character, string $by): Party
    {
        $party = $this->casting($id, $by);
        $this->role($this->mystery($party->mystery), $character);
        $player = array_search($character, $party->cast, true);

        if (false !== $player && $player !== $guest) {
            throw MysteryConflict::because(\sprintf('"%s" already plays the character "%s".', $player, $character));
        }

        return $this->save($party->withCast([...$party->cast, $guest => $character]));
    }

    /**
     * Takes the guest's role back, and the guest out of the party; only while the roles are handed out.
     *
     * @throws PartyNotFound   when no party has the identifier, or the member takes no part in it
     * @throws NotAllowed      when the member is not its host
     * @throws MysteryConflict when the evening has started
     */
    public function uncast(string $id, string $guest, string $by): Party
    {
        $party = $this->casting($id, $by);
        $cast = $party->cast;
        unset($cast[$guest]);

        return $this->save($party->withCast($cast));
    }

    /**
     * Gives a latecomer an optional character nobody plays, once the evening has started and until the reveal. They
     * read its booklet as far as the evening has opened it.
     *
     * @throws PartyNotFound   when no party has the identifier, or the member takes no part in it
     * @throws NotAllowed      when the member is not its host
     * @throws InvalidMystery  when the mystery has no such character, or the guest is the host
     * @throws MysteryConflict when the evening has not started or is revealed, the character is not optional, someone
     *                         plays it, or the guest already plays a role
     */
    public function castLate(string $id, string $guest, string $character, string $by): Party
    {
        $party = $this->running($id, $by);

        if (!$this->role($this->mystery($party->mystery), $character)->optional) {
            throw MysteryConflict::because(\sprintf('The character "%s" is not optional: only a replacement takes it once the evening has started.', $character));
        }

        $player = array_search($character, $party->cast, true);

        if (false !== $player) {
            throw MysteryConflict::because(\sprintf('"%s" already plays the character "%s".', $player, $character));
        }

        $this->withoutRole($party, $guest);

        return $this->save($party->withCast([...$party->cast, $guest => $character]));
    }

    /**
     * Gives the role of a guest who left to a newcomer, once the evening has started and until the reveal. The guest
     * who left no longer sees the party, and their accusation goes with them: the newcomer makes their own.
     *
     * The newcomer may not play a role already, since they would then know the secrets of two.
     *
     * @throws PartyNotFound   when no party has the identifier, or the member takes no part in it
     * @throws NotAllowed      when the member is not its host
     * @throws InvalidMystery  when the newcomer is the host, or their identifier is out of its shape
     * @throws MysteryConflict when the evening has not started or is revealed, the guest plays no role, or the newcomer
     *                         already plays one
     */
    public function replace(string $id, string $guest, string $newcomer, string $by): Party
    {
        $party = $this->running($id, $by);

        if (!$party->isGuest($guest)) {
            throw MysteryConflict::because(\sprintf('"%s" plays no role to take over.', $guest));
        }

        $this->withoutRole($party, $newcomer);

        return $this->save($party->withReplacement($guest, $newcomer));
    }

    /**
     * Suggests a role for each guest not cast yet from the characters they wish for: the first wishes are granted
     * first, then the second ones, and so on; between two guests wishing for a character at the same rank, the one
     * listed first gets it. Nothing is written: the host casts what they keep.
     *
     * @param array<string, list<string>> $wishes the characters each guest wishes for, by guest, the most wished first
     *
     * @return array<string, string> the character suggested to each guest, by guest; a guest none of whose wishes is
     *                               free is left out
     *
     * @throws PartyNotFound  when no party has the identifier, or the member takes no part in it
     * @throws NotAllowed     when the member is not its host
     * @throws InvalidMystery when a wish names no character of the mystery, a guest is the host, or the wishes are more
     *                        than the characters
     */
    public function suggest(string $id, array $wishes, string $by): array
    {
        $party = $this->hosted($id, $by);
        $mystery = $this->mystery($party->mystery);
        $tooMany = \sprintf('A party has %d guests at most, each wishing for as many characters at most.', Mystery::MAX_CHARACTERS);
        $byRank = [];

        if (\count($wishes) > Mystery::MAX_CHARACTERS) {
            throw InvalidMystery::because($tooMany);
        }

        foreach ($wishes as $guest => $characters) {
            if ($guest === $party->host) {
                throw InvalidMystery::because('The host of a party plays no role.');
            }

            if (\count($characters) > Mystery::MAX_CHARACTERS) {
                throw InvalidMystery::because($tooMany);
            }

            // A rank first appears with the first guest wishing that far, so the ranks come in their order.
            foreach ($characters as $rank => $character) {
                $byRank[$rank][$guest] = $this->role($mystery, $character)->id;
            }
        }

        $taken = array_flip($party->cast);
        $suggested = [];

        foreach ($byRank as $wished) {
            foreach ($wished as $guest => $character) {
                if (isset($suggested[$guest]) || $party->isGuest($guest) || isset($taken[$character])) {
                    continue;
                }

                $suggested[$guest] = $character;
                $taken[$character] = $guest;
            }
        }

        return $suggested;
    }

    /**
     * Opens the first round, once every character the party may not do without is played.
     *
     * @throws PartyNotFound   when no party has the identifier, or the member takes no part in it
     * @throws NotAllowed      when the member is not its host
     * @throws MysteryConflict when the evening has started, or a character is missing
     */
    public function start(string $id, string $by): Party
    {
        $party = $this->casting($id, $by);
        $played = array_flip($party->cast);

        foreach ($this->mystery($party->mystery)->characters as $character) {
            if (!$character->optional && !isset($played[$character->id])) {
                throw MysteryConflict::because(\sprintf('Nobody plays the character "%s" yet.', $character->id));
            }
        }

        return $this->save($party->at(PartyStage::Playing, 1));
    }

    /**
     * Opens the next round, or, after the last, the accusations.
     *
     * @throws PartyNotFound   when no party has the identifier, or the member takes no part in it
     * @throws NotAllowed      when the member is not its host
     * @throws MysteryConflict when no round is being played
     */
    public function nextRound(string $id, string $by): Party
    {
        $party = $this->hosted($id, $by);

        if (PartyStage::Playing !== $party->stage) {
            throw MysteryConflict::because('The rounds move on while they are played.');
        }

        if ($party->round < $this->mystery($party->mystery)->rounds) {
            return $this->save($party->at(PartyStage::Playing, $party->round + 1));
        }

        return $this->save($party->at(PartyStage::Accusing, $party->round));
    }

    /**
     * Hands out a clue the script leaves to the host, at the moment they choose.
     *
     * @throws PartyNotFound   when no party has the identifier, or the member takes no part in it
     * @throws NotAllowed      when the member is not its host
     * @throws InvalidMystery  when the mystery has no such clue, or a round hands it out
     * @throws MysteryConflict when the evening has not started or is revealed, or the clue is already handed out
     */
    public function handOut(string $id, string $clue, string $by): Party
    {
        $party = $this->hosted($id, $by);
        $handed = $this->mystery($party->mystery)->clue($clue);

        if (!$handed instanceof Clue || !$handed->isHandedOutByHost()) {
            throw InvalidMystery::because(\sprintf('The mystery leaves no clue "%s" to the host.', $clue));
        }

        if (!$this->isRunning($party)) {
            throw MysteryConflict::because('Clues are handed out between the first round and the reveal.');
        }

        if (\in_array($clue, $party->handedOut, true)) {
            throw MysteryConflict::because(\sprintf('The clue "%s" is already handed out.', $clue));
        }

        return $this->save($party->withHandedOut($clue));
    }

    /**
     * The booklet of the guest's character, as far as the evening has opened it: its introduction alone before the first
     * round, every part from the accusations on.
     *
     * @throws PartyNotFound when no party has the identifier, the member takes no part in it, or the guest plays no role
     * @throws NotAllowed    when the member is neither the guest nor the host
     */
    public function booklet(string $id, string $guest, string $viewer): Booklet
    {
        $party = $this->seen($id, $viewer);

        if ($viewer !== $guest && $viewer !== $party->host) {
            throw NotAllowed::because('A guest reads their own booklet only.');
        }

        if (!$party->isGuest($guest)) {
            throw PartyNotFound::withId($id);
        }

        $mystery = $this->mystery($party->mystery);
        $opened = match ($party->stage) {
            PartyStage::Casting => 0,
            PartyStage::Playing => $party->round,
            default => $mystery->rounds,
        };

        return Booklet::of($this->role($mystery, $party->cast[$guest]), $opened);
    }

    /**
     * Every booklet whole, in the order of the script, for the host to print before the evening.
     *
     * @return list<Booklet>
     *
     * @throws PartyNotFound when no party has the identifier, or the member takes no part in it
     * @throws NotAllowed    when the member is not its host
     */
    public function booklets(string $id, string $by): array
    {
        $mystery = $this->mystery($this->hosted($id, $by)->mystery);

        return array_values(array_map(static fn (Character $character): Booklet => Booklet::of($character, $mystery->rounds), $mystery->characters));
    }

    /**
     * What the host keeps at hand to run the evening: the opening to read aloud and the guide of each round, without the
     * solution. Empty when the script has none.
     *
     * @throws PartyNotFound when no party has the identifier, or the member takes no part in it
     * @throws NotAllowed    when the member is not its host
     */
    public function guide(string $id, string $by): HostGuide
    {
        return $this->mystery($this->hosted($id, $by)->mystery)->guide;
    }

    /**
     * The clues handed out so far, in the order of the script: those every guest received and those for the guest's
     * character, or all of them for the host.
     *
     * @return list<Clue>
     *
     * @throws PartyNotFound when no party has the identifier, or the member takes no part in it
     */
    public function clues(string $id, string $viewer): array
    {
        $party = $this->seen($id, $viewer);
        $character = $party->cast[$viewer] ?? null;

        return array_values(array_filter(
            $this->mystery($party->mystery)->clues,
            static fn (Clue $clue): bool => (null === $clue->round ? \in_array($clue->id, $party->handedOut, true) : $clue->round <= $party->round)
                && (null === $character || $clue->isFor($character)),
        ));
    }

    /**
     * Records the guest's accusation, which replaces their last one; only once every round is played, until the reveal.
     * Returns the accusation kept: the party would show the guest the accusations of the others, which only the host
     * reads before the reveal.
     *
     * @throws PartyNotFound   when no party has the identifier, or the member takes no part in it
     * @throws NotAllowed      when the member plays no role
     * @throws InvalidMystery  when the accusation names what the mystery does not hold, or leaves out what it asks
     * @throws MysteryConflict when the accusations are not open
     */
    public function accuse(string $id, Accusation $accusation, string $by): Accusation
    {
        $party = $this->seen($id, $by);

        if (!$party->isGuest($by)) {
            throw NotAllowed::because('Only a guest with a role accuses.');
        }

        if (PartyStage::Accusing !== $party->stage) {
            throw MysteryConflict::because('The accusations open once every round is played, and close at the reveal.');
        }

        $kept = $this->mystery($party->mystery)->check($accusation);
        $this->save($party->withAccusation($by, $kept));

        return $kept;
    }

    /**
     * Closes the accusations and shows the solution to everyone.
     *
     * @throws PartyNotFound   when no party has the identifier, or the member takes no part in it
     * @throws NotAllowed      when the member is not its host
     * @throws MysteryConflict when the accusations are not open
     */
    public function reveal(string $id, string $by): Reveal
    {
        $party = $this->hosted($id, $by);

        if (PartyStage::Accusing !== $party->stage) {
            throw MysteryConflict::because('The host reveals the solution once every round is played.');
        }

        return $this->revealed($this->save($party->at(PartyStage::Revealed, $party->round)));
    }

    /**
     * The solution and whose accusation was right, once revealed.
     *
     * @throws PartyNotFound   when no party has the identifier, or the member takes no part in it
     * @throws MysteryConflict when the host has not revealed the solution yet
     */
    public function result(string $id, string $viewer): Reveal
    {
        $party = $this->seen($id, $viewer);

        if (PartyStage::Revealed !== $party->stage) {
            throw MysteryConflict::because('The solution stays hidden until the host reveals it.');
        }

        return $this->revealed($party);
    }

    private function revealed(Party $party): Reveal
    {
        $solution = $this->mystery($party->mystery)->solution;
        $outcomes = [];

        foreach ($party->accusations as $guest => $guess) {
            $outcomes[$guest] = $solution->check($guess)->outcome;
        }

        return new Reveal($solution, $outcomes);
    }

    /**
     * @throws InvalidMystery when the mystery has no such character
     */
    private function role(Mystery $mystery, string $character): Character
    {
        return $mystery->character($character) ?? throw InvalidMystery::because(\sprintf('No character "%s" in the mystery.', $character));
    }

    /**
     * @throws PartyNotFound when no party has the identifier, or the member takes no part in it
     */
    private function seen(string $id, string $viewer): Party
    {
        $party = $this->store->party($id);

        if (!$party instanceof Party || !$party->isSeenBy($viewer)) {
            throw PartyNotFound::withId($id);
        }

        return $party;
    }

    /**
     * @throws PartyNotFound when no party has the identifier, or the member takes no part in it
     * @throws NotAllowed    when the member is not its host
     */
    private function hosted(string $id, string $by): Party
    {
        $party = $this->seen($id, $by);

        if ($party->host !== $by) {
            throw NotAllowed::because('Only the host runs the party.');
        }

        return $party;
    }

    /**
     * @throws MysteryConflict when the evening has started
     */
    private function casting(string $id, string $by): Party
    {
        $party = $this->hosted($id, $by);

        if (PartyStage::Casting !== $party->stage) {
            throw MysteryConflict::because('The roles are handed out before the first round.');
        }

        return $party;
    }

    /**
     * @throws MysteryConflict when the evening has not started, or is revealed
     */
    private function running(string $id, string $by): Party
    {
        $party = $this->hosted($id, $by);

        if (!$this->isRunning($party)) {
            throw MysteryConflict::because('A latecomer or a replacement joins between the first round and the reveal.');
        }

        return $party;
    }

    private function isRunning(Party $party): bool
    {
        return PartyStage::Playing === $party->stage || PartyStage::Accusing === $party->stage;
    }

    /**
     * @throws MysteryConflict when the guest already plays a role
     */
    private function withoutRole(Party $party, string $guest): void
    {
        if ($party->isGuest($guest)) {
            throw MysteryConflict::because(\sprintf('"%s" already plays a role.', $guest));
        }
    }

    private function save(Party $party): Party
    {
        $saved = $party->saved();
        $this->store->saveParty($saved);

        return $saved;
    }
}
