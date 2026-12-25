<?php

declare(strict_types=1);

namespace Tilttek\WestMarches\Tests\Unit;

use DateTimeImmutable;
use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\TestCase;
use Tilttek\WestMarches\Character;
use Tilttek\WestMarches\CharacterOutcome;
use Tilttek\WestMarches\MapRegion;
use Tilttek\WestMarches\Outing;
use Tilttek\WestMarches\OutingReport;
use Tilttek\WestMarches\Perspective;
use Tilttek\WestMarches\Region;
use Tilttek\WestMarches\Store\InMemoryWestMarchesStore;
use Tilttek\WestMarches\WestMarches;

/**
 * The examples of the README and of doc/west-marches.md, as they are written there.
 */
#[CoversNothing]
final class DocumentationTest extends TestCase
{
    public function testTheQuickStartReachesTheMap(): void
    {
        $now = new DateTimeImmutable('2026-12-10 UTC');
        $saturday = new DateTimeImmutable('2026-12-12 UTC');
        $marches = new WestMarches(new InMemoryWestMarchesStore());

        $marches->addGameMaster('marches-1', 'member-ana');
        $marches->addRegion(new Region('old-hills', 'marches-1', 'The old hills', 'Barrows and heather.', 'The dead walk here.'));
        $marches->addCharacter(new Character('brienne', 'marches-1', 'member-ben', 'Brienne'));
        $marches->propose(new Outing('barrow', 'marches-1', 'member-ben', 'Clear the barrow', $now, maxPlayers: 5));

        $marches->signUp('barrow', 'brienne', $now);
        $marches->take('barrow', 'member-ana', $saturday);
        $marches->report(new OutingReport('barrow', 'member-ana', $saturday, 'The barrow is clear.', [new CharacterOutcome('brienne', gold: 40)], ['old-hills']));

        self::assertEquals([new MapRegion('old-hills', 'The old hills', 'Barrows and heather.', null, 'barrow', $saturday)], $marches->map('marches-1', Perspective::Players));

        $marches->propose(new Outing('crypt', 'marches-1', 'member-ben', 'Open the crypt', $now, maxPlayers: 4, minLevel: 3, maxLevel: 6));
        self::assertFalse($marches->outing('crypt')->suits($marches->character('brienne')->level));

        $read = $marches->region('old-hills');
        $corrected = $marches->correctRegion('old-hills', 'member-ana', $read->revision, description: 'Barrows, heather and standing stones.');
        self::assertSame(['The old hills', 'Barrows, heather and standing stones.', 'The dead walk here.'], [$corrected->name, $corrected->description, $corrected->secret]);
    }

    public function testTheWaitingListGivesTheSeatThatFrees(): void
    {
        $now = new DateTimeImmutable('2026-12-10 UTC');
        $marches = new WestMarches(new InMemoryWestMarchesStore());
        $marches->addGameMaster('marches-1', 'member-ana');
        $marches->addCharacter(new Character('brienne', 'marches-1', 'member-ben', 'Brienne'));
        $marches->addCharacter(new Character('odo', 'marches-1', 'member-cleo', 'Odo'));
        $marches->propose(new Outing('barrow', 'marches-1', 'member-ben', 'Clear the barrow', $now, maxPlayers: 1));
        $marches->signUp('barrow', 'brienne', $now);
        $marches->take('barrow', 'member-ana', $now);

        $marches->joinWaitingList('barrow', 'odo', $now);
        $marches->withdraw('barrow', 'brienne');
        self::assertCount(1, $marches->waitingList('barrow'));
        self::assertSame(['odo'], $marches->admit('barrow', 'odo', 'member-ana', $now)->characters());
    }
}
