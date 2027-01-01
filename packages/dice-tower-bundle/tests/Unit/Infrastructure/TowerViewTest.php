<?php

declare(strict_types=1);

namespace Tilttek\DiceTowerBundle\Tests\Unit\Infrastructure;

use DateTimeImmutable;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProviderExternal;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Translation\Loader\ArrayLoader;
use Symfony\Component\Translation\Translator;
use Tilttek\Dice\Custom\CustomDice;
use Tilttek\Dice\Custom\DieDefinition;
use Tilttek\Dice\Custom\Face;
use Tilttek\DiceBundle\Infrastructure\Twig\DiceExtension;
use Tilttek\DiceTowerBundle\Application\RollSummary;
use Tilttek\DiceTowerBundle\Application\TowerEntry;
use Tilttek\DiceTowerBundle\Infrastructure\Twig\TowerView;
use Tilttek\DiceTowerBundle\Tests\Unit\Fixture\GroupedRolls;
use Tilttek\DiceTowerBundle\Tests\Unit\Fixture\Tower;

/**
 * @phpstan-import-type Instruction from RollSummary
 */
#[CoversClass(TowerView::class)]
final class TowerViewTest extends TestCase
{
    public function testAnEntryInWordsWithTheLabelsOfTheFaces(): void
    {
        $view = new TowerView(Tower::customDice());
        $plain = ['groups' => [], 'loose' => [], 'partial' => false];

        self::assertSame(['coin' => ['heads' => 'Heads', 'tails' => 'Tails']], $view->faces());
        self::assertSame(
            [
                'position' => 5,
                'roller' => 'member:1',
                'name' => 'Aelis',
                'results' => [
                    ['expression' => '2d6kh1', 'total' => 4, 'text' => null, 'dice' => [['label' => '4', 'kept' => true], ['label' => '2', 'kept' => false]], ...$plain],
                    ['expression' => '2d{coin}', 'total' => null, 'text' => 'heads, 3', 'dice' => [['label' => 'Heads', 'kept' => true], ['label' => '0', 'kept' => true], ['label' => '7', 'kept' => true]], ...$plain],
                    ['expression' => '1d{gem}', 'total' => null, 'text' => 'red', 'dice' => [['label' => '2', 'kept' => true]], ...$plain],
                    ['expression' => '6', 'total' => null, 'text' => null, 'dice' => [], ...$plain],
                    ['expression' => '', 'total' => null, 'text' => null, 'dice' => [], ...$plain],
                ],
            ],
            $view->entry($this->entry('member:1'), ['member:1' => 'Aelis', 'member:2' => 'Brom']),
        );
        self::assertNull($view->entry($this->entry('member:3'), ['member:1' => 'Aelis'])['name']);
        self::assertNull($view->entry($this->entry(null), ['member:1' => 'Aelis'])['name']);
        self::assertNull($view->entry($this->entry(null))['roller']);
    }

    public function testEveryDieHasItsFaces(): void
    {
        $view = new TowerView(new CustomDice(
            new DieDefinition('coin', new Face('heads', 'Heads'), new Face('tails', 'Tails')),
            new DieDefinition('gem', new Face('red', 'Red'), new Face('blue', 'Blue')),
        ));

        self::assertSame(['coin' => ['heads' => 'Heads', 'tails' => 'Tails'], 'gem' => ['red' => 'Red', 'blue' => 'Blue']], $view->faces());
    }

    public function testAFaceIdentifiedByANumberKeepsItsLabel(): void
    {
        $view = new TowerView(new CustomDice(
            new DieDefinition('gem', new Face('1', 'Ruby', 5), new Face('0', 'Pearl', 7)),
            new DieDefinition('rune', new Face('01', 'Sun', 1), new Face('1', 'Moon', 2)),
        ));

        self::assertSame(['gem' => [1 => 'Ruby', 0 => 'Pearl'], 'rune' => ['01' => 'Sun', 1 => 'Moon']], $view->faces());

        $entry = new TowerEntry(1, 'table:7', 'abc', null, new DateTimeImmutable('2026-11-12'), [
            ['expression' => '2d{gem}', 'total' => 12, 'output' => 12, 'sets' => [['notation' => '2d{gem}', 'die' => 'gem', 'dice' => [['value' => 5, 'face' => '1', 'kept' => true], ['value' => 7, 'face' => '0', 'kept' => true]]]]],
        ]);
        self::assertSame(['Ruby', 'Pearl'], array_column($view->entry($entry)['results'][0]['dice'], 'label'));
    }

