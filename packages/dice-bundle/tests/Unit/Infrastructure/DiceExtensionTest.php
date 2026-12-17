<?php

declare(strict_types=1);

namespace Tilttek\DiceBundle\Tests\Unit\Infrastructure;

use Phil\Resource\ResourceReference;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Translation\Loader\ArrayLoader;
use Symfony\Component\Translation\Translator;
use Tilttek\DiceBundle\Application\Accessibility;
use Tilttek\DiceBundle\Application\DieAppearance;
use Tilttek\DiceBundle\Application\Port\DiceAppearance;
use Tilttek\DiceBundle\Application\Proof;
use Tilttek\DiceBundle\Application\ProofKind;
use Tilttek\DiceBundle\Infrastructure\Twig\DiceExtension;
use Tilttek\DiceBundle\Tests\Unit\Fixture\Dice;
use Tilttek\DiceBundle\Tests\Unit\Fixture\ScriptedEngine;
use Twig\Environment;
use Twig\Loader\FilesystemLoader;

#[CoversClass(DiceExtension::class)]
final class DiceExtensionTest extends TestCase
{
    public function testAnExpressionIsWrittenInALanguageOrADialect(): void
    {
        $extension = new DiceExtension(Dice::rolls(ScriptedEngine::randomizer()));

        self::assertSame(['2W6+1', '2W6+1', '2d6+1', 'not dice'], [$extension->notation('2d6+1', 'de'), $extension->notation('2W6+1', 'de'), $extension->notation('2d6+1'), $extension->notation('not dice')]);
        self::assertSame(['/r 4d6ro1', null, null, null], [$extension->dialect('4d6ro1', 'roll20'), $extension->dialect('4dF', 'avrae'), $extension->dialect('not dice', 'roll20'), $extension->dialect('2d6', 'fantasy')]);
        self::assertSame([4], new DiceExtension(Dice::rolls(ScriptedEngine::randomizer(3)))->roll('1n6', 'fi')->totals());
    }

    public function testTheWordsGoThroughTheTranslatorInItsDomain(): void
    {
        $translator = new Translator('fr');
        $translator->addLoader('array', new ArrayLoader());
        $translator->addResource('array', ['dropped' => 'écarté', 'Heads' => 'Pile'], 'fr', 'dice');

        self::assertSame(['écarté', 'rerolled'], [new DiceExtension(Dice::rolls(ScriptedEngine::randomizer()), $translator, 'dice')->text('dropped'), new DiceExtension(Dice::rolls(ScriptedEngine::randomizer()), $translator, 'dice')->text('rerolled')]);
        self::assertSame('dropped', new DiceExtension(Dice::rolls(ScriptedEngine::randomizer()), $translator)->text('dropped'));
        self::assertSame('dropped', new DiceExtension(Dice::rolls(ScriptedEngine::randomizer()))->text('dropped'));
    }

    public function testTheViewHoldsEveryDieOfTheRoll(): void
    {
        $dice = Dice::rolls(ScriptedEngine::randomizer(0, 0, 5, 1, 3, 0, 1, 2, 0, 1, 0, 1, 2, 0, 1, 2));
        $result = $dice->roll('-(3d6ro1!kh2)+1d{coin}, 2d{colours}, 3d{colours}, 2dF>=1, (1d6+1d4)*2+1d8');
        $view = new DiceExtension($dice)->view($result, ResourceReference::of('member', '1'), 'de');

        self::assertSame('-3W6ro1!kh2+1W{coin}', $view[0]['notation']);
        self::assertSame(-9, $view[0]['total']);
        self::assertSame(['1 × Heads'], $view[0]['tally']);
        self::assertSame(['3W6ro1!kh2', '1W{coin}'], array_column($view[0]['sets'], 'notation'));
        self::assertSame([10, 1], array_column($view[0]['sets'], 'value'));
        self::assertSame([null, null], array_column($view[0]['sets'], 'appearance'));
        self::assertSame([
            ['label' => '1', 'value' => 1, 'shape' => null, 'color' => null, 'image' => null, 'classes' => ['is-rerolled'], 'states' => ['rerolled']],
            ['label' => '1', 'value' => 1, 'shape' => null, 'color' => null, 'image' => null, 'classes' => ['is-dropped', 'is-from-reroll'], 'states' => ['dropped']],
            ['label' => '6', 'value' => 6, 'shape' => null, 'color' => null, 'image' => null, 'classes' => ['is-exploded'], 'states' => ['exploded']],
            ['label' => '2', 'value' => 2, 'shape' => null, 'color' => null, 'image' => null, 'classes' => ['is-dropped', 'is-from-explosion'], 'states' => ['dropped']],
            ['label' => '4', 'value' => 4, 'shape' => null, 'color' => null, 'image' => null, 'classes' => [], 'states' => []],
        ], $view[0]['sets'][0]['dice']);
        self::assertSame(['label' => 'Heads', 'value' => 1, 'shape' => 'circle', 'color' => null, 'image' => null, 'classes' => [], 'states' => []], $view[0]['sets'][1]['dice'][0]);
        self::assertSame([null, ['1 × Star', '1 × Blank']], [$view[1]['total'], $view[1]['tally']]);
        self::assertSame(['label' => 'Star', 'value' => 0, 'shape' => null, 'color' => null, 'image' => 'star.svg', 'classes' => [], 'states' => []], $view[1]['sets'][0]['dice'][0]);
        self::assertSame(['2 × Red', '1 × Star'], $view[2]['tally']);
        self::assertSame(['label' => 'Red', 'value' => 0, 'shape' => 'circle', 'color' => '#ff0000', 'image' => null, 'classes' => [], 'states' => []], $view[2]['sets'][0]['dice'][0]);
        self::assertSame([['is-failure'], ['is-success']], array_column($view[3]['sets'][0]['dice'], 'classes'));
        self::assertSame([['failure'], ['success']], array_column($view[3]['sets'][0]['dice'], 'states'));
        self::assertSame([['1W6', '1W4', '1W8'], 9], [array_column($view[4]['sets'], 'notation'), $view[4]['total']]);

        $translator = new Translator('fr');
        $translator->addLoader('array', new ArrayLoader());
        $translator->addResource('array', ['failure' => 'échec'], 'fr', 'tilttek_dice');
        self::assertSame([['échec'], ['success']], array_column(new DiceExtension($dice, $translator)->view($result)[3]['sets'][0]['dice'], 'states'));
    }

