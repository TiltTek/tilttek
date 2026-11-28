<?php

declare(strict_types=1);

namespace Tilttek\HomebrewHub\Tests\Benchmark;

use DateTimeImmutable;
use DateTimeZone;
use Symfony\Component\Clock\MockClock;
use Tilttek\HomebrewHub\Adoption;
use Tilttek\HomebrewHub\Codec\DraftJson;
use Tilttek\HomebrewHub\Draft;
use Tilttek\HomebrewHub\HomebrewHub;
use Tilttek\HomebrewHub\HomebrewSearch;
use Tilttek\HomebrewHub\Licence;
use Tilttek\HomebrewHub\Store\InMemoryHomebrewStore;
use Tilttek\HomebrewHub\Store\InMemorySubscriptionStore;
use Tilttek\TableRules\Rule;
use Tilttek\TableRules\Store\InMemoryRulebookStore;
use Tilttek\TableRules\TableRules;

/**
 * What a hub asks of the library: a page of the most endorsed among 1 000 homebrews, the update a table sees of a
 * homebrew of 100 rules, and the adoption of its next release into a table's rules, at the bounds of a version.
 */
final readonly class HomebrewHubBench
{
    private HomebrewHub $hub;

    private Adoption $adoption;

    private string $document;

    public function __construct()
    {
        $clock = new MockClock(new DateTimeImmutable('2027-02-01 10:00:00', new DateTimeZone('UTC')));
        $store = new InMemoryHomebrewStore();
        $this->hub = new HomebrewHub($store, $clock);
        for ($homebrew = 1; $homebrew <= 1_000; ++$homebrew) {
            $this->hub->publish('h'.$homebrew, 'author-'.($homebrew % 50), new Draft('Homebrew '.$homebrew, [new Rule('rule', 'Rule', 'Text '.$homebrew.'.')], Licence::Attribution, system: 0 === $homebrew % 2 ? 'srd-5' : 'other', tags: ['t'.($homebrew % 10)]));
            for ($member = 0; $member < $homebrew % 7; ++$member) {
                $this->hub->endorse('h'.$homebrew, 'member-'.$member);
            }
        }

        $this->hub->publish('big', 'author-1', $this->big(1));
        $this->adoption = new Adoption($store, new InMemorySubscriptionStore(), new TableRules(new InMemoryRulebookStore(), $clock), $clock);
        $this->adoption->adopt('table-1', 'gm-1', 'big');

        $this->hub->publish('big', 'author-1', $this->big(2));
        $this->document = new DraftJson()->encode($this->big(3));
    }

    public function benchAPageOfTheMostEndorsed(): void
    {
        $this->hub->search(new HomebrewSearch(system: 'srd-5', limit: 20));
    }

    public function benchTheUpdateATableSees(): void
    {
        $this->adoption->subscriptions('table-1');
    }

    public function benchADraftDocumentRead(): void
    {
        new DraftJson()->decode($this->document);
    }

    private function big(int $release): Draft
    {
        $rules = [];
        for ($rule = 1; $rule <= 100; ++$rule) {
            $lines = [];
            for ($line = 1; $line <= 9; ++$line) {
                $lines[] = \sprintf('Line %d of rule %d, release %d.', $line, $rule, 0 === $rule % 3 ? $release : 1);
            }

            $rules[] = new Rule('r'.$rule, 'Rule '.$rule, implode("\n", $lines));
        }

        return new Draft('Big homebrew', $rules, Licence::Attribution);
    }
}