    /**
     * @param Instruction          $entry
     * @param array<string, mixed> $expected
     */
    #[DataProviderExternal(GroupedRolls::class, 'views')]
    public function testTheDiceOfAGroupAreShownWithTheirTotal(array $entry, array $expected): void
    {
        $view = new TowerView(Tower::customDice());

        self::assertSame($expected, $view->entry(new TowerEntry(1, 'table:7', 'abc', null, new DateTimeImmutable('2026-11-12'), [$entry]))['results'][0]);
    }

    public function testATotalThatIsNotListedLeavesItsDiceOutsideTheGroups(): void
    {
        $die = ['value' => 3, 'face' => null, 'kept' => true];
        $view = new TowerView(Tower::customDice())->entry(new TowerEntry(1, 'table:7', 'abc', null, new DateTimeImmutable('2026-11-12'), [
            ['expression' => '{1d4, 1d6}kh1', 'total' => 3, 'output' => 3, 'partial' => true, 'sets' => [
                ['notation' => '{1d4, 1d6}kh1', 'die' => null, 'dice' => [$die], 'group' => null, 'place' => null, 'totals' => true],
                ['notation' => '1d6', 'die' => null, 'dice' => [$die], 'group' => 0, 'place' => 1, 'totals' => false],
            ]],
        ]))['results'][0];

        self::assertSame([['label' => '3', 'kept' => true]], $view['loose']);
        self::assertSame([['number' => 1, 'total' => 3, 'kept' => true, 'dice' => []]], $view['groups']);
        self::assertTrue($view['partial']);
    }

    public function testTheLabelsAndTextsGoThroughTheTranslatorOfTheDice(): void
    {
        $translator = new Translator('fr');
        $translator->addLoader('array', new ArrayLoader());
        $translator->addResource('array', ['Heads' => 'Pile', 'heads' => 'pile'], 'fr', 'tilttek_dice');

        $view = new TowerView(Tower::customDice(), new DiceExtension(new Tower()->dice, $translator));

        self::assertSame(['coin' => ['heads' => 'Pile', 'tails' => 'Tails']], $view->faces());
        self::assertSame('pile, 3', $view->entry($this->entry(null))['results'][1]['text']);
        self::assertSame('Pile', $view->entry($this->entry(null))['results'][1]['dice'][0]['label']);
    }

    public function testTheTextsARollMayGiveAreThoseTheTranslatorChanges(): void
    {
        $translator = new Translator('fr');
        $translator->addLoader('array', new ArrayLoader());
        $translator->addResource('array', ['Heads' => 'Pile', 'Tails' => 'Face', 'gem' => 'gemme'], 'fr', 'tilttek_dice');

        self::assertSame(['gem' => 'gemme', 'Heads' => 'Pile', 'Tails' => 'Face'], new TowerView(Tower::customDice(), new DiceExtension(new Tower()->dice, $translator))->texts(['sword', 'gem']));
        self::assertSame([], new TowerView(Tower::customDice())->texts(['gem']));
    }

    private function entry(?string $roller): TowerEntry
    {
        return new TowerEntry(5, 'table:7', 'abc', $roller, new DateTimeImmutable('2026-11-12'), [
            ['expression' => '2d6kh1', 'total' => 4, 'output' => 4, 'sets' => [['notation' => '2d6kh1', 'die' => null, 'dice' => [['value' => 4, 'face' => null, 'kept' => true], ['value' => 2, 'face' => null, 'kept' => false]]]]],
            ['expression' => '2d{coin}', 'total' => null, 'output' => ['heads', 3], 'sets' => [['notation' => '2d{coin}', 'die' => 'coin', 'dice' => [['value' => 1, 'face' => 'heads', 'kept' => true], ['value' => 0, 'face' => 'joker', 'kept' => true], ['value' => 7, 'face' => null, 'kept' => true]]]]],
            ['expression' => '1d{gem}', 'total' => null, 'output' => 'red', 'sets' => [['notation' => '1d{gem}', 'die' => 'gem', 'dice' => [['value' => 2, 'face' => 'red', 'kept' => true]]]]],
            ['expression' => '6', 'total' => null, 'output' => 6, 'sets' => []],
            ['expression' => '', 'total' => null, 'output' => [], 'sets' => []],
        ]);
    }
}