    public function testTheViewHoldsTheTextsAndListsOfARoll(): void
    {
        $translator = new Translator('fr');
        $translator->addLoader('array', new ArrayLoader());
        $translator->addResource('array', ['weapon.sword' => 'épée', 'hit' => 'touché'], 'fr', 'tilttek_dice');

        $dice = Dice::rolls(ScriptedEngine::randomizer(0, 1, 5, 0, 1, 0, 1));
        $view = new DiceExtension($dice, $translator)->view($dice->roll('2L[weapon.sword, bow]; 1d6i[6]{"hit"}; repeat(3, 2); 2d{colours}; 4; 2Ln[ka,ro]'));

        self::assertSame(['épée, bow', 'touché', '3, 3', null, null], array_column(\array_slice($view, 0, 5), 'text'));
        self::assertSame([null, null, null, null, 4], array_column(\array_slice($view, 0, 5), 'total'));
    }

    public function testTheDetailEscapesTheTextsOfARoll(): void
    {
        $loader = new FilesystemLoader();
        $loader->addPath(\dirname(__DIR__, 3).'/templates', 'TilttekDice');

        $dice = Dice::rolls(ScriptedEngine::randomizer());
        $html = new DiceExtension($dice)->detail(new Environment($loader), $dice->roll('"<b>bold</b>"'));

        self::assertStringContainsString('<code class="tilttek-dice-notation">&quot;&lt;b&gt;bold&lt;/b&gt;&quot;</code> : <output class="tilttek-dice-text">&lt;b&gt;bold&lt;/b&gt;</output>', $html);
    }

    public function testTheDetailEscapesItsTextsWhenTheApplicationTurnsAutoescapingOff(): void
    {
        $loader = new FilesystemLoader();
        $loader->addPath(\dirname(__DIR__, 3).'/templates', 'TilttekDice');

        $dice = Dice::rolls(ScriptedEngine::randomizer());
        $html = new DiceExtension($dice)->detail(new Environment($loader, ['autoescape' => false]), $dice->roll('"<img src=x onerror=alert(1)>"'));

        self::assertStringNotContainsString('<img src=x', $html);
        self::assertStringContainsString('<output class="tilttek-dice-text">&lt;img src=x onerror=alert(1)&gt;</output>', $html);
    }

    public function testAMembersDiceAreDressed(): void
    {
        $dice = Dice::rolls(ScriptedEngine::randomizer(0, 0, 0, 0), appearance: Dice::redDice());
        $result = $dice->roll('1d6, 1d8, 1dF, 1d{coin}');
        $extension = new DiceExtension($dice);
        $member = $extension->view($result, ResourceReference::of('member', '1'));

        self::assertSame([['name' => 'Ember', 'color' => '#aa0000', 'ink' => '#ffffff', 'texture' => 'dice/ember.webp', 'material' => 'resin', 'image' => 'ember.png'], null, ['name' => 'Ember', 'color' => '#aa0000', 'ink' => '#ffffff', 'texture' => 'dice/ember.webp', 'material' => 'resin', 'image' => 'ember.png'], null], array_map(static fn (array $expression): ?array => $expression['sets'][0]['appearance'], $member));
        self::assertSame([null, null, null, null], array_map(static fn (array $expression): ?array => $expression['sets'][0]['appearance'], $extension->view($result)));
        self::assertSame('1d6', $extension->view($result)[0]['notation']);
    }

