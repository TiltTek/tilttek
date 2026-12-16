<?php

declare(strict_types=1);

namespace Tilttek\HomebrewHub;

use Psr\Clock\ClockInterface;
use Tilttek\HomebrewHub\Contract\HomebrewObserver;
use Tilttek\HomebrewHub\Contract\HomebrewStore;
use Tilttek\HomebrewHub\Contract\SubscriptionStore;
use Tilttek\HomebrewHub\Contract\Transactions;
use Tilttek\HomebrewHub\Event\HomebrewAdopted;
use Tilttek\HomebrewHub\Event\HomebrewDropped;
use Tilttek\HomebrewHub\Exception\HomebrewConflict;
use Tilttek\HomebrewHub\Exception\HomebrewNotFound;
use Tilttek\HomebrewHub\Exception\HomebrewRefused;
use Tilttek\HomebrewHub\Exception\InvalidHomebrew;
use Tilttek\HomebrewHub\Internal\Identifier;
use Tilttek\HomebrewHub\Store\NoTransactions;
use Tilttek\HomebrewHub\View\SubscriptionState;
use Tilttek\HomebrewHub\View\SubscriptionView;
use Tilttek\TableRules\Diff\RulebookDiffer;
use Tilttek\TableRules\Exception\TableRulesException;
use Tilttek\TableRules\Rule;
use Tilttek\TableRules\RulebookVersion;
use Tilttek\TableRules\TableRules;

/**
 * A table's homebrews: a table adopts a release of a homebrew into its rules, kept by `tilttek/table-rules`, follows
 * it, sees when a later release is out and what it changes, adopts that one in turn, or drops the homebrew.
 *
 * The rules of a homebrew join the table's rules under the identifier of the homebrew, a dot, then their own: the
 * rules of the table and those of other homebrews stay as they are. The subscription keeps the identifiers of the rules
 * it brought, and only those are replaced or taken out: an identifier alone would mix the homebrew `grit` up with
 * `grit.ty`, or with a rule the table named `grit.rest` itself. A release adopted again in place of another takes the
 * place of the rules it brought; the variants it brings join those the table chose, and its game system is the
 * table's when the table names none. Every adoption publishes a version of the table's rules that each player accepts
 * anew.
 *
 * The service trusts its caller to say who may change the table's rules: its game master, as a rule.
 */
