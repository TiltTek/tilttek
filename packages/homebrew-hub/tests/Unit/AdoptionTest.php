<?php

declare(strict_types=1);

namespace Tilttek\HomebrewHub\Tests\Unit;

use DateTimeImmutable;
use DateTimeZone;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Clock\MockClock;
use Throwable;
use Tilttek\HomebrewHub\Adoption;
use Tilttek\HomebrewHub\Contract\SubscriptionStore;
use Tilttek\HomebrewHub\Draft;
use Tilttek\HomebrewHub\Event\HomebrewAdopted;
use Tilttek\HomebrewHub\Event\HomebrewDropped;
use Tilttek\HomebrewHub\Exception\HomebrewConflict;
use Tilttek\HomebrewHub\Exception\HomebrewNotFound;
use Tilttek\HomebrewHub\Exception\HomebrewRefused;
use Tilttek\HomebrewHub\Exception\InvalidHomebrew;
use Tilttek\HomebrewHub\Homebrew;
use Tilttek\HomebrewHub\HomebrewHub;
use Tilttek\HomebrewHub\Licence;
use Tilttek\HomebrewHub\Store\InMemoryHomebrewStore;
use Tilttek\HomebrewHub\Store\InMemorySubscriptionStore;
use Tilttek\HomebrewHub\Store\NoTransactions;
use Tilttek\HomebrewHub\Subscription;
use Tilttek\HomebrewHub\Tests\Unit\Fixture\Observed;
use Tilttek\HomebrewHub\Tests\Unit\Fixture\RecordingTransactions;
use Tilttek\HomebrewHub\View\SubscriptionState;
use Tilttek\HomebrewHub\View\SubscriptionView;
use Tilttek\TableRules\Contract\VariantCatalogue;
use Tilttek\TableRules\Exception\InvalidRules;
use Tilttek\TableRules\Rule;
use Tilttek\TableRules\RulebookVersion;
use Tilttek\TableRules\Store\InMemoryRulebookStore;
use Tilttek\TableRules\TableRules;

#[CoversClass(Adoption::class)]
#[CoversClass(InMemorySubscriptionStore::class)]
#[CoversClass(NoTransactions::class)]
#[CoversClass(HomebrewAdopted::class)]
#[CoversClass(HomebrewDropped::class)]
#[CoversClass(SubscriptionState::class)]
final class AdoptionTest extends TestCase
{
    private MockClock $now;

    private Observed $observed;

    private InMemoryHomebrewStore $homebrews;

    private InMemorySubscriptionStore $subscriptions;

    private HomebrewHub $hub;

    private TableRules $rules;

    private RecordingTransactions $transactions;

    private Adoption $adoption;

    protected function setUp(): void
    {
        $this->now = new MockClock(new DateTimeImmutable('2027-02-01 10:00:00', new DateTimeZone('UTC')));
        $this->observed = new Observed();
        $this->homebrews = new InMemoryHomebrewStore();
        $this->subscriptions = new InMemorySubscriptionStore();
        $this->hub = new HomebrewHub($this->homebrews, $this->now);
        $this->rules = new TableRules(new InMemoryRulebookStore(), $this->now);
        $this->transactions = new RecordingTransactions();
        $this->adoption = new Adoption($this->homebrews, $this->subscriptions, $this->rules, $this->now, $this->transactions, $this->observed);
    }

