<?php

declare(strict_types=1);

namespace Tilttek\GmScreen\Tests\Unit\Store;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Tilttek\GmScreen\Exception\InvalidScreen;
use Tilttek\GmScreen\Exception\ScreenConflict;
use Tilttek\GmScreen\Screen;
use Tilttek\GmScreen\Store\InMemoryScreenStore;

#[CoversClass(InMemoryScreenStore::class)]
#[CoversClass(ScreenConflict::class)]
final class InMemoryScreenStoreTest extends TestCase
{
    public function testAScreenIsKeptAtTheNextVersion(): void
    {
        $store = new InMemoryScreenStore();

        self::assertNull($store->screen('other'));

        $kept = $store->save(new Screen('s', 'c', 'm', 'T'));
        self::assertSame(1, $kept->version);
        self::assertSame($kept, $store->screen('s'));

        $changed = $store->save($kept->withTitle('U'));
        self::assertSame(2, $changed->version);
        self::assertSame($changed, $store->screen('s'));
        self::assertSame('U', $changed->title);
    }

    public function testANewScreenTakesNoKeptIdentifier(): void
    {
        $store = new InMemoryScreenStore();
        $store->save(new Screen('s', 'c', 'm', 'T'));

        $this->expectException(ScreenConflict::class);
        $this->expectExceptionMessageIsOrContains('The screen s changed since it was read.');

        $store->save(new Screen('s', 'c', 'm', 'Other'));
    }

    public function testAStaleScreenIsNotKept(): void
    {
        $store = new InMemoryScreenStore();
        $kept = $store->save(new Screen('s', 'c', 'm', 'T'));
        $store->save($kept);

        $this->expectException(ScreenConflict::class);

        $store->save($kept);
    }

    public function testAScreenNeverKeptIsNotKeptAtAVersion(): void
    {
        $this->expectException(ScreenConflict::class);

        new InMemoryScreenStore()->save(new Screen('s', 'c', 'm', 'T', [], 1));
    }

    public function testAScreenIsDeletedAtItsVersion(): void
    {
        $store = new InMemoryScreenStore();
        $kept = $store->save(new Screen('s', 'c', 'm', 'T'));

        try {
            $store->delete($kept->withVersion(2));
            self::fail('A stale screen was deleted.');
        } catch (ScreenConflict) {
        }

        self::assertNotNull($store->screen('s'));
        $store->delete($kept);
        self::assertNull($store->screen('s'));
    }

    public function testAScreenNeverKeptIsNotDeleted(): void
    {
        $this->expectException(ScreenConflict::class);

        new InMemoryScreenStore()->delete(new Screen('s', 'c', 'm', 'T'));
    }

    public function testTheScreensOfACampaignAreReadByIdentifierUpToTheLimit(): void
    {
        $store = new InMemoryScreenStore();
        foreach (['s10', 's2', 's1', 'other'] as $id) {
            $store->save(new Screen($id, 'other' === $id ? 'c2' : 'c1', 'm', 'T'));
        }

        self::assertSame(['s1', 's10', 's2'], array_map(static fn (Screen $screen): string => $screen->id, [...$store->screensOf('c1', 10)]));
        self::assertSame(['s1', 's10'], array_map(static fn (Screen $screen): string => $screen->id, [...$store->screensOf('c1', 2)]));
        self::assertSame(['s1'], array_map(static fn (Screen $screen): string => $screen->id, [...$store->screensOf('c1', 1)]));
        self::assertSame([], [...$store->screensOf('c3', 1)]);
    }

    public function testAReadTakesAtLeastOneScreen(): void
    {
        $this->expectException(InvalidScreen::class);
        $this->expectExceptionMessageIsOrContains('A store reads at least one screen at once.');

        new InMemoryScreenStore()->screensOf('c', 0);
    }
}