final readonly class Adoption
{
    /** The most homebrews a table follows. */
    public const int MAX_SUBSCRIPTIONS = 20;

    private RulebookDiffer $differ;

    public function __construct(
        private HomebrewStore $homebrews,
        private SubscriptionStore $subscriptions,
        private TableRules $rules,
        private ClockInterface $clock,
        private Transactions $transactions = new NoTransactions(),
        private ?HomebrewObserver $observer = null,
    ) {
        $this->differ = new RulebookDiffer();
    }

    /**
     * Adopts a release of the homebrew into the table's rules — the latest when none is given — and follows the
     * homebrew; the table's rules and its subscription are kept together, or neither.
     *
     * @param string $by      the identifier of who changes the table's rules
     * @param ?int   $release the number of the release, the latest when null
     *
     * @throws InvalidHomebrew     when an identifier is not one
     * @throws HomebrewNotFound    when no homebrew has the identifier, or it has no release of the number
     * @throws HomebrewRefused     when the homebrew is retired, the table holds that release already, follows the most
     *                             homebrews, plays another game system than the release, or holds a rule of the
     *                             identifier of one the release brings that the subscription did not bring
     * @throws HomebrewConflict    when the subscription changed since it was read
     * @throws TableRulesException when the table's rules refuse the new version: too many rules, a variant the game
     *                             system does not offer, a rulebook changed meanwhile
     */
    public function adopt(string $table, string $by, string $homebrew, ?int $release = null): Subscription
    {
        Identifier::check($table, 'a table');
        Identifier::check($by, 'who adopts a homebrew');
        $found = $this->homebrew($homebrew);
        $adopted = null === $release ? $found->latest() : ($found->release($release) ?? throw HomebrewNotFound::release($homebrew, $release));
        if ($found->isRetired()) {
            throw HomebrewRefused::because(\sprintf('The homebrew %s is retired.', $homebrew));
        }

        $subscription = $this->subscriptions->subscription($table, $homebrew);
        if ($subscription instanceof Subscription && $subscription->release === $adopted->number()) {
            throw HomebrewRefused::because(\sprintf('The table %s holds the release %d of the homebrew %s already.', $table, $adopted->number(), $homebrew));
        }

        if (!$subscription instanceof Subscription && \count($this->subscriptions->subscriptions($table)) >= self::MAX_SUBSCRIPTIONS) {
            throw HomebrewRefused::because(\sprintf('The table %s follows the most homebrews.', $table));
        }

        $current = $this->rules->rulebook($table)->current;
        $system = $current?->system;
        if (null !== $adopted->system() && null !== $system && $adopted->system() !== $system) {
            throw HomebrewRefused::because(\sprintf('The table %s plays %s, the homebrew %s plays %s.', $table, $system, $homebrew, $adopted->system()));
        }

        $held = $subscription->rules ?? [];
        $brought = array_map(static fn (Rule $rule): Rule => new Rule($homebrew.'.'.$rule->id, $rule->title, $rule->text, $rule->category), $adopted->rules());
        foreach ($current->rules ?? [] as $rule) {
            if (!\in_array($rule->id, $held, true) && array_any($brought, static fn (Rule $new): bool => $new->id === $rule->id)) {
                throw HomebrewRefused::because(\sprintf('The rule %s of the table %s did not come from the homebrew %s.', $rule->id, $table, $homebrew));
            }
        }

        $rules = $this->merged($current->rules ?? [], $held, $brought);
        $chosen = $current->variants ?? [];
        $variants = [...$chosen, ...array_diff($adopted->variants(), $chosen)];
        $note = \sprintf('Adopted the release %d of the homebrew %s (%s).', $adopted->number(), $found->title, $homebrew);
        $now = $this->clock->now();
        $ids = array_map(static fn (Rule $rule): string => $rule->id, $brought);
        $next = $subscription instanceof Subscription ? $subscription->adopting($adopted->number(), $now, $by, $ids) : new Subscription($table, $homebrew, $adopted->number(), $now, $by, rules: $ids);

        $system ??= $adopted->system();
        $kept = $this->transactions->run(function () use ($table, $by, $rules, $variants, $system, $note, $current, $next): Subscription {
            $this->publish($table, $by, $rules, $variants, $system, $note, $current);

            return $this->subscriptions->save($next);
        });

        $this->observer?->notify(new HomebrewAdopted($homebrew, $table, $adopted->number()));

        return $kept;
    }

    /**
     * Stops following the homebrew and takes its rules out of the table's rules; the variants it brought stay, for the
     * game master to drop with `tilttek/table-rules`. The table's rules and its subscription are kept together, or
     * neither.
     *
     * @param string $by the identifier of who changes the table's rules
     *
     * @throws InvalidHomebrew     when an identifier is not one
     * @throws HomebrewNotFound    when the table does not follow the homebrew
     * @throws HomebrewRefused     when the table would hold neither rule nor variant
     * @throws HomebrewConflict    when the subscription changed since it was read
     * @throws TableRulesException when the table's rules refuse the new version
     */
    public function drop(string $table, string $by, string $homebrew): void
    {
        Identifier::check($table, 'a table');
        Identifier::check($by, 'who drops a homebrew');
        Identifier::check($homebrew, 'a homebrew', Homebrew::MAX_ID);
        $subscription = $this->subscriptions->subscription($table, $homebrew) ?? throw HomebrewNotFound::subscription($table, $homebrew);
        $current = $this->rules->rulebook($table)->current;
        $system = $current?->system;
        $rules = $this->merged($current->rules ?? [], $subscription->rules, []);
        $variants = $current->variants ?? [];
        if ([] === $rules && [] === $variants) {
            throw HomebrewRefused::because(\sprintf('The table %s would hold no rule once the homebrew %s is dropped.', $table, $homebrew));
        }

        $note = \sprintf('Dropped the homebrew %s.', $homebrew);
        $this->transactions->run(function () use ($table, $by, $rules, $variants, $system, $current, $note, $subscription): void {
            $this->publish($table, $by, $rules, $variants, $system, $note, $current);
            $this->subscriptions->remove($subscription);
        });

        $this->observer?->notify(new HomebrewDropped($homebrew, $table));
    }

    /**
     * The homebrews the table follows, each with where the table stands and what a later release changes.
     *
     * @return list<SubscriptionView>
     *
     * @throws InvalidHomebrew when the identifier is not one
     */
    public function subscriptions(string $table): array
    {
        Identifier::check($table, 'a table');

        return array_map($this->view(...), $this->subscriptions->subscriptions($table));
    }

    /**
     * @throws InvalidHomebrew  when the identifier is not one
     * @throws HomebrewNotFound when no homebrew has it
     */
    private function homebrew(string $id): Homebrew
    {
        return $this->homebrews->homebrew(Identifier::check($id, 'a homebrew', Homebrew::MAX_ID)) ?? throw HomebrewNotFound::homebrew($id);
    }

    private function view(Subscription $subscription): SubscriptionView
    {
        $homebrew = $this->homebrews->homebrew($subscription->homebrew);
        if (!$homebrew instanceof Homebrew) {
            return new SubscriptionView($subscription, SubscriptionState::Retired);
        }

        $latest = $homebrew->latest();
        $adopted = $homebrew->release($subscription->release);
        if ($homebrew->isRetired() || !$adopted instanceof Release) {
            return new SubscriptionView($subscription, SubscriptionState::Retired, $latest->number(), $homebrew->title);
        }

        if ($latest->number() === $adopted->number()) {
            return new SubscriptionView($subscription, SubscriptionState::UpToDate, $latest->number(), $homebrew->title);
        }

        return new SubscriptionView(
            $subscription,
            SubscriptionState::UpdateAvailable,
            $latest->number(),
            $homebrew->title,
            $this->differ->diff($adopted->version, $latest->version),
        );
    }

    /**
     * The table's rules with those of the homebrew in place of the ones it brought before: where the first of those
     * stood, or after the others when it brought none.
     *
     * @param list<Rule>   $rules   the table's rules
     * @param list<string> $held    the identifiers of the rules the subscription brought before
     * @param list<Rule>   $brought the rules of the release, under the identifier of the homebrew
     *
     * @return list<Rule>
     */
    private function merged(array $rules, array $held, array $brought): array
    {
        $merged = [];
        $placed = false;
        foreach ($rules as $rule) {
            if (!\in_array($rule->id, $held, true)) {
                $merged[] = $rule;
            } elseif (!$placed) {
                array_push($merged, ...$brought);
                $placed = true;
            }
        }

        return $placed ? $merged : [...$merged, ...$brought];
    }

    /**
     * Publishes the table's rules, unless they are those that hold already.
     *
     * @param list<Rule>   $rules
     * @param list<string> $variants
     *
     * @throws TableRulesException when the table's rules refuse the new version
     */
    private function publish(string $table, string $by, array $rules, array $variants, ?string $system, string $note, ?RulebookVersion $current): void
    {
        if ($current instanceof RulebookVersion) {
            $candidate = new RulebookVersion($current->number, $rules, $current->publishedAt, $by, $variants, $system);
            if ($candidate->sameRulesAs($current)) {
                return;
            }
        }

        $this->rules->publish($table, $by, $rules, $variants, $system, $note);
    }
}
