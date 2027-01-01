<?php

declare(strict_types=1);

namespace Tilttek\ActivityBundle\Tests\Unit\Infrastructure;

use InvalidArgumentException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Application;
use Symfony\Component\Console\Tester\CommandTester;
use Tilttek\Activity\Exception\InvalidActivity;
use Tilttek\Activity\Verbs;
use Tilttek\ActivityBundle\Infrastructure\Configuration\ActivityConfiguration;
use Tilttek\ActivityBundle\Infrastructure\Console\ExportConfigurationCommand;
use Tilttek\ActivityBundle\Infrastructure\Console\ImportConfigurationCommand;
use Tilttek\ActivityBundle\Infrastructure\Webhook\WebhookSubscription;

#[CoversClass(ActivityConfiguration::class)]
#[CoversClass(ExportConfigurationCommand::class)]
#[CoversClass(ImportConfigurationCommand::class)]
final class ActivityConfigurationTest extends TestCase
{
    private const string EXPORTED = <<<'JSON'
        {
            "format": "tilttek/activity-configuration",
            "version": 1,
            "verbs": [
                "news.*"
            ],
            "rules": {
                "game.scored": {
                    "source": "client",
                    "min": 1,
                    "max": 100,
                    "measure": false,
                    "max_step": null
                }
            },
            "webhooks": {
                "discord": {
                    "verbs": [
                        "game.*"
                    ],
                    "consent": true
                },
                "stats-2": {
                    "verbs": [
                        "game.won"
                    ],
                    "consent": false
                }
            }
        }

        JSON;

    private ?string $file = null;

    private string|false $columns = false;

    /**
     * SymfonyStyle wraps its blocks at the terminal's width: the sentences looked for stay on one line at 120 columns.
     */
    protected function setUp(): void
    {
        $this->columns = getenv('COLUMNS');
        putenv('COLUMNS=120');
    }

    protected function tearDown(): void
    {
        putenv(false === $this->columns ? 'COLUMNS' : 'COLUMNS='.$this->columns);

        if (null !== $this->file && is_file($this->file)) {
            unlink($this->file);
        }
    }

    public function testTheConfigurationIsExportedAsJson(): void
    {
        self::assertSame(self::EXPORTED, ActivityConfiguration::of($this->verbs(), $this->subscriptions())->toJson());

        $tester = new CommandTester($this->application($this->verbs(), $this->subscriptions())->find('tilttek:activity:export-configuration'));
        self::assertSame(0, $tester->execute([]));
        self::assertSame(self::EXPORTED, $tester->getDisplay());

        self::assertSame(<<<'JSON'
            {
                "format": "tilttek/activity-configuration",
                "version": 1,
                "verbs": [],
                "rules": {},
                "webhooks": {}
            }

            JSON, ActivityConfiguration::of(new Verbs(), [])->toJson());
    }

    public function testAnExportIsReadBack(): void
    {
        $read = ActivityConfiguration::fromJson(self::EXPORTED);

        self::assertSame(self::EXPORTED, $read->toJson());
        self::assertSame([], $read->differences(ActivityConfiguration::of($this->verbs(), $this->subscriptions())));
        self::assertSame(['discord', 'stats-2'], array_keys(new ActivityConfiguration(new Verbs(), ['stats-2' => ['verbs' => ['*'], 'consent' => true], 'discord' => ['verbs' => ['*'], 'consent' => true]])->webhooks));
        self::assertSame([], ActivityConfiguration::fromJson('{"format":"tilttek/activity-configuration","version":1}')->verbs->patterns);

        $two = ActivityConfiguration::fromJson('{"format":"tilttek/activity-configuration","version":1,"verbs":["a.x","b.x"],"rules":{"c.x":{},"d.x":{}}}')->verbs->toArray();
        self::assertSame(['a.x', 'b.x'], $two['verbs']);
        self::assertSame(['c.x', 'd.x'], array_keys($two['rules']));
    }

