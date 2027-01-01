<?php

declare(strict_types=1);

namespace Tilttek\AccessibleDiceBundle\Tests\Browser;

use Facebook\WebDriver\JavaScriptExecutor;
use Facebook\WebDriver\WebDriverBy;
use Override;
use PHPUnit\Framework\Assert;
use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\EventDispatcher\EventDispatcher;
use Symfony\Component\Panther\Client;
use Symfony\Component\Panther\ProcessManager\WebServerManager;
use Tilttek\AccessibleDiceBundle\Tests\Functional\App\TestKernel;
use Tilttek\DiceBundle\Application\DiceRolls;
use Twig\Environment;

/**
 * The form in a headless Chrome, its controller started by Stimulus: the expression follows the choice, the buttons
 * step how many dice, a roll of a dice tower on the page is announced in the polite live region, the targets are
 * large, nothing is read aloud by default, and the roll moves only without a request for reduced motion.
 *
 * Run apart, with the chromedriver of the system on the path and the Stimulus of the npm lock file of this folder:
 *
 *     composer test:browser
 */
#[CoversNothing]
#[Group('browser')]
final class AccessibleDiceBrowserTest extends TestCase
{
    private const string HOST = '127.0.0.1';

    private const int PORT = 9183;

    private const string STIMULUS = __DIR__.'/node_modules/@hotwired/stimulus/dist/stimulus.js';

    private const string RESULT = 'document.querySelector("[role=status]").textContent';

    private static ?WebServerManager $server = null;

    /** @var array<string, Client> */
    private static array $browsers = [];

    #[Override]
    public static function setUpBeforeClass(): void
    {
        if (!ContainerBuilder::willBeAvailable('symfony/event-dispatcher', EventDispatcher::class, ['symfony/dependency-injection'])) {
            self::markTestSkipped('The event dispatcher is installed for development only: no kernel can boot.');
        }

        if (!class_exists(Client::class) || !self::hasChromedriver()) {
            self::markTestSkipped('The browser suite needs symfony/panther and the chromedriver of the system.');
        }

        if (!is_file(self::STIMULUS)) {
            // Run by `composer test:browser`, whose configuration sets BROWSER_SUITE, a missing Stimulus is a failure;
            // run with the other suites of the package, the suite steps aside.
            if (false === filter_var($_SERVER['BROWSER_SUITE'] ?? false, \FILTER_VALIDATE_BOOLEAN)) {
                self::markTestSkipped('Stimulus is missing: `composer test:browser` installs it.');
            }

            throw new RuntimeException('Stimulus is missing: run `npm ci --ignore-scripts` in '.__DIR__.'.');
        }

        $root = sys_get_temp_dir().'/tilttek-accessible-dice-browser';
        $assets = \dirname(__DIR__, 2).'/assets';

        if (!is_dir($root.'/lib') && !mkdir($root.'/lib', recursive: true) && !is_dir($root.'/lib')) {
            throw new RuntimeException('The folder '.$root.'/lib cannot be created.');
        }

        copy(self::STIMULUS, $root.'/stimulus.js');
        copy($assets.'/src/dice_controller.js', $root.'/dice_controller.js');
        copy($assets.'/src/lib/announcer.js', $root.'/lib/announcer.js');
        copy($assets.'/src/lib/dice.js', $root.'/lib/dice.js');
        copy($assets.'/styles/accessible-dice.css', $root.'/accessible-dice.css');

        foreach (self::forms() as $name => $form) {
            file_put_contents($root.'/'.$name.'.html', self::page($form));
        }

        $page = (string) file_get_contents($root.'/index.html');
        file_put_contents($root.'/silent.html', str_replace('<head>', '<head><script>delete window.speechSynthesis</script>', $page));
        file_put_contents($root.'/strict.html', str_replace('<head>', '<head><meta http-equiv="Content-Security-Policy" content="style-src \'self\'">', $page));
        file_put_contents($root.'/bare.html', preg_replace('{<script.*</script>}s', '', $page));

        self::$server = new WebServerManager($root, self::HOST, self::PORT);
        self::$server->start();
    }