    public function testATableWithoutRulesAdoptsTheLatestRelease(): void
    {
        $this->publish('gritty', ['rest' => 'Rests take a week.', 'potions' => 'Potions heal half.'], variants: ['slow-healing'], system: 'srd-5');
        $this->publish('gritty', ['rest' => 'Rests take two weeks.', 'potions' => 'Potions heal half.'], variants: ['slow-healing'], system: 'srd-5');
        $this->now->sleep(60);

        $subscription = $this->adoption->adopt('table-1', 'gm-1', 'gritty');

        self::assertSame(2, $subscription->release);
        self::assertSame(1, $subscription->version);
        self::assertSame('gm-1', $subscription->adoptedBy);
        self::assertSame('2027-02-01T10:01:00+00:00', $subscription->adoptedAt->format(\DATE_ATOM));
        $current = $this->current('table-1');
        self::assertSame(['gritty.rest', 'gritty.potions'], $this->ids($current));
        self::assertSame('Rests take two weeks.', $current->rules[0]->text);
        self::assertSame('Rest', $current->rules[0]->title);
        self::assertSame('healing', $current->rules[0]->category);
        self::assertSame(['slow-healing'], $current->variants);
        self::assertSame('srd-5', $current->system);
        self::assertSame('Adopted the release 2 of the homebrew Gritty healing (gritty).', $current->note);
        self::assertSame('gm-1', $current->publishedBy);
        self::assertTrue($current->requiresAcceptance);
        self::assertEquals([new HomebrewAdopted('gritty', 'table-1', 2)], $this->observed->take());
        self::assertSame(1, $this->transactions->runs);
        self::assertSame($subscription, $this->subscriptions->subscription('table-1', 'gritty'));
    }

    public function testTheRulesOfAHomebrewJoinThoseOfTheTable(): void
    {
        $this->rules->publish('table-1', 'gm-1', [new Rule('phones', 'Phones', 'Phones in the bag.'), new Rule('dice', 'Dice', 'Roll in the open.')], ['flanking'], 'srd-5');
        $this->publish('gritty', ['rest' => 'Rests take a week.'], variants: ['slow-healing', 'flanking']);

        $this->adoption->adopt('table-1', 'gm-1', 'gritty', 1);

        $current = $this->current('table-1');
        self::assertSame(2, $current->number);
        self::assertSame(['phones', 'dice', 'gritty.rest'], $this->ids($current));
        self::assertSame(['flanking', 'slow-healing'], $current->variants);
        self::assertSame('srd-5', $current->system);
    }

    public function testAnotherReleaseTakesThePlaceOfTheRulesTheHomebrewBrought(): void
    {
        $this->rules->publish('table-1', 'gm-1', [new Rule('phones', 'Phones', 'Phones in the bag.')]);
        $this->publish('gritty', ['rest' => 'Rests take a week.', 'potions' => 'Potions heal half.']);
        $this->adoption->adopt('table-1', 'gm-1', 'gritty', 1);
        $this->rules->publish('table-1', 'gm-1', [...$this->current('table-1')->rules, new Rule('dice', 'Dice', 'Roll in the open.')]);
        $this->publish('gritty', ['potions' => 'Potions heal a quarter.', 'wounds' => 'Wounds linger.']);
        $this->observed->take();
        $this->now->sleep(3_600);

        $subscription = $this->adoption->adopt('table-1', 'gm-2', 'gritty');

        self::assertSame(2, $subscription->release);
        self::assertSame(2, $subscription->version);
        self::assertSame('gm-2', $subscription->adoptedBy);
        self::assertSame('2027-02-01T11:00:00+00:00', $subscription->adoptedAt->format(\DATE_ATOM));
        self::assertSame(['phones', 'gritty.potions', 'gritty.wounds', 'dice'], $this->ids($this->current('table-1')));
        self::assertEquals([new HomebrewAdopted('gritty', 'table-1', 2)], $this->observed->take());
    }

    public function testAnEarlierReleaseIsAdoptedBack(): void
    {
        $this->publish('gritty', ['rest' => 'Rests take a week.']);
        $this->publish('gritty', ['rest' => 'Rests take two weeks.']);
        $this->adoption->adopt('table-1', 'gm-1', 'gritty');

        self::assertSame(1, $this->adoption->adopt('table-1', 'gm-1', 'gritty', 1)->release);
        self::assertSame('Rests take a week.', $this->current('table-1')->rules[0]->text);
    }

