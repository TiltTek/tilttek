<?php

declare(strict_types=1);

namespace Tilttek\Downtime\Tests\Unit;

use Closure;
use Override;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Throwable;
use Tilttek\Downtime\Activity;
use Tilttek\Downtime\Contract\Measures;
use Tilttek\Downtime\Downtime;
use Tilttek\Downtime\Exception\DowntimeRefused;
use Tilttek\Downtime\Exception\InvalidDowntime;
use Tilttek\Downtime\Exception\RequirementsUnmet;
use Tilttek\Downtime\Exception\UnknownActivity;
use Tilttek\Downtime\Outcome;
use Tilttek\Downtime\Requirement;
use Tilttek\Downtime\Resolution;
use Tilttek\Downtime\Rules\InMemoryRuleBook;
use Tilttek\Downtime\Store\InMemoryEntryStore;
use Tilttek\Downtime\SystemRules;
use Tilttek\Downtime\Tests\Unit\Fixture\Skills;
use Tilttek\Downtime\Tests\Unit\Fixture\Table;

#[CoversClass(Requirement::class)]
#[CoversClass(RequirementsUnmet::class)]
#[CoversClass(Activity::class)]
#[CoversClass(SystemRules::class)]
#[CoversClass(Downtime::class)]
#[CoversClass(InMemoryEntryStore::class)]
final class RequirementTest extends TestCase
{
    private const string CAMPAIGN = 'campaign-1';

    private const string GM = 'member-1';

    private const string ARIA = 'member-2';

    private InMemoryEntryStore $store;

    private Skills $skills;

    private Downtime $downtime;

    #[Override]
    protected function setUp(): void
    {
        $this->store = new InMemoryEntryStore();
        $this->skills = new Skills();
        $this->downtime = $this->service($this->skills);
    }

    private function service(?Measures $measures): Downtime
    {
        return new Downtime(
            $this->store,
            new InMemoryRuleBook(self::lair(), new SystemRules('other', [self::activity('plans')])),
            new Table([self::CAMPAIGN => self::GM, 'campaign-2' => self::GM], ['aria' => self::ARIA, 'bram' => 'member-3']),
            measures: $measures,
        );
    }

    /**
     * @param list<Requirement> $requirements
     */
    private static function activity(string $key, array $requirements = []): Activity
    {
        return new Activity($key, 'A step', 1, [new Outcome('done', 'Done'), new Outcome('flawed', 'Flawed')], Resolution::fixed('done'), requirements: $requirements);
    }

    private static function lair(): SystemRules
    {
        return new SystemRules('fantasy', [
            self::activity('plans'),
            self::activity('foundations', [Requirement::completed('plans')]),
            self::activity('walls', [Requirement::completed('foundations', ['done']), Requirement::atLeast('masonry', 3)]),
        ]);
    }

    private function complete(string $id, string $activity, string $outcome = 'done', string $campaign = self::CAMPAIGN, string $character = 'aria', string $system = 'fantasy'): void
    {
        $this->downtime->choose($id, $campaign, $character, $system, $activity, self::GM, waive: true);
        $this->downtime->advance($campaign, 1, self::GM);
        $this->downtime->confirm($id, self::GM, $outcome);
    }

    /**
     * @return list<string>
     */
    private function unmet(string $activity, ?Downtime $downtime = null): array
    {
        return array_map(
            static fn (Requirement $requirement): string => $requirement->activity ?? $requirement->measure ?? '',
            ($downtime ?? $this->downtime)->unmet(self::CAMPAIGN, 'aria', 'fantasy', $activity, self::ARIA),
        );
    }

    public function testAStepWaitsForTheOneBeforeToBeConfirmed(): void
    {
        self::assertSame([], $this->unmet('plans'));
        self::assertSame(['plans'], $this->unmet('foundations'));

        $this->downtime->choose('step-1', self::CAMPAIGN, 'aria', 'fantasy', 'plans', self::ARIA);
        self::assertSame(['plans'], $this->unmet('foundations'));

        $this->downtime->advance(self::CAMPAIGN, 1, self::GM);
        self::assertSame(['plans'], $this->unmet('foundations'));

        $this->downtime->confirm('step-1', self::GM);
        self::assertSame([], $this->unmet('foundations'));
        self::assertSame('foundations', $this->downtime->choose('step-2', self::CAMPAIGN, 'aria', 'fantasy', 'foundations', self::ARIA)->activity->key);
    }