    #[Override]
    public static function tearDownAfterClass(): void
    {
        foreach (self::$browsers as $browser) {
            $browser->quit();
        }

        self::$browsers = [];
        self::$server?->quit();
        self::$server = null;
    }

    public function testTheExpressionFollowsTheChoice(): void
    {
        $browser = $this->open();

        self::assertSame('1d6', $this->read($browser, 'document.querySelector("output").textContent'));
        $browser->findElement(WebDriverBy::cssSelector('input[value="coin"]'))->click();
        $browser->findElement(WebDriverBy::cssSelector('[aria-label="Un de plus"]'))->click();
        $browser->findElement(WebDriverBy::cssSelector('[aria-label="Un de plus"]'))->click();
        self::assertSame('3d{coin}', $this->read($browser, 'document.querySelector("output").textContent'));
        $browser->findElement(WebDriverBy::cssSelector('[aria-label="Un de moins"]'))->click();
        $browser->findElement(WebDriverBy::cssSelector('input[name="dice[modifier]"]'))->clear()->sendKeys('5');
        self::assertSame('2d{coin}+5', $this->read($browser, 'document.querySelector("output").textContent'));
    }

    public function testTheExpressionFollowsAResetOfTheForm(): void
    {
        $browser = $this->open();
        $reset = function (string $script) use ($browser): mixed {
            $browser->executeScript('document.querySelector("form").reset()');
            $browser->findElement(WebDriverBy::cssSelector('input[value="coin"]'))->click();
            $browser->findElement(WebDriverBy::cssSelector('[aria-label="Un de plus"]'))->click();
            $browser->findElement(WebDriverBy::cssSelector('input[name="dice[modifier]"]'))->clear()->sendKeys('4');
            self::assertSame('2d{coin}+4', $this->read($browser, 'document.querySelector("output").textContent'));

            return $browser->executeAsyncScript($script.'; setTimeout((done) => done(document.querySelector("output").textContent), 50, arguments[arguments.length - 1])');
        };

        self::assertSame('1d6', $reset('document.querySelector("form").reset()'));
        self::assertSame('1d6', $reset('const button = document.createElement("button"); button.type = "reset"; document.querySelector("form").append(button); button.click()'));
        self::assertSame('2d{coin}+4', $reset('document.addEventListener("reset", (event) => event.preventDefault(), {once: true}); document.querySelector("form").reset()'));
    }

    public function testARollOfTheTowerIsAnnouncedPolitely(): void
    {
        $browser = $this->open();
        $live = $browser->findElement(WebDriverBy::cssSelector('[role="status"]'));

        self::assertSame('polite', $live->getAttribute('aria-live'));
        self::assertSame('true', $live->getAttribute('aria-atomic'));
        $browser->executeScript(<<<'JS'
            window.dispatchEvent(new CustomEvent('tilttek--dice-tower-bundle--tower:drop', {detail: {
                entry: {position: 4, results: [{expression: '2d{coin}', total: 1, output: 1, sets: [{die: 'coin', dice: [{value: 1, face: 'heads', kept: true}, {value: 0, face: 'tails', kept: true}]}]}]},
                view: {name: 'Brom'},
            }}));
            JS);
        $this->waitForTheResult($browser);

        self::assertSame('Brom a lancé. 2d{coin} : Pile, Face. Total 1.', $this->read($browser, self::RESULT));
        self::assertFalse($this->read($browser, 'document.querySelector("[data-tilttek--accessible-dice-bundle--dice-target=speak]").checked'));
    }

    public function testTheRollsThatFallTogetherAreAllAnnounced(): void
    {
        $browser = $this->open();
        $this->drop($browser, 'Brom : 3.', 'Aelis : 5.');
        $this->waitForTheResult($browser);

        self::assertSame('Brom : 3. Aelis : 5.', $this->read($browser, self::RESULT));
    }

    public function testTheResultStaysWhenTheFormIsTakenOutAndPutBack(): void
    {
        $browser = $this->open('answered');

        self::assertSame('', $this->read($browser, self::RESULT));
        $browser->executeAsyncScript(<<<'JS'
            const done = arguments[arguments.length - 1];
            const form = document.querySelector('form');
            form.remove();
            setTimeout(() => {
                document.body.append(form);
                setTimeout(done, 50);
            }, 50);
            JS);
        $this->waitForTheResult($browser);

        self::assertSame('Aelis a lancé. 3 : Total 3.', $this->read($browser, self::RESULT));
    }

