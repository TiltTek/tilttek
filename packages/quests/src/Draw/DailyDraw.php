<?php

declare(strict_types=1);

namespace Tilttek\Quests\Draw;

use DateTimeImmutable;
use Phil\Resource\ResourceReference;
use SensitiveParameter;
use Tilttek\Quests\Catalog;
use Tilttek\Quests\Exception\InvalidQuest;
use Tilttek\Quests\Names;
use Tilttek\Quests\Quest;
use Tilttek\Quests\Schedule\Occurrence;
use Tilttek\Quests\Schedule\Rollover;

/**
 * The quests of the day, drawn for each member: every day of the club, from one rollover to the next, a member draws
 * a number of quests from each pool — the quests that name it — among those open when the day starts. The draw
 * depends on the pool, the day, the member, the quest and the site's salt only: the same day always gives the same
 * quests, a rebuild replays it as it was, and adding a quest to a pool leaves most draws as they were. The ranks are
 * HMAC-SHA256 under a key derived from the salt by HKDF-SHA256 with `KEY_USAGE`, never under the salt itself: the
 * draws reveal nothing usable against the other uses of the same secret (`%kernel.secret%` by default).
 *
 * A quest of a pool counts for a member only on the days it is drawn for them; a pool the draw has no number for
 * draws none.
 */
final readonly class DailyDraw
{
    public const int MAX_PER_DAY = 50;

    /** The usage label the key of the draws is derived under from the salt. */
    public const string KEY_USAGE = 'tilttek_quests.daily_draw';

    private string $key;

    /**
     * @param array<string, int> $pools how many quests of each pool a member draws a day
     */
    public function __construct(
        public Rollover $rollover,
        #[SensitiveParameter]
        string $salt,
        private array $pools,
    ) {
        if ('' === $salt) {
            throw InvalidQuest::because("The draw of the quests of the day needs the site's salt: without it, anyone computes the draws of every member.");
        }

        foreach ($pools as $pool => $count) {
            Names::check($pool, 'pool');

            if ($count < 1 || $count > self::MAX_PER_DAY) {
                throw InvalidQuest::because(\sprintf('A member draws 1 to %d quests of a pool a day; the pool "%s" draws %d.', self::MAX_PER_DAY, $pool, $count));
            }
        }

        $this->key = hash_hkdf('sha256', $salt, 32, self::KEY_USAGE);
    }

    /**
     * The quests a member draws from a pool on the day a moment falls in.
     */
    public function draw(Catalog $catalog, string $pool, ResourceReference $member, DateTimeImmutable $moment): DrawnQuests
    {
        $day = $this->rollover->dayOf($moment);
        $start = $this->rollover->startOf($day);
        $pooled = array_filter($catalog->all(), static fn (Quest $quest): bool => $pool === $quest->pool);
        $ranks = [];

        foreach ($pooled as $quest) {
            if ($quest->schedule->occurrenceAt($start) instanceof Occurrence) {
                $ranks[$quest->code] = hash_hmac('sha256', json_encode([$pool, $day, $member->toString(), $quest->code], \JSON_THROW_ON_ERROR), $this->key);
            }
        }

        $open = \count($ranks);
        asort($ranks, \SORT_STRING);

        return new DrawnQuests($pool, $day, $this->rollover->endOf($day), \array_slice(array_keys($ranks), 0, $this->pools[$pool] ?? 0), \count($pooled), $open);
    }

    /**
     * Whether a quest is drawn for a member on the day a moment falls in; a quest of no pool always is.
     */
    public function isDrawn(Catalog $catalog, Quest $quest, ResourceReference $member, DateTimeImmutable $moment): bool
    {
        return null === $quest->pool || \in_array($quest->code, $this->draw($catalog, $quest->pool, $member, $moment)->quests, true);
    }
}