    public function testAnActivityWhoseRequirementsAreNotMetIsNotChosen(): void
    {
        $this->skills->values = ['campaign-1 aria masonry' => 2];

        try {
            $this->downtime->choose('step-3', self::CAMPAIGN, 'aria', 'fantasy', 'walls', self::GM);
            self::fail('The foundations are not laid.');
        } catch (RequirementsUnmet $requirementsUnmet) {
            self::assertSame('The character aria does not meet what the activity walls requires: foundations, masonry 3.', $requirementsUnmet->getMessage());
            self::assertCount(2, $requirementsUnmet->requirements);
        }

        self::assertNull($this->store->entry('step-3'));
    }

    public function testAMeasureIsMetAtItsMinimum(): void
    {
        $this->complete('step-2', 'foundations');
        self::assertSame(['masonry'], $this->unmet('walls'));

        $this->skills->values = ['campaign-1 aria masonry' => 3];
        self::assertSame([], $this->unmet('walls'));
        self::assertSame(['masonry'], $this->unmet('walls', $this->service(null)));
    }

    public function testOnlyTheOutcomesNamedCount(): void
    {
        $this->skills->values = ['campaign-1 aria masonry' => 9];
        $this->complete('step-2', 'foundations', 'flawed');
        self::assertSame(['foundations'], $this->unmet('walls'));

        $this->complete('step-2-more', 'foundations', 'flawed');
        $this->complete('step-2-again', 'foundations');
        self::assertSame([], $this->unmet('walls'));
        self::assertSame(['flawed', 'done'], $this->store->confirmedOutcomes(self::CAMPAIGN, 'aria', 'fantasy', 'foundations'));

        $this->complete('step-2-last', 'foundations');
        self::assertSame(['flawed', 'done'], $this->store->confirmedOutcomes(self::CAMPAIGN, 'aria', 'fantasy', 'foundations'));
    }

    public function testWhatIsCompletedElsewhereDoesNotCount(): void
    {
        $this->complete('other-campaign', 'plans', campaign: 'campaign-2');
        $this->complete('other-character', 'plans', character: 'bram');
        $this->complete('other-system', 'plans', system: 'other');
        $this->complete('other-activity', 'walls');

        self::assertSame(['plans'], $this->unmet('foundations'));
    }

    public function testOnlyTheGameMasterWaivesRequirements(): void
    {
        self::assertSame('walls', $this->downtime->choose('step-3', self::CAMPAIGN, 'aria', 'fantasy', 'walls', self::GM, waive: true)->activity->key);

        $this->expectException(DowntimeRefused::class);
        $this->expectExceptionMessageIsOrContains('Only the game master of the campaign campaign-1 waives requirements.');

        $this->downtime->choose('step-4', self::CAMPAIGN, 'aria', 'fantasy', 'walls', self::ARIA, waive: true);
    }

    /**
     * @param class-string<Throwable> $exception
     */
    #[DataProvider('badReads')]
    public function testTheRequirementsAreReadByThoseAtTheTable(string $character, string $system, string $activity, string $by, string $exception, string $message): void
    {
        $this->expectException($exception);
        $this->expectExceptionMessageIsOrContains($message);

        $this->downtime->unmet(self::CAMPAIGN, $character, $system, $activity, $by);
    }

    /**
     * @return iterable<string, array{string, string, string, string, class-string<Throwable>, string}>
     */
    public static function badReads(): iterable
    {
        yield 'another player' => ['bram', 'fantasy', 'plans', self::ARIA, DowntimeRefused::class, 'Only the player of the character bram'];
        yield 'system' => ['aria', '7', 'plans', self::ARIA, InvalidDowntime::class, 'The identifier of a system is'];
        yield 'activity' => ['aria', 'fantasy', '7', self::ARIA, InvalidDowntime::class, 'The key of an activity is'];
        yield 'unknown activity' => ['aria', 'fantasy', 'roof', self::ARIA, UnknownActivity::class, 'roof'];
    }

    public function testTheRulesTellTheStepsThatFollow(): void
    {
        $keys = static fn (string $activity): array => array_map(static fn (Activity $next): string => $next->key, self::lair()->following($activity));

        self::assertSame(['foundations'], $keys('plans'));
        self::assertSame(['walls'], $keys('foundations'));
        self::assertSame([], $keys('walls'));
    }