    public function testTheViewersAccessibilityGoesToTheAppearance(): void
    {
        $dice = Dice::rolls(ScriptedEngine::randomizer(0, 0, 0, 0, 0), appearance: Dice::redDice());
        $result = $dice->roll('1d6');
        $extension = new DiceExtension($dice);
        $member = ResourceReference::of('member', '1');
        $appearance = static fn (array $view): ?array => $view[0]['sets'][0]['appearance'];
        $standard = ['name' => 'Ember', 'color' => '#aa0000', 'ink' => '#ffffff', 'texture' => 'dice/ember.webp', 'material' => 'resin', 'image' => 'ember.png'];
        $highContrast = ['name' => 'Ember', 'color' => '#000000', 'ink' => '#ffffff', 'texture' => null, 'material' => null, 'image' => null];

        self::assertSame($highContrast, $appearance($extension->view($result, $member, null, Accessibility::HighContrast)));
        self::assertSame($highContrast, $appearance($extension->view($result, $member, null, 'high-contrast')));
        self::assertSame($standard, $appearance($extension->view($result, $member, null, 'standard')));
        self::assertSame($standard, $appearance($extension->view($result, $member, null, 'loud')));
        self::assertSame($standard, $appearance($extension->view($result, $member)));

        $loader = new FilesystemLoader();
        $loader->addPath(\dirname(__DIR__, 3).'/templates', 'TilttekDice');

        $html = $extension->detail(new Environment($loader), $result, $member, null, 'high-contrast');

        self::assertStringContainsString('data-dice-appearance="Ember" style="--tilttek-dice-color: #000000; --tilttek-dice-ink: #ffffff"', $html);
    }

    public function testTheDetailIsRenderedFromTheTemplate(): void
    {
        $loader = new FilesystemLoader();
        $loader->addPath(\dirname(__DIR__, 3).'/templates', 'TilttekDice');

        $dice = Dice::rolls(ScriptedEngine::randomizer(0, 0, 5, 0), appearance: Dice::redDice());
        $html = new DiceExtension($dice)->detail(new Environment($loader), $dice->roll('2d6ro1kh1, 1d{colours}'), ResourceReference::of('member', '1'));

        self::assertStringContainsString('<code class="tilttek-dice-notation">2d6ro1kh1</code> = <output class="tilttek-dice-total">6</output>', $html);
        self::assertStringContainsString('data-dice-appearance="Ember" data-dice-material="resin" data-dice-texture="dice/ember.webp" style="--tilttek-dice-color: #aa0000; --tilttek-dice-ink: #ffffff"', $html);
        self::assertStringContainsString('<li class="tilttek-dice-die is-rerolled" data-value="1"><span class="tilttek-dice-face">1</span> <span class="tilttek-dice-state">(rerolled)</span></li>', $html);
        self::assertStringContainsString('<li class="tilttek-dice-die is-dropped is-from-reroll" data-value="1">', $html);
        self::assertStringContainsString('<output class="tilttek-dice-tally">1 × Red</output>', $html);
        self::assertStringContainsString('style="--tilttek-dice-face-color: #ff0000"><span class="tilttek-dice-shape tilttek-dice-shape-circle" aria-hidden="true"></span><span class="tilttek-dice-face">Red</span>', $html);
        self::assertSame('@TilttekDice/roll_detail.html.twig', DiceExtension::TEMPLATE);
    }

    public function testTheInkAndTheTextureAreShownOnlyWhenThereIsOne(): void
    {
        $loader = new FilesystemLoader();
        $loader->addPath(\dirname(__DIR__, 3).'/templates', 'TilttekDice');

        $member = ResourceReference::of('member', '1');
        $html = static function (DieAppearance $appearance) use ($loader, $member): string {
            $dice = Dice::rolls(ScriptedEngine::randomizer(0), appearance: new readonly class($appearance) implements DiceAppearance {
                public function __construct(private DieAppearance $appearance)
                {
                }

                public function appearance(ResourceReference $member, int $sides, ?Accessibility $viewer = null): DieAppearance
                {
                    return $this->appearance;
                }
            });

            return new DiceExtension($dice)->detail(new Environment($loader), $dice->roll('1d6'), $member);
        };

        self::assertStringContainsString('<ul class="tilttek-dice-set" aria-label="1d6" data-dice-appearance="Plain">', $html(new DieAppearance('Plain')));
        self::assertStringContainsString('data-dice-appearance="Inked" style="--tilttek-dice-ink: #123456">', $html(new DieAppearance('Inked', ink: '#123456')));
        self::assertStringContainsString('data-dice-appearance="Moss" style="--tilttek-dice-color: #2e8b57; --tilttek-dice-ink: #000000">', $html(new DieAppearance('Moss', '#2e8b57')));
        self::assertStringContainsString('data-dice-appearance="Gold" style="--tilttek-dice-color: #aa0000; --tilttek-dice-ink: #ffd700">', $html(new DieAppearance('Gold', '#aa0000', ink: '#ffd700')));
        self::assertStringContainsString('data-dice-appearance="Stone" data-dice-texture="stone/grain.png">', $html(new DieAppearance('Stone', texture: 'stone/grain.png')));
    }