    public function testTheVoiceSaysEachResultAndStopsWhenTheBoxIsCleared(): void
    {
        $browser = $this->open();
        $browser->executeScript(<<<'JS'
            window.said = [];
            window.languages = [];
            window.SpeechSynthesisUtterance = class { constructor(text) { this.text = text; } };
            Object.defineProperty(window, 'speechSynthesis', {value: {
                speak: (utterance) => window.said.push(utterance.text) && window.languages.push(utterance.lang),
                cancel: () => window.said.push('cancelled'),
            }});
            JS);
        $this->drop($browser, 'Unheard.');
        $browser->findElement(WebDriverBy::cssSelector('input[type=checkbox]'))->click();
        $this->drop($browser, 'One.', 'Two.');
        self::assertSame(['One.', 'Two.'], $this->read($browser, 'window.said'));
        self::assertSame(['fr', 'fr'], $this->read($browser, 'window.languages'));

        $browser->findElement(WebDriverBy::cssSelector('input[type=checkbox]'))->click();
        self::assertSame(['One.', 'Two.', 'cancelled'], $this->read($browser, 'window.said'));
    }

    public function testTheTargetsAreLarge(): void
    {
        $browser = $this->open();

        foreach (['.tilttek-accessible-dice__die', '.tilttek-accessible-dice__number button', '.tilttek-accessible-dice__roll', '.tilttek-accessible-dice__speak'] as $selector) {
            foreach ($browser->findElements(WebDriverBy::cssSelector($selector)) as $target) {
                self::assertGreaterThanOrEqual(44, $target->getSize()->getHeight(), $selector);
                self::assertGreaterThanOrEqual(44, $target->getSize()->getWidth(), $selector);
            }
        }
    }

    public function testWhatNeedsTheScriptShowsOnlyOnceItStarts(): void
    {
        $shown = '[...document.querySelectorAll("[data-tilttek--accessible-dice-bundle--dice-target=enhanced]")].map((element) => element.checkVisibility())';
        $browser = $this->browser();
        $browser->request('GET', '/bare.html');
        self::assertSame([false, false, false, false], $this->read($browser, $shown));

        $browser = $this->open();
        self::assertSame([true, true, true, true], $this->read($browser, $shown));

        $browser->executeScript('document.querySelectorAll("[data-tilttek--accessible-dice-bundle--dice-target=enhanced]").forEach((element) => { element.hidden = true; }); document.querySelector("output").textContent = "1d4"');
        self::assertSame([false, false, false, false], $this->read($browser, $shown));
        $browser->executeScript('document.documentElement.dispatchEvent(new CustomEvent("turbo:morph", {bubbles: true}))');
        self::assertSame([true, true, true, true], $this->read($browser, $shown));
        self::assertSame('1d6', $this->read($browser, 'document.querySelector("output").textContent'));
    }

    public function testTheBoxIsNotOfferedByABrowserWithoutAVoice(): void
    {
        $browser = $this->open('silent');

        self::assertFalse($this->read($browser, 'document.querySelector(".tilttek-accessible-dice__speak").checkVisibility()'));
        self::assertTrue($this->read($browser, 'document.querySelector("output").checkVisibility()'));
    }

    public function testTheColourOfAFaceShowsUnderAStrictContentSecurityPolicy(): void
    {
        $colour = 'getComputedStyle(document.querySelector(".tilttek-accessible-dice__shape--square")).backgroundColor';
        $browser = $this->open('strict');

        self::assertSame('rgb(51, 102, 153)', $this->read($browser, $colour));
        self::assertSame('24px', $this->read($browser, str_replace('backgroundColor', 'inlineSize', $colour)));
    }

    public function testTheRollMovesOnlyWithoutAReducedMotion(): void
    {
        self::assertTrue($this->rolls($this->open()));
        self::assertFalse($this->rolls($this->open(reducedMotion: true)));
    }

