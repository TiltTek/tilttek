<?php

declare(strict_types=1);

namespace Tilttek\Progression\Tests\Unit\Build;

use Phil\Resource\ResourceReference;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tilttek\Progression\Build\DraftsCodec;
use Tilttek\Progression\Exception\InvalidProgression;

#[CoversClass(DraftsCodec::class)]
final class DraftsCodecTest extends TestCase
{
    /**
     * @return array<string, mixed>
     */
    private function stored(): array
    {
        return [
            'version' => 1,
            'applied' => ['herbs' => 1, 'sword' => 2],
            'application' => ['draft' => 'fighter', 'version' => 3, 'by' => 'user:7', 'at' => '2026-12-16T20:00:00+00:00'],
            'drafts' => [
                ['name' => 'healer', 'label' => 'Healer', 'version' => 2, 'ranks' => ['healing' => 1, 'herbs' => 1, 'sword' => 2], 'savedAt' => '2026-12-16T19:00:00-05:00', 'trialBudget' => null],
                ['name' => 'trial', 'label' => 'Trial', 'version' => 1, 'ranks' => [], 'savedAt' => '2026-12-16T19:00:00+00:00', 'trialBudget' => 30],
            ],
        ];
    }

    public function testTheFormIsReadBackAsWritten(): void
    {
        $codec = new DraftsCodec();
        $drafts = $codec->fromArray($this->stored(), CatalogTest::catalog(), ResourceReference::of('character', 'aldric'));

        self::assertSame($this->stored(), $codec->toArray($drafts));
        self::assertSame('user:7', $drafts->application?->by->toString());
        self::assertSame([], $drafts->problems('healer', 20));

        $empty = ['version' => 1, 'applied' => [], 'application' => null, 'drafts' => []];

        self::assertSame($empty, $codec->toArray($codec->fromArray($empty, CatalogTest::catalog(), ResourceReference::of('character', 'aldric'))));
    }

    /**
     * @return iterable<string, array{array<string, mixed>, string}>
     */
    public static function refusals(): iterable
    {
        $draft = ['name' => 'healer', 'label' => 'Healer', 'version' => 2, 'ranks' => ['healing' => 1, 'herbs' => 1, 'sword' => 2], 'savedAt' => '2026-12-16T19:00:00-05:00', 'trialBudget' => null];
        $application = ['draft' => 'fighter', 'version' => 3, 'by' => 'user:7', 'at' => '2026-12-16T20:00:00+00:00'];

        yield 'keys' => [['extra' => 1], 'drafts: the keys are version, applied, application, drafts.'];
        yield 'version' => [['version' => 2], 'version: the stored form is version 1.'];
        yield 'applied' => [['applied' => 'sword'], 'applied: a map.'];
        yield 'rank' => [['applied' => ['sword' => '2']], 'applied: ranks by purchase name.'];
        yield 'rank name' => [['applied' => [3 => 1]], 'applied: ranks by purchase name.'];
        yield 'application' => [['application' => 'fighter'], 'application: a map.'];
        yield 'application keys' => [['application' => ['draft' => 'fighter']], 'application: the keys are draft, version, by, at.'];
        yield 'application draft' => [['application' => ['draft' => 1] + $application], 'application.draft: a text.'];
        yield 'application version' => [['application' => ['version' => '3'] + $application], 'application.version: a whole number.'];
        yield 'application by' => [['application' => ['by' => 'nobody'] + $application], 'application.by: a reference such as "user:42".'];
        yield 'application by type' => [['application' => ['by' => 7] + $application], 'application.by: a text.'];
        yield 'application at' => [['application' => ['at' => 'yesterday'] + $application], 'application.at: a moment such as'];
        yield 'drafts' => [['drafts' => ['a' => $draft]], 'drafts: a list.'];
        yield 'draft' => [['drafts' => ['healer']], 'drafts[0]: a map.'];
        yield 'draft keys' => [['drafts' => [['name' => 'healer']]], 'drafts[0]: the keys are name, label, version, ranks, savedAt, trialBudget.'];
        yield 'draft name' => [['drafts' => [['name' => null] + $draft]], 'drafts[0].name: a text.'];
        yield 'draft label' => [['drafts' => [$draft, ['label' => 1] + $draft]], 'drafts[1].label: a text.'];
        yield 'draft version' => [['drafts' => [['version' => 1.5] + $draft]], 'drafts[0].version: a whole number.'];
        yield 'draft ranks' => [['drafts' => [['ranks' => 1] + $draft]], 'drafts[0].ranks: a map.'];
        yield 'draft moment' => [['drafts' => [['savedAt' => '2026-12-16'] + $draft]], 'drafts[0].savedAt: a moment such as'];
        yield 'draft overflow' => [['drafts' => [['savedAt' => '2026-02-30T19:00:00+00:00'] + $draft]], 'drafts[0].savedAt: a moment'];
        yield 'draft budget' => [['drafts' => [['trialBudget' => '30'] + $draft]], 'drafts[0].trialBudget: a whole number.'];
        yield 'ranks unapplied' => [['application' => null], 'Only a build the game master applied holds ranks.'];
        yield 'bad draft' => [['drafts' => [['name' => 'Healer'] + $draft]], 'is not a draft name'];
    }

    /**
     * @param array<string, mixed> $change
     */
    #[DataProvider('refusals')]
    public function testAFormOutOfItsShapeIsRefused(array $change, string $message): void
    {
        $this->expectException(InvalidProgression::class);
        $this->expectExceptionMessageIsOrContains($message);

        new DraftsCodec()->fromArray($change + $this->stored(), CatalogTest::catalog(), ResourceReference::of('character', 'aldric'));
    }
}