    public function testTheDifferencesAreListedFromEachSide(): void
    {
        $here = ActivityConfiguration::of($this->verbs(), $this->subscriptions());
        $there = new ActivityConfiguration(Verbs::of(['quest.*'], ['game.scored' => ['source' => 'client', 'max' => 50], 'level.reached' => ['measure' => true]]), [
            'discord' => ['verbs' => ['game.*'], 'consent' => false],
            'zulip' => ['verbs' => ['*'], 'consent' => true],
        ]);

        self::assertSame([
            'The verb "quest.*" is declared there only.',
            'The verb "news.*" is declared here only.',
            'The rule of "game.scored" differs.',
            'The rule of "level.reached" is there only.',
            'The subscription "discord" asks for the members\' consent here, not there.',
            'The subscription "stats-2" is here only.',
            'The subscription "zulip" is there only.',
        ], $here->differences($there));
    }

    public function testTheDifferencesOfASubscriptionSayWhichSideAsksForConsent(): void
    {
        $with = static fn (bool $consent, string ...$verbs): ActivityConfiguration => new ActivityConfiguration(Verbs::of([]), ['discord' => ['verbs' => array_values($verbs), 'consent' => $consent]]);

        self::assertSame(['The subscription "discord" asks for the members\' consent there, not here.'], $with(false, 'game.*')->differences($with(true, 'game.*')));
        self::assertSame(['The subscription "discord" receives other verbs there.'], $with(true, 'game.*')->differences($with(true, 'news.*')));
        self::assertSame([
            'The subscription "discord" asks for the members\' consent here, not there.',
            'The subscription "discord" receives other verbs there.',
        ], $with(true, 'game.*')->differences($with(false, 'news.*')));
        self::assertSame([], $with(true, 'game.*')->differences($with(true, 'game.*')));
    }

    public function testTheImportGivesTheYamlThatDeclaresTheSame(): void
    {
        $tester = new CommandTester($this->application(Verbs::of(['news.*']), [])->find('tilttek:activity:import-configuration'));

        self::assertSame(0, $tester->execute(['file' => $this->written(self::EXPORTED)]));
        $display = $tester->getDisplay();
        self::assertStringContainsString('* The rule of "game.scored" is there only.', $display);
        self::assertStringContainsString('* The subscription "discord" is there only.', $display);
        self::assertStringContainsString("To declare the same, in config/packages/tilttek_activity.yaml:\n\ntilttek_activity:", $display);
        self::assertStringContainsString(<<<'YAML'
            tilttek_activity:
                verbs:
                    - 'news.*'
                rules:
                    game.scored:
                        source: client
                        min: 1
                        max: 100
                        measure: false
                        max_step: ~
                webhooks:
                    subscriptions:
                        discord:
                            url: '%env(TILTTEK_ACTIVITY_WEBHOOK_DISCORD_URL)%'
                            secret: '%env(TILTTEK_ACTIVITY_WEBHOOK_DISCORD_SECRET)%'
                            verbs:
                                - 'game.*'
                            consent: true
                        stats-2:
                            url: '%env(TILTTEK_ACTIVITY_WEBHOOK_STATS_2_URL)%'
                            secret: '%env(TILTTEK_ACTIVITY_WEBHOOK_STATS_2_SECRET)%'
            YAML, $display);

        self::assertSame(1, $tester->execute(['file' => $this->written(self::EXPORTED), '--check' => true]));
        self::assertSame("tilttek_activity:\n    verbs: []\n    rules: []\n", new ActivityConfiguration(new Verbs())->toYaml());
    }

    public function testTwoSubscriptionsThatWouldReadTheSameVariablesAreRefused(): void
    {
        $json = '{"format": "tilttek/activity-configuration", "version": 1, "webhooks": {"a-b": {"verbs": ["game.*"], "consent": false}, "a_b": {"verbs": ["quest.*"], "consent": true}}}';
        $tester = new CommandTester($this->application(new Verbs(), [])->find('tilttek:activity:import-configuration'));

        self::assertSame(1, $tester->execute(['file' => $this->written($json)]));
        $display = $tester->getDisplay();
        self::assertStringContainsString('* The subscription "a_b" is there only.', $display);
        self::assertStringContainsString('The subscriptions "a-b" and "a_b" would both read their address and secret from', $display);
        self::assertStringNotContainsString('tilttek_activity:', $display);

        $this->expectExceptionObject(new InvalidArgumentException('The subscriptions "a-b" and "a_b" would both read their address and secret from TILTTEK_ACTIVITY_WEBHOOK_A_B_URL and TILTTEK_ACTIVITY_WEBHOOK_A_B_SECRET: rename one of them.'));
        ActivityConfiguration::fromJson($json)->toYaml();
    }