    public function testTheProofPageShowsTheVerdictWhatWasPublishedAndHowToCheck(): void
    {
        $loader = new FilesystemLoader();
        $loader->addPath(\dirname(__DIR__, 3).'/templates', 'TilttekDice');

        $opening = ['roll' => str_repeat('a', 32), 'scene' => 'cave', 'position' => 1, 'expression' => '1d20', 'rounding' => 'NegativeInfinity', 'seed' => str_repeat('0', 64), 'result' => [['expression' => '1d20', 'total' => 17]], 'context' => '<script>alert(1)</script>'];
        $extension = new DiceExtension(Dice::rolls(ScriptedEngine::randomizer()));

        $html = $extension->proof(new Environment($loader, ['autoescape' => false]), Proof::ofSecretRoll($opening, str_repeat('c', 64), true));

        self::assertStringContainsString('<article class="tilttek-dice-proof tilttek-dice-proof-secret_roll">', $html);
        self::assertStringContainsString('<p class="tilttek-dice-proof-verdict is-verified" role="status">The roll checks out against what was published before it.</p>', $html);
        self::assertStringContainsString('<dt>Commitment</dt>', $html);
        self::assertStringContainsString('<dd><code>'.str_repeat('c', 64).'</code></dd>', $html);
        self::assertStringContainsString('<dt>1d20</dt>', $html);
        self::assertStringContainsString('<dd><code>17</code></dd>', $html);
        self::assertStringContainsString('<p>'.htmlspecialchars(ProofKind::SecretRoll->recipe(), \ENT_QUOTES).'</p>', $html);
        self::assertStringNotContainsString('<script>', $html);
        self::assertStringContainsString('&lt;script&gt;alert(1)&lt;/script&gt;', $html);
        self::assertStringContainsString('is-not-verified', $extension->proof(new Environment($loader), Proof::ofSecretRoll($opening, str_repeat('c', 64), false)));
    }

    public function testTheWordsOfTheProofGoThroughTheTranslatorAndTheDataDoesNot(): void
    {
        $translator = new Translator('fr');
        $translator->addLoader('array', new ArrayLoader());
        $translator->addResource('array', ['Commitment' => 'Engagement', 'Outcome' => 'Résultat', 'Check it yourself' => 'Vérifiez vous-même', 'Box' => 'Boîte', 'gold' => 'or'], 'fr', 'tilttek_dice');

        $draw = ['box' => 'chest', 'box_fingerprint' => str_repeat('f', 64), 'box_commitment' => str_repeat('b', 64), 'rewards' => [['table' => 'gold', 'face' => 3, 'entry' => 'coins', 'name' => 'Coins']], 'commitment' => str_repeat('c', 64), 'seed' => str_repeat('0', 64), 'client_seed' => 'buyer', 'nonce' => 0, 'expression' => '1d6', 'rounding' => 'NegativeInfinity', 'result' => [['expression' => '1d6', 'total' => 3]]];

        $view = new DiceExtension(Dice::rolls(ScriptedEngine::randomizer()), $translator)->proofView(Proof::ofLootDraw($draw, false));

        self::assertSame('loot_draw', $view['kind']);
        self::assertFalse($view['verified']);
        self::assertSame('The roll does not check out against what was published before it.', $view['verdict']);
        self::assertSame('1d6', $view['expression']);
        self::assertSame(['Published before the roll', 'Revealed after the roll', 'Résultat'], array_column($view['sections'], 'title'));
        self::assertSame(['Box commitment', 'Engagement'], array_column($view['sections'][0]['rows'], 'label'));
        self::assertSame([str_repeat('b', 64), str_repeat('c', 64)], array_column($view['sections'][0]['rows'], 'value'));
        self::assertSame(['label' => 'Boîte', 'value' => 'chest'], $view['sections'][1]['rows'][0]);
        self::assertSame([['label' => 'gold', 'value' => 'Coins (3)']], $view['sections'][2]['rows'], 'The tables drawn are data, not words to translate.');
        self::assertSame('Vérifiez vous-même', $view['check']);
        self::assertSame(ProofKind::LootDraw->recipe(), $view['recipe']);
    }
}
