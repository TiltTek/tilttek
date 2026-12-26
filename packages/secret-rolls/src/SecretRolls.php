<?php

declare(strict_types=1);

namespace Tilttek\SecretRolls;

use DateTimeImmutable;
use Psr\Clock\ClockInterface;
use Random\Engine\Secure;
use Random\Randomizer;
use RoundingMode;
use Symfony\Component\Clock\Clock;
use Tilttek\Dice\DiceRoller;
use Tilttek\Dice\Exception\CannotRoll;
use Tilttek\Dice\Exception\InvalidExpression;
use Tilttek\Dice\Exception\LimitExceeded;
use Tilttek\Dice\Expression\Pool;
use Tilttek\Dice\Fairness\Seed;
use Tilttek\SecretRolls\Contract\JournalPublisher;
use Tilttek\SecretRolls\Contract\SecretRollStore;
use Tilttek\SecretRolls\Exception\InvalidSecretRoll;
use Tilttek\SecretRolls\Exception\JournalConflict;
use Tilttek\SecretRolls\Exception\SecretRollRefused;
use Tilttek\SecretRolls\Journal\JournalEntry;
use Tilttek\SecretRolls\Journal\SceneJournal;
use Tilttek\SecretRolls\Store\NoPublisher;

/**
 * The hidden rolls of a table, scene by scene.
 *
 * `roll()` rolls out of sight, in a mode that tells who reads the result before the reveal (`view()`), from a seed of 32 bytes drawn from a secure source, keeps the opening sealed in the
 * store and appends its commitment to the scene's public journal; `reveal()` publishes openings, which any player
 * checks with `RollVerifier`; `close()` ends the scene, revealing the rolls the game master chooses, or all of them,
 * the others staying withheld with their commitments in the journal. `decoy()` rolls for nothing, so that a commitment in
 * the journal does not tell that a roll that matters took place. Each entry appended is handed to the publisher.
 *
 * The service keeps nothing between calls: the store holds the state. A roll reads only the head of the scene's
 * journal — its length, its last hash, whether it is closed —, never the whole journal.
 */