    public function testAnImportOfTheSameConfigurationSaysSo(): void
    {
        $tester = new CommandTester($this->application($this->verbs(), $this->subscriptions())->find('tilttek:activity:import-configuration'));

        self::assertSame(0, $tester->execute(['file' => $this->written(self::EXPORTED), '--check' => true]));
        self::assertStringContainsString('This site declares the same verbs, rules and subscriptions.', $tester->getDisplay());
        self::assertStringNotContainsString('tilttek_activity:', $tester->getDisplay());
    }

    public function testAnUnreadableOrInvalidFileFails(): void
    {
        $tester = new CommandTester($this->application($this->verbs(), [])->find('tilttek:activity:import-configuration'));

        self::assertSame(1, $tester->execute(['file' => '/missing.json']));
        self::assertStringContainsString('cannot be read.', $tester->getDisplay());
        self::assertSame(1, $tester->execute(['file' => '/']));
        self::assertStringContainsString('cannot be read.', $tester->getDisplay());
        self::assertSame(1, $tester->execute(['file' => $this->written('[]')]));
        self::assertStringContainsString('The file is not a configuration of tilttek/activity', $tester->getDisplay());
        self::assertSame(1, $tester->execute(['file' => $this->written(str_repeat(' ', ActivityConfiguration::MAX_BYTES).'{}')]));
        self::assertStringContainsString('a configuration is at most 1048576.', $tester->getDisplay());
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function invalidFiles(): iterable
    {
        $head = '"format": "tilttek/activity-configuration", "version": 1';

        yield 'too large' => [str_repeat(' ', ActivityConfiguration::MAX_BYTES + 1), 'The file is 1048577 bytes; a configuration is at most 1048576.'];
        yield 'at the limit' => [str_repeat(' ', ActivityConfiguration::MAX_BYTES), 'The file is not JSON: Syntax error.'];
        yield 'not json' => ['{', 'The file is not JSON: Syntax error.'];
        yield 'one level too deep' => ['{'.$head.', "webhooks": {"a": {"verbs": [["x"]], "consent": true}}}', 'The file is not JSON: Maximum stack depth exceeded.'];
        yield 'too deep' => ['{'.$head.', "rules": {"a": {"b": [[[[[[1]]]]]]}}}', 'The file is not JSON: Maximum stack depth exceeded.'];
        yield 'a list' => ['[]', 'The file is not a configuration of tilttek/activity: "format" is "tilttek/activity-configuration" and "version" is 1.'];
        yield 'a string' => ['"x"', 'The file is not a configuration of tilttek/activity'];
        yield 'another format' => ['{"format": "gamipress", "version": 1}', 'The file is not a configuration of tilttek/activity'];
        yield 'another version' => ['{"format": "tilttek/activity-configuration", "version": 2}', 'The file is not a configuration of tilttek/activity'];
        yield 'a version as text' => ['{"format": "tilttek/activity-configuration", "version": "1"}', 'The file is not a configuration of tilttek/activity'];
        yield 'unknown keys' => ['{'.$head.', "badges": [], "0": 1}', 'The configuration has no key "badges", "0".'];
        yield 'verbs as text' => ['{'.$head.', "verbs": "game.*"}', 'The configuration\'s "verbs" is a list of verb patterns.'];
        yield 'verbs as a map' => ['{'.$head.', "verbs": {"a": "game.*"}}', 'The configuration\'s "verbs" is a list of verb patterns.'];
        yield 'verbs not strings' => ['{'.$head.', "verbs": ["game.*", 1]}', 'The configuration\'s "verbs" is a list of verb patterns.'];
        yield 'rules as a list' => ['{'.$head.', "rules": [{"max": 1}]}', 'The configuration\'s "rules" are the settings of each rule, by verb pattern.'];
        yield 'rules as text' => ['{'.$head.', "rules": "x"}', 'The configuration\'s "rules" are'];
        yield 'rule as text' => ['{'.$head.', "rules": {"game.*": "client"}}', 'The configuration\'s "rules" are'];
        yield 'webhooks as a list' => ['{'.$head.', "webhooks": [{"verbs": ["*"], "consent": true}]}', 'The configuration\'s "webhooks" are the subscriptions by name.'];
        yield 'webhooks as text' => ['{'.$head.', "webhooks": "x"}', 'The configuration\'s "webhooks" are'];
        yield 'webhook as text' => ['{'.$head.', "webhooks": {"a": "x"}}', 'The subscription "a" holds its "verbs" and its "consent", a boolean.'];
        yield 'webhook with an address' => ['{'.$head.', "webhooks": {"a": {"verbs": ["*"], "consent": true, "url": "https://a.example/"}}}', 'The subscription "a" holds its "verbs"'];
        yield 'webhook without consent' => ['{'.$head.', "webhooks": {"a": {"verbs": ["*"]}}}', 'The subscription "a" holds its "verbs"'];
        yield 'webhook consent as text' => ['{'.$head.', "webhooks": {"a": {"verbs": ["*"], "consent": "yes"}}}', 'The subscription "a" holds its "verbs"'];
        yield 'webhook without verbs' => ['{'.$head.', "webhooks": {"a": {"consent": true}}}', 'The configuration\'s "a.verbs" is a list of verb patterns.'];
        yield 'webhook with no verb' => ['{'.$head.', "webhooks": {"a": {"verbs": [], "consent": true}}}', 'The subscription "a" names the verbs it receives.'];
        yield 'webhook name as a number' => ['{'.$head.', "webhooks": {"1": {"verbs": ["*"], "consent": true}}}', '"1" is not a subscription name'];
        yield 'webhook name' => ['{'.$head.', "webhooks": {"A": {"verbs": ["*"], "consent": true}}}', '"A" is not a subscription name'];
    }

    #[DataProvider('invalidFiles')]
    public function testAnInvalidFileIsRefused(string $json, string $message): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessageIsOrContains($message);

        ActivityConfiguration::fromJson($json);
    }

