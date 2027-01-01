<?php

declare(strict_types=1);

namespace Tilttek\BadgesBundle\Tests\Unit\Fixture;

use Tilttek\Badges\Badges;
use Tilttek\Badges\Catalog;
use Tilttek\Badges\Evaluator;
use Tilttek\Badges\Store\AwardStore;
use Tilttek\Badges\Store\InMemoryAwardStore;
use Tilttek\Badges\Store\InMemoryGrantStore;
use Tilttek\Badges\Store\InMemoryProfileStore;
use Tilttek\Badges\Store\InMemoryProgressStore;

/**
 * `Badges` in memory, or on the award store given, over a small catalog: a counted badge, a hidden one, one awarded by
 * hand, a repeatable one, and a hidden one with a scan code.
 */
final class Kit
{
    private function __construct()
    {
    }

    public static function badges(Clock $clock = new Clock(), AwardStore $awards = new InMemoryAwardStore(), InMemoryProgressStore $progress = new InMemoryProgressStore(), InMemoryGrantStore $grants = new InMemoryGrantStore()): Badges
    {
        $catalog = Catalog::fromArray([
            'commenter' => ['name' => 'badges.commenter', 'description' => 'badges.commenter.description', 'image' => 'https://example.org/commenter.png', 'criterion' => ['count' => ['verbs' => ['news.commented'], 'times' => 3]]],
            'secret' => ['name' => 'badges.secret', 'hidden' => true, 'criterion' => ['first' => ['verbs' => ['easter.egg']]]],
            'organiser' => ['name' => 'badges.organiser', 'image' => '/images/organiser.svg', 'criterion' => ['manual' => true]],
            'games' => ['name' => 'Games', 'repeatable' => true, 'criterion' => ['manual' => true]],
            'met' => ['name' => 'Met', 'hidden' => true, 'criterion' => ['manual' => true], 'scan' => ['since' => '2026-11-01', 'until' => '2026-12-01']],
        ]);

        return new Badges(new Evaluator($catalog, $progress), $progress, $awards, new InMemoryProfileStore(), $grants, $clock);
    }
}