    public function testTheRulesAlreadyHeldAreNotPublishedAgain(): void
    {
        $this->publish('gritty', ['rest' => 'Rests take a week.']);
        $this->publish('gritty', ['rest' => 'Rests take two weeks.']);
        $this->publish('gritty', ['rest' => 'Rests take a week.']);
        $this->adoption->adopt('table-1', 'gm-1', 'gritty', 1);

        $subscription = $this->adoption->adopt('table-1', 'gm-1', 'gritty', 3);

        self::assertSame(3, $subscription->release);
        self::assertSame(['gritty.rest'], $subscription->rules);
        self::assertSame(1, $this->current('table-1')->number);
    }

    public function testTheSameReleaseIsNotAdoptedTwice(): void
    {
        $this->publish('gritty', ['rest' => 'Rests take a week.']);
        $this->adoption->adopt('table-1', 'gm-1', 'gritty');
        $this->observed->take();

        $this->assertThrows(HomebrewRefused::class, 'The table table-1 holds the release 1 of the homebrew gritty already.', fn (): mixed => $this->adoption->adopt('table-1', 'gm-1', 'gritty'));
        self::assertSame([], $this->observed->take());
        self::assertSame(1, $this->transactions->runs);
    }

    public function testAnAdoptionIsRefusedWhenItCannotBeMade(): void
    {
        $this->publish('gritty', ['rest' => 'Rests take a week.'], system: 'srd-5');
        $this->rules->publish('table-1', 'gm-1', [new Rule('dice', 'Dice', 'Roll.')], system: 'other');

        $this->assertThrows(HomebrewNotFound::class, 'No homebrew has the identifier missing.', fn (): mixed => $this->adoption->adopt('table-1', 'gm-1', 'missing'));
        $this->assertThrows(HomebrewNotFound::class, 'The homebrew gritty has no release 2.', fn (): mixed => $this->adoption->adopt('table-2', 'gm-1', 'gritty', 2));
        $this->assertThrows(InvalidHomebrew::class, 'The identifier of a table is 1 to 128', fn (): mixed => $this->adoption->adopt('', 'gm-1', 'gritty'));
        $this->assertThrows(InvalidHomebrew::class, 'The identifier of who adopts a homebrew is 1 to 128', fn (): mixed => $this->adoption->adopt('table-1', 'gm 1', 'gritty'));
        $this->assertThrows(InvalidHomebrew::class, 'The identifier of a homebrew is 1 to 48', fn (): mixed => $this->adoption->adopt('table-1', 'gm-1', str_repeat('h', 49)));
        $this->assertThrows(HomebrewRefused::class, 'The table table-1 plays other, the homebrew gritty plays srd-5.', fn (): mixed => $this->adoption->adopt('table-1', 'gm-1', 'gritty'));

        $this->hub->retire('gritty', 'author-1');
        $this->assertThrows(HomebrewRefused::class, 'The homebrew gritty is retired.', fn (): mixed => $this->adoption->adopt('table-2', 'gm-1', 'gritty'));
        self::assertSame([], $this->subscriptions->subscriptions('table-2'));
        self::assertSame(0, $this->transactions->runs);
    }

    public function testATableWithoutSystemTakesThatOfTheRelease(): void
    {
        $this->rules->publish('table-1', 'gm-1', [new Rule('dice', 'Dice', 'Roll.')]);
        $this->publish('gritty', ['rest' => 'Rests take a week.'], system: 'srd-5');
        $this->adoption->adopt('table-1', 'gm-1', 'gritty');

        self::assertSame('srd-5', $this->current('table-1')->system);
    }

    public function testATableOfTheSameSystemAdoptsTheRelease(): void
    {
        $this->rules->publish('table-1', 'gm-1', [new Rule('dice', 'Dice', 'Roll.')], system: 'srd-5');
        $this->publish('gritty', ['rest' => 'Rests take a week.'], system: 'srd-5');

        self::assertSame(1, $this->adoption->adopt('table-1', 'gm-1', 'gritty')->release);
        self::assertSame(['dice', 'gritty.rest'], $this->ids($this->current('table-1')));
    }

