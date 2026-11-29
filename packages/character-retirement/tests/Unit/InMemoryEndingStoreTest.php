<?php

declare(strict_types=1);

namespace Tilttek\CharacterRetirement\Tests\Unit;

use DateTimeImmutable;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Tilttek\CharacterRetirement\Ending;
use Tilttek\CharacterRetirement\Exception\EndingConflict;
use Tilttek\CharacterRetirement\Store\InMemoryEndingStore;
use Tilttek\CharacterRetirement\Tests\Unit\Fixture\Endings;

#[CoversClass(InMemoryEndingStore::class)]
#[CoversClass(EndingConflict::class)]
final class InMemoryEndingStoreTest extends TestCase
{
    private InMemoryEndingStore $store;

    protected function setUp(): void
    {
        $this->store = new InMemoryEndingStore();
    }

    public function testItKeepsAnEndingAtTheNextVersion(): void
    {
        self::assertNull($this->store->ending('ending-1'));
        $kept = $this->store->save(Endings::ending());

        self::assertSame(1, $kept->version);
        self::assertSame($kept, $this->store->ending('ending-1'));
        self::assertSame(2, $this->store->save($kept->withCause('Fell'))->version);
    }

    public function testItRefusesANewEndingOfAnIdentifierItHolds(): void
    {
        $this->store->save(Endings::ending(returnedAt: '2026-12-01'));

        $this->expectException(EndingConflict::class);
        $this->expectExceptionMessageIsOrContains('The ending ending-1 changed since it was read.');

        $this->store->save(Endings::ending(sheet: 'sheet-2'));
    }

    public function testItRefusesAStaleEnding(): void
    {
        $kept = $this->store->save(Endings::ending());
        $this->store->save($kept->withCause('Fell'));

        $this->expectException(EndingConflict::class);

        $this->store->save($kept->withCause('Drowned'));
    }

    public function testItRefusesAnEndingNeverKeptAtAVersion(): void
    {
        $this->expectException(EndingConflict::class);

        $this->store->save(Endings::ending()->withVersion(1));
    }

    public function testItRefusesASecondOpenEndingOfASheet(): void
    {
        $this->store->save(Endings::ending(returnedAt: '2026-12-01'));
        $this->store->save(Endings::ending('ending-2'));

        $this->expectException(EndingConflict::class);
        $this->expectExceptionMessageIsOrContains('The character of the sheet sheet-1 already ended and has not come back.');

        $this->store->save(Endings::ending('ending-3', returnedAt: '2026-12-02'));
    }

    public function testItKeepsAnEndingOfASheetWhoseEndingsAllCameBack(): void
    {
        $this->store->save(Endings::ending(returnedAt: '2026-12-01'));
        $kept = $this->store->save(Endings::ending('ending-2', at: '2026-12-08'));
        $this->store->save(Endings::ending('ending-3', sheet: 'sheet-2'));

        self::assertSame(2, $this->store->save($kept->withReturn(new DateTimeImmutable('2026-12-09')))->version);
        self::assertSame(['ending-1', 'ending-2'], array_map(static fn (Ending $ending): string => $ending->id, $this->store->endingsOf('sheet-1')));
    }

    public function testItListsTheEndingsOfASheetACampaignAndAnOwner(): void
    {
        $this->store->save(Endings::ending('a', 'sheet-1', 'member-1', 'campaign-7', returnedAt: '2026-12-01'));
        $this->store->save(Endings::ending('b', 'sheet-2', 'member-2', 'campaign-7'));
        $this->store->save(Endings::ending('c', 'sheet-3', 'member-1', 'campaign-8'));
        $this->store->save(Endings::ending('d', 'sheet-1', 'member-1', 'campaign-7', at: '2026-12-08'));

        $ids = static fn (array $endings): array => array_map(static fn (Ending $ending): string => $ending->id, $endings);

        self::assertSame(['a', 'd'], $ids($this->store->endingsOf('sheet-1')));
        self::assertSame(['b', 'd'], $ids($this->store->openIn('campaign-7')));
        self::assertSame(3, $this->store->countIn('campaign-7'));
        self::assertSame(1, $this->store->countIn('campaign-8'));
        self::assertSame(0, $this->store->countIn('campaign-9'));
        self::assertSame(['a', 'c', 'd'], $ids($this->store->endingsOwnedBy('member-1')));
        self::assertSame([], $this->store->endingsOf('sheet-9'));
        self::assertSame([], $this->store->openIn('campaign-9'));
        self::assertSame([], $this->store->endingsOwnedBy('member-9'));
    }

    public function testItErasesAnEndingAtItsVersion(): void
    {
        $kept = $this->store->save(Endings::ending());
        $this->store->save(Endings::ending('ending-2', sheet: 'sheet-2'));
        $this->store->delete($kept);

        self::assertNull($this->store->ending('ending-1'));
        self::assertNotNull($this->store->ending('ending-2'));
        self::assertSame(1, $this->store->save(Endings::ending('ending-3'))->version);
    }

    public function testItRefusesToEraseAStaleEnding(): void
    {
        $kept = $this->store->save(Endings::ending());
        $this->store->save($kept->withCause('Fell'));

        $this->expectException(EndingConflict::class);

        $this->store->delete($kept);
    }

    public function testItRefusesToEraseAnEndingItDoesNotHold(): void
    {
        $this->expectException(EndingConflict::class);

        $this->store->delete(Endings::ending());
    }
}