    public function testAnInvalidVerbOrRuleIsRefused(): void
    {
        $this->expectException(InvalidActivity::class);
        $this->expectExceptionMessageIsOrContains('The rule of the verb "game.*" has no setting "limit".');

        ActivityConfiguration::fromJson('{"format": "tilttek/activity-configuration", "version": 1, "rules": {"game.*": {"limit": 3}}}');
    }

    private function verbs(): Verbs
    {
        return Verbs::of(['news.*'], ['game.scored' => ['source' => 'client', 'max' => 100]]);
    }

    /**
     * @return list<WebhookSubscription>
     */
    private function subscriptions(): array
    {
        return [
            new WebhookSubscription('stats-2', 'https://stats.example/', 's3cret', ['game.won'], consent: false),
            new WebhookSubscription('discord', 'https://discord.example/', 'other', ['game.*']),
        ];
    }

    private function written(string $contents): string
    {
        if (null === $this->file) {
            $file = tempnam(sys_get_temp_dir(), 'activity-configuration-');
            self::assertIsString($file);
            $this->file = $file;
        }

        file_put_contents($this->file, $contents);

        return $this->file;
    }

    /**
     * @param list<WebhookSubscription> $subscriptions
     */
    private function application(Verbs $verbs, array $subscriptions): Application
    {
        $application = new Application();
        $application->addCommand(new ExportConfigurationCommand($verbs, $subscriptions));
        $application->addCommand(new ImportConfigurationCommand($verbs, $subscriptions));

        return $application;
    }
}