final readonly class SecretRolls
{
    /**
     * @param ClockInterface $clock the moment of a roll given none, of a reveal and of a closing; Symfony's global clock,
     *                              `Clock::get()`, by default
     */
    public function __construct(
        private SecretRollStore $store,
        private JournalPublisher $publisher = new NoPublisher(),
        private DiceRoller $dice = new DiceRoller(),
        private Randomizer $secure = new Randomizer(new Secure()),
        private ClockInterface $clock = new Clock(),
    ) {
    }

    /**
     * Rolls out of sight and publishes the commitment of the roll; a public roll is revealed at once. The hidden roll
     * returned is the application's record: what each person is shown of it comes from `view()`, which keeps a blind
     * roll from everyone until it is revealed.
     *
     * @param Pool|string $expression the pool, or an input in the notation of the locale
     * @param ?string     $roller     who rolled, an opaque reference the application gives, public
     * @param ?string     $context    what the roll was for, sealed with the result and revealed with it
     * @param RollMode    $mode       who sees the result before the reveal, published with the commitment
     *
     * @throws InvalidSecretRoll when the scene, the roller or the context is not one the library takes, or a roll for
     *                           oneself names no roller
     * @throws InvalidExpression when the input does not read
     * @throws LimitExceeded     when the pool goes past the limits of the dice
     * @throws CannotRoll        when the pool cannot be rolled
     * @throws SecretRollRefused when the scene is closed or its journal is full
     * @throws JournalConflict   when another roll or reveal took the position first
     */
    public function roll(string $scene, Pool|string $expression, ?string $roller = null, ?string $context = null, RoundingMode $rounding = RoundingMode::NegativeInfinity, ?string $locale = null, ?DateTimeImmutable $at = null, RollMode $mode = RollMode::GameMaster): HiddenRoll
    {
        return $this->seal($scene, $expression, $roller, $context, $rounding, $locale, $at, $mode, false);
    }

    /**
     * Rolls a decoy: a roll that decides nothing, made so that the table cannot tell from the journal that a roll that
     * matters took place. Until its reveal, everything published of it — entry, commitment, roller, mode — has the form
     * and the size of any other roll; its opening, sealed under the same commitment, says it is a decoy.
     *
     * @param Pool|string $expression the pool, or an input in the notation of the locale
     * @param ?string     $roller     as for a roll: a roller only the decoys name, or leave out, gives them away
     * @param ?string     $context    sealed with the result and revealed with it
     * @param RollMode    $mode       published with the commitment: the mode of the rolls the decoy hides
     *
     * @throws InvalidSecretRoll when the scene, the roller or the context is not one the library takes, the decoy is
     *                           public, or a decoy for oneself names no roller
     * @throws InvalidExpression when the input does not read
     * @throws LimitExceeded     when the pool goes past the limits of the dice
     * @throws CannotRoll        when the pool cannot be rolled
     * @throws SecretRollRefused when the scene is closed or its journal is full
     * @throws JournalConflict   when another roll or reveal took the position first
     */
    public function decoy(string $scene, Pool|string $expression, ?string $roller = null, ?string $context = null, RoundingMode $rounding = RoundingMode::NegativeInfinity, ?string $locale = null, ?DateTimeImmutable $at = null, RollMode $mode = RollMode::GameMaster): HiddenRoll
    {
        if (RollMode::Public === $mode) {
            throw InvalidSecretRoll::because('A decoy is hidden: a public roll is revealed at once.');
        }

        return $this->seal($scene, $expression, $roller, $context, $rounding, $locale, $at, $mode, true);
    }

    /**
     * What a person is shown of a roll: its opening once it is revealed, or before when its mode shows it to them;
     * null otherwise, and for a roll the store keeps none of.
     *
     * @param ?string $viewer     the person, the opaque reference the application gave as the roller
     * @param bool    $gameMaster whether the person runs the table
     */
    public function view(string $roll, ?string $viewer = null, bool $gameMaster = false): ?RollOpening
    {
        $hidden = $this->store->hidden($roll);

        if (!$hidden instanceof HiddenRoll) {
            return null;
        }

        $roller = null !== $viewer && $viewer === $hidden->roller;

        if ($hidden->mode->shows($gameMaster, $roller) || $this->journal($hidden->scene())->isRevealed($roll)) {
            return $hidden->opening;
        }

        return null;
    }

    /**
     * Publishes the openings of rolls the scene committed, in the order given.
     *
     * @return list<JournalEntry> the entries appended
     *
     * @throws InvalidSecretRoll when the scene is not one the library takes
     * @throws SecretRollRefused when the scene committed no such roll, revealed it already, or the store lost its
     *                           opening
     * @throws JournalConflict   when another writer took a position first
     */
    public function reveal(string $scene, string ...$rolls): array
    {
        $journal = $this->journal($scene);
        $openings = [];

        foreach (array_unique($rolls) as $roll) {
            if (!$journal->committed($roll) instanceof JournalEntry) {
                throw SecretRollRefused::unknownRoll($scene, $roll);
            }

            if ($journal->isRevealed($roll)) {
                throw SecretRollRefused::alreadyRevealed($roll);
            }

            $openings[] = ($this->store->hidden($roll) ?? throw SecretRollRefused::notSealed($roll))->opening;
        }

        return $this->appendReveals($openings, $journal->nextPosition(), $journal->head(), $this->clock->now());
    }

    /**
     * Ends the scene: reveals the rolls given — a partial reveal, none when none is given — then closes the journal.
     * The rolls not revealed stay withheld; `reveal()` may still publish them later.
     *
     * @return list<JournalEntry> the entries appended, the closing last
     *
     * @throws InvalidSecretRoll when the scene is not one the library takes
     * @throws SecretRollRefused when the scene is closed already, or a roll given cannot be revealed
     * @throws JournalConflict   when another writer took a position first
     */
    public function close(string $scene, string ...$reveal): array
    {
        if ($this->store->head(Encoding::scene($scene))->closed) {
            throw SecretRollRefused::sceneClosed($scene);
        }

        $entries = $this->reveal($scene, ...$reveal);
        $head = $this->store->head($scene);
        $closing = JournalEntry::closed($scene, $head->nextPosition(), $this->clock->now(), $head->hash);
        $this->store->append($closing);
        $this->publisher->publish($closing);

        return [...$entries, $closing];
    }

    /**
     * Ends the scene and reveals every roll it has not revealed: the total reveal.
     *
     * @return list<JournalEntry> the entries appended, the closing last
     *
     * @throws InvalidSecretRoll when the scene is not one the library takes
     * @throws SecretRollRefused when the scene is closed already, or the store lost an opening
     * @throws JournalConflict   when another writer took a position first
     */
    public function closeRevealingAll(string $scene): array
    {
        return $this->close($scene, ...array_map(static fn (JournalEntry $entry): string => (string) $entry->roll, $this->journal($scene)->withheld()));
    }

    /**
     * The public journal of the scene.
     *
     * @throws InvalidSecretRoll when the scene is not one the library takes
     */
    public function journal(string $scene): SceneJournal
    {
        return new SceneJournal(Encoding::scene($scene), $this->store->entries($scene));
    }

    /**
     * The sealed roll, whatever its mode, for the application's own use — revealing, storing elsewhere —, never to show
     * as it is: `view()` tells what a person may see. Null when the store keeps none.
     */
    public function hidden(string $roll): ?HiddenRoll
    {
        return $this->store->hidden($roll);
    }

    private function seal(string $scene, Pool|string $expression, ?string $roller, ?string $context, RoundingMode $rounding, ?string $locale, ?DateTimeImmutable $at, RollMode $mode, bool $decoy): HiddenRoll
    {
        $head = $this->store->head(Encoding::scene($scene));

        if ($head->closed) {
            throw SecretRollRefused::sceneClosed($scene);
        }

        if ($head->length >= SceneJournal::MAX_ROLLS) {
            throw SecretRollRefused::sceneFull($scene, $head->length);
        }

        Encoding::text($roller, 'roller', Encoding::MAX_ROLLER);
        Encoding::text($context, 'context', Encoding::MAX_CONTEXT);

        if (RollMode::SelfOnly === $mode && null === $roller) {
            throw InvalidSecretRoll::because('A roll for oneself names its roller, the only one to see it.');
        }

        $pool = $expression instanceof Pool ? $expression : $this->dice->parse($expression, $locale);
        $position = $head->nextPosition();
        $id = Encoding::rollId($scene, $position);
        $seed = Seed::generate($this->secure);
        $result = $this->dice->rollVerifiable($pool, $seed, $id, 0, $rounding)->result;

        $hidden = new HiddenRoll(new RollOpening($id, $scene, $position, $pool->canonical(), $rounding->name, $seed->hex(), $result->toArray(), $context, $decoy), $roller, $at ?? $this->clock->now(), $mode);
        $entry = JournalEntry::committed($hidden, $head->hash);
        $this->store->commit($entry, $hidden);
        $this->publisher->publish($entry);

        if (RollMode::Public === $mode) {
            $this->appendReveals([$hidden->opening], $position + 1, $entry->hash, $hidden->rolledAt);
        }

        return $hidden;
    }

    /**
     * @param list<RollOpening> $openings
     *
     * @return list<JournalEntry>
     */
    private function appendReveals(array $openings, int $position, string $previous, DateTimeImmutable $at): array
    {
        $entries = [];

        foreach ($openings as $opening) {
            $entry = JournalEntry::revealed($opening, $position++, $at, $previous);
            $this->store->append($entry);
            $this->publisher->publish($entry);
            $previous = $entry->hash;
            $entries[] = $entry;
        }

        return $entries;
    }
}