    private function rolls(Client $browser): bool
    {
        $browser->executeScript('document.querySelector("form").addEventListener("submit", (event) => event.preventDefault())');
        $browser->findElement(WebDriverBy::cssSelector('button[type="submit"]'))->click();

        return (bool) $browser->executeScript('return document.querySelector("form").classList.contains("is-rolling")');
    }

    private function drop(Client $browser, string ...$texts): void
    {
        $browser->executeScript(<<<'JS'
            for (const text of arguments[0]) {
                window.dispatchEvent(new CustomEvent('tilttek--dice-tower-bundle--tower:drop', {detail: {text}}));
            }
            JS, [$texts]);
    }

    private function waitForTheResult(Client $browser): void
    {
        $browser->wait(5)->until(static fn (JavaScriptExecutor $client): bool => '' !== $client->executeScript('return '.self::RESULT));
    }

    private function open(string $page = 'index', bool $reducedMotion = false): Client
    {
        $browser = $this->browser($reducedMotion);
        $browser->request('GET', '/'.$page.'.html');
        $browser->wait(5)->until(static fn (JavaScriptExecutor $client): bool => true === $client->executeScript('return document.querySelector("[aria-label=\'Un de plus\']")?.checkVisibility()'));

        return $browser;
    }

    private function browser(bool $reducedMotion = false): Client
    {
        $key = $reducedMotion ? 'reduced' : 'default';
        $arguments = ['--headless', '--disable-gpu', '--window-size=1200,1600', ...($reducedMotion ? ['--force-prefers-reduced-motion'] : [])];
        // A chromedriver of its own for each mode, on a port of the suite, apart from the default one of other suites.
        self::$browsers[$key] ??= Client::createChromeClient(null, $arguments, ['port' => $reducedMotion ? self::PORT + 2 : self::PORT + 1], 'http://'.self::HOST.':'.self::PORT);

        return self::$browsers[$key];
    }

    private function read(Client $browser, string $expression): mixed
    {
        return $browser->executeScript('return '.$expression);
    }

    /**
     * The forms as the bundle draws them, in French, by the name of their page: the plain one, and one answered with a
     * roll whose region stays empty long enough to act meanwhile.
     *
     * @return array<string, string>
     */
    private static function forms(): array
    {
        $kernel = new TestKernel('test', true);
        $kernel->boot();

        $container = $kernel->getContainer()->get('test.service_container');
        Assert::assertInstanceOf(ContainerInterface::class, $container);
        $twig = $container->get('twig');
        Assert::assertInstanceOf(Environment::class, $twig);
        $rolls = $container->get(DiceRolls::class);
        Assert::assertInstanceOf(DiceRolls::class, $rolls);
        $draw = static fn (string $arguments = ''): string => $twig->createTemplate("{{ accessible_dice('/roll'".$arguments.') }}')->render(['result' => $rolls->roll('3')]);
        $forms = [
            'index' => $draw(),
            'answered' => str_replace('<form ', '<form data-tilttek--accessible-dice-bundle--dice-delay-value="2000" ', $draw(", result: result, name: 'Aelis'")),
        ];
        $kernel->shutdown();

        return $forms;
    }

    /**
     * A page that starts the controller of its form.
     */
    private static function page(string $form): string
    {
        return <<<HTML
            <!doctype html>
            <html lang="fr">
            <head>
            <meta charset="utf-8">
            <title>Accessible dice</title>
            <link rel="stylesheet" href="accessible-dice.css">
            <script type="importmap">{"imports": {"@hotwired/stimulus": "./stimulus.js"}}</script>
            <script type="module">
                import { Application } from '@hotwired/stimulus';
                import Dice from './dice_controller.js';
                Application.start().register('tilttek--accessible-dice-bundle--dice', Dice);
            </script>
            </head>
            <body>{$form}</body>
            </html>
            HTML;
    }

    private static function hasChromedriver(): bool
    {
        $path = getenv('PATH');

        return array_any(explode(\PATH_SEPARATOR, \is_string($path) ? $path : ''), static fn (string $directory): bool => '' !== $directory && is_executable($directory.'/chromedriver'));
    }
}