    public function testAReleaseWithoutSystemKeepsThatOfTheTable(): void
    {
        $this->rules->publish('table-1', 'gm-1', [new Rule('dice', 'Dice', 'Roll.')], system: 'srd-5');
        $this->publish('gritty', ['rest' => 'Rests take a week.']);
        $this->adoption->adopt('table-1', 'gm-1', 'gritty');

        self::assertSame('srd-5', $this->current('table-1')->system);
    }

    public function testATableFollowsAtMostTheMostHomebrews(): void
    {
        for ($homebrew = 1; $homebrew <= Adoption::MAX_SUBSCRIPTIONS; ++$homebrew) {
            $this->publish('h'.$homebrew, ['rule' => 'Rule '.$homebrew.'.']);
            $this->adoption->adopt('table-1', 'gm-1', 'h'.$homebrew);
        }

        $this->publish('h1', ['rule' => 'Rule one, again.']);
        self::assertSame(2, $this->adoption->adopt('table-1', 'gm-1', 'h1')->release);

        $this->publish('h21', ['rule' => 'Rule 21.']);
        $this->assertThrows(HomebrewRefused::class, 'The table table-1 follows the most homebrews.', fn (): mixed => $this->adoption->adopt('table-1', 'gm-1', 'h21'));
        self::assertCount(20, $this->subscriptions->subscriptions('table-1'));
    }

    public function testWhenTheTableRefusesTheRulesNoSubscriptionIsKept(): void
    {
        $this->publish('gritty', ['rest' => 'Rests take a week.'], variants: ['missing-variant'], system: 'srd-5');
        $rules = new TableRules(new InMemoryRulebookStore(), $this->now, variants: new class implements VariantCatalogue {
            public function has(?string $system, string $variant): bool
            {
                return false;
            }
        });
        $adoption = new Adoption($this->homebrews, $this->subscriptions, $rules, $this->now, $this->transactions, $this->observed);

        $this->assertThrows(InvalidRules::class, 'The game system offers no variant missing-variant.', static fn (): mixed => $adoption->adopt('table-1', 'gm-1', 'gritty'));
        self::assertNull($this->subscriptions->subscription('table-1', 'gritty'));
        self::assertSame(1, $this->transactions->failures);
        self::assertSame([], $this->observed->take());
    }

    public function testWhenTheSubscriptionChangedMeanwhileTheAdoptionFails(): void
    {
        $this->publish('gritty', ['rest' => 'Rests take a week.']);
        $this->subscriptions->save(new Subscription('table-1', 'gritty', 1, $this->now->now(), 'gm-1', 0));
        $this->subscriptions->save(new Subscription('table-1', 'gritty', 1, $this->now->now(), 'gm-1', 1));
        $this->publish('gritty', ['rest' => 'Rests take two weeks.']);
        $stale = new Adoption($this->homebrews, new readonly class($this->subscriptions) implements SubscriptionStore {
            public function __construct(private InMemorySubscriptionStore $inner)
            {
            }

            public function subscription(string $table, string $homebrew): ?Subscription
            {
                return $this->inner->subscription($table, $homebrew)?->withVersion(1);
            }

            public function subscriptions(string $table): array
            {
                return $this->inner->subscriptions($table);
            }

            public function save(Subscription $subscription): Subscription
            {
                return $this->inner->save($subscription);
            }

            public function remove(Subscription $subscription): void
            {
                $this->inner->remove($subscription);
            }
        }, $this->rules, $this->now, $this->transactions);

        $this->assertThrows(HomebrewConflict::class, 'The subscription of the table table-1 to the homebrew gritty changed since it was read.', static fn (): mixed => $stale->adopt('table-1', 'gm-1', 'gritty'));
        self::assertSame(1, $this->transactions->failures);
        self::assertSame(1, $this->subscriptions->subscription('table-1', 'gritty')?->release);
    }

