<?php

declare(strict_types=1);

namespace Tilttek\LookingForGroupBundle\Tests\Unit\Domain;

use Phil\Listings\MemberId;
use Phil\MatchmakingBundle\Domain\PlacePreference;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\UsesNamespace;
use PHPUnit\Framework\TestCase;
use Tilttek\LookingForGroup\PostKind;
use Tilttek\LookingForGroupBundle\Domain\TableMatches;
use Tilttek\LookingForGroupBundle\Domain\TableSearch;
use Tilttek\LookingForGroupBundle\Tests\Unit\Fixture\Site;

#[CoversClass(TableMatches::class)]
#[UsesNamespace('Tilttek\LookingForGroupBundle')]
#[UsesNamespace('Tilttek\LookingForGroup')]
final class TableMatchesTest extends TestCase
{
    public function testTheMatchesAreCountedAndReadInTheirOrder(): void
    {
        $site = Site::inMemory();
        $site->oneShot('T-1');
        $site->oneShot('T-2');

        $matches = $site->lookingForGroup->search(MemberId::of('me'), new TableSearch(PostKind::Table, PlacePreference::online()));

        self::assertCount(2, $matches);
        self::assertFalse($matches->isEmpty());
        self::assertSame($matches->matches, iterator_to_array($matches));
    }

    public function testNoMatchIsWholeByDefault(): void
    {
        $matches = new TableMatches([]);

        self::assertCount(0, $matches);
        self::assertTrue($matches->isEmpty());
        self::assertFalse($matches->partial);
    }
}
