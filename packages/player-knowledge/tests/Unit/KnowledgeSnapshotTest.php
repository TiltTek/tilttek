<?php

declare(strict_types=1);

namespace Tilttek\PlayerKnowledge\Tests\Unit;

use DateTimeImmutable;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Tilttek\PlayerKnowledge\Exception\InvalidKnowledge;
use Tilttek\PlayerKnowledge\KnowledgeSnapshot;

#[CoversClass(KnowledgeSnapshot::class)]
#[CoversClass(InvalidKnowledge::class)]
final class KnowledgeSnapshotTest extends TestCase
{
    public function testItKnowsTheSecretsRevealedToItsPerspective(): void
    {
        $at = new DateTimeImmutable('2026-11-29 20:00');
        $snapshot = new KnowledgeSnapshot('campaign-1', false, ['ghoul' => $at, 'vault' => $at->modify('+1 hour')]);

        self::assertSame('campaign-1', $snapshot->campaign);
        self::assertFalse($snapshot->everything);
        self::assertTrue($snapshot->knows('ghoul'));
        self::assertFalse($snapshot->knows('heir'));
        self::assertSame($at, $snapshot->since('ghoul'));
        self::assertNull($snapshot->since('heir'));
        self::assertSame(['ghoul', 'vault'], $snapshot->secrets());
        self::assertTrue($snapshot->knowsAll(['ghoul', 'vault']));
        self::assertTrue($snapshot->knowsAll([]));
        self::assertFalse($snapshot->knowsAll(['ghoul', 'heir']));
        self::assertFalse($snapshot->knowsAll(['heir', 'ghoul']));
    }

    public function testTheGameMasterKnowsEverySecret(): void
    {
        $snapshot = new KnowledgeSnapshot('campaign-1', true, ['ghoul' => null]);

        self::assertTrue($snapshot->everything);
        self::assertTrue($snapshot->knows('ghoul'));
        self::assertTrue($snapshot->knows('not-recorded-yet'));
        self::assertTrue($snapshot->knowsAll(['ghoul', 'heir']));
        self::assertNull($snapshot->since('ghoul'));
        self::assertSame(['ghoul'], $snapshot->secrets());
    }

    public function testItFiltersTheEntriesWhoseSecretsAreAllKnown(): void
    {
        $snapshot = new KnowledgeSnapshot('campaign-1', false, ['ghoul' => new DateTimeImmutable()]);
        $entries = [
            'open' => [],
            'ghoul' => ['ghoul'],
            'both' => ['ghoul', 'heir'],
            'heir' => ['heir'],
            'again' => ['ghoul'],
        ];

        $shown = $snapshot->filter(array_keys($entries), static fn (string $entry): array => $entries[$entry]);

        self::assertSame(['open', 'ghoul', 'again'], $shown);
        self::assertSame([], $snapshot->filter([], static fn (string $entry): array => [$entry]));
    }

    public function testAnEntryMayRequireSixtyFourSecrets(): void
    {
        $known = [];
        foreach (range(1, KnowledgeSnapshot::MAX_REQUIRED) as $index) {
            $known['s'.$index] = null;
        }

        $snapshot = new KnowledgeSnapshot('campaign-1', false, $known);

        self::assertTrue($snapshot->knowsAll(array_keys($known)));
        self::assertSame(['entry'], $snapshot->filter(['entry'], static fn (): array => array_keys($known)));
    }

    public function testItRefusesAnEntryThatRequiresMoreThanSixtyFourSecrets(): void
    {
        $snapshot = new KnowledgeSnapshot('campaign-1', true, []);

        $this->expectException(InvalidKnowledge::class);
        $this->expectExceptionMessageIsOrContains('An entry requires 64 secrets at most.');

        $snapshot->knowsAll(array_map(static fn (int $index): string => 's'.$index, range(0, KnowledgeSnapshot::MAX_REQUIRED)));
    }
}