    public function testDroppingAHomebrewTakesItsRulesOut(): void
    {
        $this->rules->publish('table-1', 'gm-1', [new Rule('phones', 'Phones', 'Phones in the bag.')], ['flanking']);
        $this->publish('gritty', ['rest' => 'Rests take a week.', 'potions' => 'Potions heal half.'], variants: ['slow-healing']);
        $this->publish('other', ['dice' => 'Roll in the open.']);
        $this->adoption->adopt('table-1', 'gm-1', 'gritty');
        $this->adoption->adopt('table-1', 'gm-1', 'other');

        $this->observed->take();

        $this->adoption->drop('table-1', 'gm-2', 'gritty');

        $current = $this->current('table-1');
        self::assertSame(['phones', 'other.dice'], $this->ids($current));
        self::assertSame(['flanking', 'slow-healing'], $current->variants);
        self::assertSame('Dropped the homebrew gritty.', $current->note);
        self::assertSame('gm-2', $current->publishedBy);
        self::assertNull($this->subscriptions->subscription('table-1', 'gritty'));
        self::assertNotNull($this->subscriptions->subscription('table-1', 'other'));
        self::assertEquals([new HomebrewDropped('gritty', 'table-1')], $this->observed->take());
        self::assertSame(3, $this->transactions->runs);
    }

    public function testDroppingKeepsTheSystemOfTheTable(): void
    {
        $this->rules->publish('table-1', 'gm-1', [new Rule('phones', 'Phones', 'Phones in the bag.')], system: 'srd-5');
        $this->publish('gritty', ['rest' => 'Rests take a week.']);
        $this->adoption->adopt('table-1', 'gm-1', 'gritty');

        $this->adoption->drop('table-1', 'gm-1', 'gritty');

        self::assertSame('srd-5', $this->current('table-1')->system);
    }

    public function testDroppingAHomebrewWhoseRulesAreGoneOnlyForgetsIt(): void
    {
        $this->rules->publish('table-1', 'gm-1', [new Rule('phones', 'Phones', 'Phones in the bag.')]);
        $this->publish('gritty', ['rest' => 'Rests take a week.']);
        $this->adoption->adopt('table-1', 'gm-1', 'gritty');
        $this->rules->publish('table-1', 'gm-1', [new Rule('phones', 'Phones', 'Phones in the bag.')]);

        $this->adoption->drop('table-1', 'gm-1', 'gritty');

        self::assertSame(3, $this->current('table-1')->number);
        self::assertSame([], $this->subscriptions->subscriptions('table-1'));
    }

    public function testDroppingIsRefusedWhenItCannotBeDone(): void
    {
        $this->publish('gritty', ['rest' => 'Rests take a week.']);
        $this->adoption->adopt('table-1', 'gm-1', 'gritty');
        $this->observed->take();

        $this->assertThrows(HomebrewNotFound::class, 'The table table-2 does not follow the homebrew gritty.', function (): void {
            $this->adoption->drop('table-2', 'gm-1', 'gritty');
        });
        $this->assertThrows(HomebrewRefused::class, 'The table table-1 would hold no rule once the homebrew gritty is dropped.', function (): void {
            $this->adoption->drop('table-1', 'gm-1', 'gritty');
        });
        $this->assertThrows(InvalidHomebrew::class, 'The identifier of a table is 1 to 128', function (): void {
            $this->adoption->drop('a b', 'gm-1', 'gritty');
        });
        $this->assertThrows(InvalidHomebrew::class, 'The identifier of who drops a homebrew is 1 to 128', function (): void {
            $this->adoption->drop('table-1', '', 'gritty');
        });
        $this->assertThrows(InvalidHomebrew::class, 'The identifier of a homebrew is 1 to 48', function (): void {
            $this->adoption->drop('table-1', 'gm-1', str_repeat('h', 49));
        });
        self::assertNotNull($this->subscriptions->subscription('table-1', 'gritty'));
        self::assertSame([], $this->observed->take());
    }