    public function testRequirementsHoldTheirLargestValues(): void
    {
        self::assertSame(1_000_000, Requirement::atLeast('masonry', 1_000_000)->minimum);
        self::assertSame(1, Requirement::atLeast('masonry', 1)->minimum);
        self::assertSame(0, Requirement::completed('plans')->minimum);
        self::assertCount(16, Requirement::completed('plans', self::keys(16))->outcomes);
        self::assertCount(8, self::activity('walls', array_map(static fn (string $key): Requirement => Requirement::atLeast($key, 1), self::keys(8)))->requirements);
    }

    /**
     * @param Closure(): mixed $build
     */
    #[DataProvider('badRules')]
    public function testRequirementsAreChecked(Closure $build, string $message): void
    {
        $this->expectException(InvalidDowntime::class);
        $this->expectExceptionMessageIsOrContains($message);

        $build();
    }

    /**
     * @return iterable<string, array{Closure(): mixed, string}>
     */
    public static function badRules(): iterable
    {
        yield 'activity key' => [static fn (): Requirement => Requirement::completed('7'), 'The key of an activity is'];
        yield 'outcome key' => [static fn (): Requirement => Requirement::completed('plans', ['7']), 'The key of an outcome is'];
        yield 'outcome twice' => [static fn (): Requirement => Requirement::completed('plans', ['done', 'done']), 'The outcome done comes twice in a requirement.'];
        yield 'too many outcomes' => [static fn (): Requirement => Requirement::completed('plans', self::keys(17)), 'A requirement names at most 16 outcomes.'];
        yield 'measure key' => [static fn (): Requirement => Requirement::atLeast('7', 1), 'The key of a measure is'];
        yield 'no minimum' => [static fn (): Requirement => Requirement::atLeast('masonry', 0), 'The minimum of a measure is 1 to 1000000.'];
        yield 'minimum too high' => [static fn (): Requirement => Requirement::atLeast('masonry', 1_000_001), 'The minimum of a measure is 1 to 1000000.'];
        yield 'too many' => [static fn (): Activity => self::activity('walls', array_map(static fn (string $key): Requirement => Requirement::atLeast($key, 1), self::keys(9))), 'An activity has at most 8 requirements.'];
        yield 'activity twice' => [static fn (): Activity => self::activity('walls', [Requirement::completed('plans'), Requirement::atLeast('masonry', 1), Requirement::completed('plans')]), 'The activity plans comes twice among the requirements of the activity walls.'];
        yield 'measure twice' => [static fn (): Activity => self::activity('walls', [Requirement::completed('plans'), Requirement::atLeast('masonry', 1), Requirement::atLeast('masonry', 2)]), 'The measure masonry comes twice among the requirements of the activity walls.'];
        yield 'activity not declared' => [static fn (): SystemRules => new SystemRules('fantasy', [self::activity('walls', [Requirement::atLeast('masonry', 1), Requirement::completed('plans')])]), 'The activity walls requires the activity plans, which the rules of the system fantasy do not declare.'];
        yield 'outcome not declared' => [static fn (): SystemRules => new SystemRules('fantasy', [self::activity('plans'), self::activity('walls', [Requirement::completed('plans', ['done', 'burnt'])])]), 'The activity walls requires the outcome burnt, which the activity plans does not declare.'];
        yield 'itself' => [static fn (): SystemRules => new SystemRules('fantasy', [self::activity('walls', [Requirement::completed('walls')])]), 'The requirements of the activity walls close a circle in the rules of the system fantasy.'];
        yield 'circle' => [static fn (): SystemRules => new SystemRules('fantasy', [
            self::activity('plans'),
            self::activity('walls', [Requirement::completed('plans'), Requirement::completed('roof')]),
            self::activity('roof', [Requirement::completed('walls')]),
        ]), 'The requirements of the activity walls close a circle in the rules of the system fantasy.'];
    }

    public function testStepsMayBeDeclaredInAnyOrder(): void
    {
        $rules = new SystemRules('fantasy', [
            self::activity('roof', [Requirement::completed('walls')]),
            self::activity('walls', [Requirement::completed('plans'), Requirement::atLeast('masonry', 2)]),
            self::activity('plans'),
        ]);

        self::assertCount(3, $rules->activities());
    }

    /**
     * @return list<string>
     */
    private static function keys(int $count): array
    {
        return array_map(static fn (int $number): string => 'key-'.$number, range(1, $count));
    }
}