    public function testDroppingAHomebrewKeepsTheRulesOfOneWhoseIdentifierStartsWithIt(): void
    {
        $this->rules->publish('table-1', 'gm-1', [new Rule('phones', 'Phones', 'Phones in the bag.')]);
        $this->publish('grit', ['rest' => 'Rests take a week.']);
        $this->publish('gritty', ['dice' => 'Roll in the open.']);
        $this->adoption->adopt('table-1', 'gm-1', 'grit');
        $this->adoption->adopt('table-1', 'gm-1', 'gritty');

        $this->adoption->drop('table-1', 'gm-1', 'grit');

        self::assertSame(['phones', 'gritty.dice'], $this->ids($this->current('table-1')));
    }

    public function testTheSubscriptionHoldsTheRulesItBrought(): void
    {
        $this->publish('gritty', ['rest' => 'Rests take a week.', 'potions' => 'Potions heal half.']);
        $this->publish('gritty', ['wounds' => 'Wounds linger.']);

        self::assertSame(['gritty.wounds'], $this->adoption->adopt('table-1', 'gm-1', 'gritty')->rules);
        self::assertSame(['gritty.rest', 'gritty.potions'], $this->adoption->adopt('table-1', 'gm-1', 'gritty', 1)->rules);
    }

    public function testAdoptingAndDroppingKeepTheTableRulesUnderTheIdentifierOfTheHomebrew(): void
    {
        $this->rules->publish('table-1', 'gm-1', [new Rule('gritty.house', 'House', 'Our own rule.')]);
        $this->publish('gritty', ['rest' => 'Rests take a week.']);
        $this->publish('gritty', ['potions' => 'Potions heal half.']);

        $this->adoption->adopt('table-1', 'gm-1', 'gritty', 1);
        self::assertSame(['gritty.house', 'gritty.rest'], $this->ids($this->current('table-1')));

        $this->adoption->adopt('table-1', 'gm-1', 'gritty', 2);
        self::assertSame(['gritty.house', 'gritty.potions'], $this->ids($this->current('table-1')));

        $this->adoption->drop('table-1', 'gm-1', 'gritty');
        self::assertSame(['gritty.house'], $this->ids($this->current('table-1')));
    }

    public function testAHomebrewNestedUnderTheIdentifierOfAnotherKeepsItsRules(): void
    {
        $this->rules->publish('table-1', 'gm-1', [new Rule('phones', 'Phones', 'Phones in the bag.')]);
        $this->publish('grit', ['rest' => 'Rests take a week.']);
        $this->publish('grit.ty', ['dice' => 'Roll in the open.']);
        $this->adoption->adopt('table-1', 'gm-1', 'grit');
        $this->adoption->adopt('table-1', 'gm-1', 'grit.ty');
        $this->publish('grit', ['rest' => 'Rests take two weeks.']);

        $this->adoption->adopt('table-1', 'gm-1', 'grit');
        self::assertSame(['phones', 'grit.rest', 'grit.ty.dice'], $this->ids($this->current('table-1')));

        $this->adoption->drop('table-1', 'gm-1', 'grit');
        self::assertSame(['phones', 'grit.ty.dice'], $this->ids($this->current('table-1')));
    }

    public function testAnAdoptionIsRefusedWhenItsRulesCollideWithRulesItDidNotBring(): void
    {
        $this->rules->publish('table-1', 'gm-1', [new Rule('gritty.rest', 'Rest', 'Our own rest.')]);
        $this->publish('gritty', ['rest' => 'Rests take a week.']);
        $this->publish('grit', ['ty.dice' => 'Roll behind a screen.']);
        $this->publish('grit.ty', ['dice' => 'Roll in the open.']);
        $this->rules->publish('table-2', 'gm-1', [new Rule('phones', 'Phones', 'Phones in the bag.')]);
        $this->adoption->adopt('table-2', 'gm-1', 'grit.ty');
        $this->observed->take();

        $this->assertThrows(HomebrewRefused::class, 'The rule gritty.rest of the table table-1 did not come from the homebrew gritty.', fn (): mixed => $this->adoption->adopt('table-1', 'gm-1', 'gritty'));
        $this->assertThrows(HomebrewRefused::class, 'The rule grit.ty.dice of the table table-2 did not come from the homebrew grit.', fn (): mixed => $this->adoption->adopt('table-2', 'gm-1', 'grit'));
        self::assertSame('Our own rest.', $this->current('table-1')->rules[0]->text);
        self::assertSame(['phones', 'grit.ty.dice'], $this->ids($this->current('table-2')));
        self::assertNull($this->subscriptions->subscription('table-1', 'gritty'));
        self::assertNull($this->subscriptions->subscription('table-2', 'grit'));
        self::assertSame([], $this->observed->take());
    }

    public function testADropWithoutObserverWorks(): void
    {
        $this->rules->publish('table-1', 'gm-1', [new Rule('phones', 'Phones', 'Phones in the bag.')]);
        $this->publish('gritty', ['rest' => 'Rests take a week.']);
        $adoption = new Adoption($this->homebrews, $this->subscriptions, $this->rules, $this->now);
        $adoption->adopt('table-1', 'gm-1', 'gritty');

        $adoption->drop('table-1', 'gm-1', 'gritty');

        self::assertSame(['phones'], $this->ids($this->current('table-1')));
        self::assertNull($this->subscriptions->subscription('table-1', 'gritty'));
    }

    public function testDroppingIsRefusedForATableWithoutRules(): void
    {
        $this->publish('gritty', ['rest' => 'Rests take a week.']);
        $this->subscriptions->save(new Subscription('table-9', 'gritty', 1, $this->now->now(), 'gm-1'));

        $this->assertThrows(HomebrewRefused::class, 'The table table-9 would hold no rule once the homebrew gritty is dropped.', function (): void {
            $this->adoption->drop('table-9', 'gm-1', 'gritty');
        });
    }

    public function testATableWithOnlyVariantsLeftDropsAHomebrew(): void
    {
        $this->rules->publish('table-1', 'gm-1', [], ['flanking']);
        $this->publish('gritty', ['rest' => 'Rests take a week.']);
        $this->adoption->adopt('table-1', 'gm-1', 'gritty');

        $this->adoption->drop('table-1', 'gm-1', 'gritty');

        self::assertSame([], $this->current('table-1')->rules);
        self::assertSame(['flanking'], $this->current('table-1')->variants);
    }

    public function testTheSubscriptionsSayWhereTheTableStands(): void
    {
        $this->publish('current', ['rule' => 'Current.']);
        $this->publish('later', ['rule' => 'Later.']);
        $this->publish('retired', ['rule' => 'Retired.']);
        $this->publish('gone', ['rule' => 'Gone.']);
        foreach (['current', 'later', 'retired', 'gone'] as $homebrew) {
            $this->adoption->adopt('table-1', 'gm-1', $homebrew);
        }

        $this->publish('later', ['rule' => 'Later, changed.'], variants: ['flanking']);
        $this->hub->retire('retired', 'author-1');
        $this->subscriptions->save($this->subscriptions->subscription('table-1', 'gone')?->adopting(7, $this->now->now(), 'gm-1', ['gone.rule']) ?? self::fail('The table follows gone.'));

        $views = $this->adoption->subscriptions('table-1');
        $byHomebrew = array_combine(array_map(static fn (SubscriptionView $view): string => $view->subscription->homebrew, $views), $views);

        self::assertSame(['current', 'gone', 'later', 'retired'], array_keys($byHomebrew));
        self::assertSame(SubscriptionState::UpToDate, $byHomebrew['current']->state);
        self::assertSame(1, $byHomebrew['current']->latest);
        self::assertSame('Gritty healing', $byHomebrew['current']->title);
        self::assertNull($byHomebrew['current']->changes);
        self::assertSame(SubscriptionState::UpdateAvailable, $byHomebrew['later']->state);
        self::assertSame(2, $byHomebrew['later']->latest);
        self::assertNotNull($byHomebrew['later']->changes);
        self::assertSame(1, $byHomebrew['later']->changes->from);
        self::assertSame(2, $byHomebrew['later']->changes->to);
        self::assertSame(['flanking'], $byHomebrew['later']->changes->variantsAdded);
        self::assertSame(SubscriptionState::Retired, $byHomebrew['retired']->state);
        self::assertSame(1, $byHomebrew['retired']->latest);
        self::assertSame('Gritty healing', $byHomebrew['retired']->title);
        self::assertNull($byHomebrew['retired']->changes);
        self::assertSame(SubscriptionState::Retired, $byHomebrew['gone']->state);
        self::assertSame(1, $byHomebrew['gone']->latest);
        self::assertNull($byHomebrew['gone']->changes);
        self::assertSame([], $this->adoption->subscriptions('table-2'));
        $this->assertThrows(InvalidHomebrew::class, 'The identifier of a table is 1 to 128', fn (): mixed => $this->adoption->subscriptions('a b'));
    }

    public function testASubscriptionToAHomebrewNoLongerFoundIsRetired(): void
    {
        $this->subscriptions->save(new Subscription('table-1', 'vanished', 1, $this->now->now(), 'gm-1'));

        $view = $this->adoption->subscriptions('table-1')[0];

        self::assertSame(SubscriptionState::Retired, $view->state);
        self::assertNull($view->latest);
        self::assertNull($view->title);
    }

    public function testTheSubscriptionStoreRefusesWhatIsStale(): void
    {
        $kept = $this->subscriptions->save(new Subscription('table-1', 'gritty', 1, $this->now->now(), 'gm-1'));

        $this->assertThrows(HomebrewConflict::class, 'The subscription of the table table-1 to the homebrew gritty changed since it was read.', fn (): mixed => $this->subscriptions->save(new Subscription('table-1', 'gritty', 1, $this->now->now(), 'gm-1')));
        $this->assertThrows(HomebrewConflict::class, 'The subscription of the table table-1 to the homebrew gritty changed since it was read.', function () use ($kept): void {
            $this->subscriptions->remove($kept->withVersion(0));
        });
        $this->assertThrows(HomebrewConflict::class, 'The subscription of the table table-2 to the homebrew gritty changed since it was read.', function (): void {
            $this->subscriptions->remove(new Subscription('table-2', 'gritty', 1, $this->now->now(), 'gm-1', 1));
        });
        $this->subscriptions->remove($kept);
        self::assertNull($this->subscriptions->subscription('table-1', 'gritty'));
    }

    public function testAnAdoptionWithoutTransactionsNorObserverWorks(): void
    {
        $this->publish('gritty', ['rest' => 'Rests take a week.']);
        $adoption = new Adoption($this->homebrews, $this->subscriptions, $this->rules, $this->now);

        self::assertSame(1, $adoption->adopt('table-1', 'gm-1', 'gritty')->version);
        self::assertSame(42, new NoTransactions()->run(static fn (): int => 42));
    }

    /**
     * @param array<string, string> $rules    by identifier
     * @param list<string>          $variants
     */
    private function publish(string $homebrew, array $rules, array $variants = [], ?string $system = null): Homebrew
    {
        $list = [];
        foreach ($rules as $id => $text) {
            $list[] = new Rule($id, ucfirst($id), $text, 'healing');
        }

        return $this->hub->publish($homebrew, 'author-1', new Draft('Gritty healing', $list, Licence::Attribution, $variants, $system));
    }

    private function current(string $table): RulebookVersion
    {
        return $this->rules->rulebook($table)->current ?? self::fail('The table has rules.');
    }

    /**
     * @return list<string>
     */
    private function ids(RulebookVersion $version): array
    {
        return array_map(static fn (Rule $rule): string => $rule->id, $version->rules);
    }

    /**
     * @param class-string<Throwable> $class
     * @param non-empty-string        $message
     * @param callable(): mixed       $call
     */
    private function assertThrows(string $class, string $message, callable $call): void
    {
        try {
            $call();
        } catch (Throwable $throwable) {
            self::assertInstanceOf($class, $throwable);
            self::assertStringStartsWith($message, $throwable->getMessage());

            return;
        }

        self::fail(\sprintf('%s is thrown.', $class));
    }
}
