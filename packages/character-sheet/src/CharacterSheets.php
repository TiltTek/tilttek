<?php

declare(strict_types=1);

namespace Tilttek\CharacterSheet;

use Tilttek\CharacterSheet\Contract\RuleBook;
use Tilttek\CharacterSheet\Contract\SheetObserver;
use Tilttek\CharacterSheet\Contract\SheetStore;
use Tilttek\CharacterSheet\Event\CampaignJoined;
use Tilttek\CharacterSheet\Event\CampaignLeft;
use Tilttek\CharacterSheet\Event\SheetChanged;
use Tilttek\CharacterSheet\Event\SheetCreated;
use Tilttek\CharacterSheet\Event\SheetDeleted;
use Tilttek\CharacterSheet\Event\SheetEvent;
use Tilttek\CharacterSheet\Exception\InvalidFormula;
use Tilttek\CharacterSheet\Exception\InvalidSheet;
use Tilttek\CharacterSheet\Exception\SheetConflict;
use Tilttek\CharacterSheet\Exception\SheetNotFound;
use Tilttek\CharacterSheet\Exception\SheetRefused;
use Tilttek\CharacterSheet\Internal\Identifier;
use Tilttek\CharacterSheet\Internal\Text;
use Tilttek\CharacterSheet\View\ComputedSheet;
use Tilttek\CharacterSheet\View\Pool;

/**
 * The sheets of an application: created by their owner against the rules of a system, changed within the bounds of
 * that system, computed, joined to campaigns that keep fields of their own, and erased.
 *
 * Each change reads the sheet, checks it, keeps it at the next version and tells the observer once; a change that
 * changes nothing keeps and tells nothing. Who may change a sheet — its owner, the game master of a campaign it joined —
 * is the application's to check before calling. The service keeps no state between calls.
 */
final readonly class CharacterSheets
{
    /** The most charges spent or restored at once. */
    public const int MAX_CHARGES = 1_000;

    public function __construct(
        private SheetStore $store,
        private RuleBook $rules,
        private ?SheetObserver $observer = null,
        private SheetCalculator $calculator = new SheetCalculator(),
    ) {
    }

    /**
     * Creates a sheet with a value for every attribute of the system, each within its bounds.
     *
     * @param array<string, int> $attributes by key
     *
     * @throws SheetNotFound when no rules are known for the system
     * @throws InvalidSheet  when a value is out of its shape
     * @throws SheetRefused  when an attribute of the system is missing, one is not of the system, a value or the level
     *                       is beyond what the rules allow
     * @throws SheetConflict when a sheet has the identifier
     */
    public function create(string $id, string $owner, string $system, string $name, array $attributes, int $level = 1): CharacterSheet
    {
        $rules = $this->rulesOf($system);
        $sheet = new CharacterSheet($id, $owner, $system, $name, $attributes, $level);

        foreach ($rules->system->attributes() as $attribute) {
            if (!\array_key_exists($attribute->key, $attributes)) {
                throw SheetRefused::because(\sprintf('The sheet %s has no value for the attribute "%s" of its system.', $id, $attribute->key));
            }
        }

        foreach ($attributes as $key => $value) {
            $this->checkAttribute($rules, $id, $key, $value);
        }

        $this->checkLevel($rules, $level);
        $kept = $this->store->save($sheet);
        $this->tell(new SheetCreated($id, $owner));

        return $kept;
    }

    /**
     * @throws SheetNotFound when no sheet has the identifier
     */
    public function get(string $id): CharacterSheet
    {
        return $this->store->sheet($id) ?? throw SheetNotFound::sheet($id);
    }

    /**
     * The sheet computed by the rules of its system.
     *
     * @param array<string, int> $adjustments added to attributes before anything is derived, by attribute
     *
     * @throws SheetNotFound  when no sheet has the identifier, or no rules are known for its system
     * @throws InvalidSheet   when an adjustment is for an attribute the sheet does not hold or out of its bounds
     * @throws InvalidFormula when a formula divides by zero or goes beyond its bounds
     */
    public function compute(string $id, array $adjustments = []): ComputedSheet
    {
        $sheet = $this->get($id);

        return $this->calculator->compute($sheet, $this->rulesOf($sheet->system), $adjustments);
    }

    /**
     * @throws SheetNotFound
     * @throws InvalidSheet  when the name is not one
     */
    public function rename(string $id, string $name): CharacterSheet
    {
        $sheet = $this->get($id);

        return $this->keep($sheet, $sheet->with(name: $name), Change::Name);
    }

    /**
     * @throws SheetNotFound
     * @throws SheetRefused  when the attribute is not of the system or the value beyond its bounds
     */
    public function setAttribute(string $id, string $key, int $value): CharacterSheet
    {
        $sheet = $this->get($id);
        $this->checkAttribute($this->rulesOf($sheet->system), $id, $key, $value);

        return $this->keep($sheet, $sheet->with(attributes: array_replace($sheet->attributes, [$key => $value])), Change::Attribute);
    }

    /**
     * Sets the level; the charges spent are kept, and a pool never has fewer than 0 left.
     *
     * @throws SheetNotFound
     * @throws SheetRefused  when the level is beyond what the rules allow
     */
    public function setLevel(string $id, int $level): CharacterSheet
    {
        $sheet = $this->get($id);
        $this->checkLevel($this->rulesOf($sheet->system), $level);

        return $this->keep($sheet, $sheet->with(level: $level), Change::Level);
    }

    /**
     * Adds an item last, or replaces the item of its identifier where it is.
     *
     * @throws SheetNotFound
     * @throws InvalidSheet  when the sheet would hold too many items
     */
    public function putItem(string $id, Item $item): CharacterSheet
    {
        $sheet = $this->get($id);

        return $this->keep($sheet, $sheet->with(items: [...$sheet->items, $item->id => $item]), Change::Equipment);
    }

    /**
     * @throws SheetNotFound
     * @throws SheetRefused  when the sheet has no such item
     */
    public function equip(string $id, string $item, bool $equipped = true): CharacterSheet
    {
        $sheet = $this->get($id);
        $one = $sheet->item($item) ?? throw SheetRefused::because(\sprintf('The sheet %s has no item %s.', $id, $item));

        return $this->keep($sheet, $sheet->with(items: [...$sheet->items, $item => $one->withEquipped($equipped)]), Change::Equipment);
    }

    /**
     * @throws SheetNotFound
     * @throws SheetRefused  when the sheet has no such item
     */
    public function removeItem(string $id, string $item): CharacterSheet
    {
        $sheet = $this->get($id);
        if (!$sheet->item($item) instanceof Item) {
            throw SheetRefused::because(\sprintf('The sheet %s has no item %s.', $id, $item));
        }

        $items = $sheet->items;
        unset($items[$item]);

        return $this->keep($sheet, $sheet->with(items: $items), Change::Equipment);
    }

    /**
     * Spends charges from a pool: a use of an ability, a spell slot, hit points lost.
     *
     * @throws SheetNotFound
     * @throws InvalidSheet   when the charges are not 1 to 1 000
     * @throws SheetRefused   when the value is not a pool of the rules, or fewer charges are left
     * @throws InvalidFormula when the formula of the pool cannot be computed
     */
    public function spend(string $id, string $pool, int $charges = 1): CharacterSheet
    {
        $sheet = $this->get($id);
        $rules = $this->rulesOf($sheet->system);
        $this->checkCharges($charges);
        $remaining = $this->pool($sheet, $rules, $pool)->remaining();

        if ($charges > $remaining) {
            throw SheetRefused::because(\sprintf('The pool "%s" of the sheet %s has %d charges left, fewer than %d.', $pool, $id, $remaining, $charges));
        }

        return $this->keep($sheet, $sheet->with(spent: [...$sheet->spent, $pool => ($sheet->spent[$pool] ?? 0) + $charges]), Change::Charges);
    }

    /**
     * Restores charges to a pool, every one spent when no number is given: a rest, healing.
     *
     * @throws SheetNotFound
     * @throws InvalidSheet   when the charges are not 1 to 1 000
     * @throws SheetRefused   when the value is not a pool of the rules
     * @throws InvalidFormula when the formula of the pool cannot be computed
     */
    public function restore(string $id, string $pool, ?int $charges = null): CharacterSheet
    {
        $sheet = $this->get($id);
        $rules = $this->rulesOf($sheet->system);
        if (null !== $charges) {
            $this->checkCharges($charges);
        }

        $this->pool($sheet, $rules, $pool);
        $spent = $sheet->spent;

        if (null === $charges || !isset($spent[$pool]) || $spent[$pool] <= $charges) {
            unset($spent[$pool]);
        } else {
            $spent[$pool] -= $charges;
        }

        return $this->keep($sheet, $sheet->with(spent: $spent), Change::Charges);
    }

    /**
     * Joins the sheet to a campaign, with no field yet.
     *
     * @throws SheetNotFound
     * @throws InvalidSheet  when the campaign is not an identifier, or the sheet would join too many
     * @throws SheetRefused  when the sheet already joined it
     */
    public function join(string $id, string $campaign): CharacterSheet
    {
        $sheet = $this->get($id);
        if ($sheet->joined($campaign)) {
            throw SheetRefused::because(\sprintf('The sheet %s already joined the campaign %s.', $id, $campaign));
        }

        $kept = $this->store->save($sheet->with(campaigns: [...$sheet->campaigns, $campaign => []]));
        $this->tell(new CampaignJoined($id, $campaign));

        return $kept;
    }

    /**
     * Takes the sheet out of a campaign, and erases the fields that campaign kept on it.
     *
     * @throws SheetNotFound
     * @throws SheetRefused  when the sheet did not join it
     */
    public function leave(string $id, string $campaign): CharacterSheet
    {
        $sheet = $this->joinedSheet($id, $campaign);
        $campaigns = $sheet->campaigns;
        unset($campaigns[$campaign]);
        $kept = $this->store->save($sheet->with(campaigns: $campaigns));
        $this->tell(new CampaignLeft($id, $campaign));

        return $kept;
    }

    /**
     * Sets a field a campaign keeps on the sheet — a faction, a downtime count, a note of the game master —, or erases
     * it when the value is null.
     *
     * @throws SheetNotFound
     * @throws InvalidSheet  when the key or the value is out of its shape, or the campaign would keep too many fields
     * @throws SheetRefused  when the sheet did not join the campaign
     */
    public function setField(string $id, string $campaign, string $key, string|int|bool|null $value): CharacterSheet
    {
        $sheet = $this->joinedSheet($id, $campaign);
        Text::key($key, 'a field');
        $fields = $sheet->campaigns[$campaign];

        if (null === $value) {
            unset($fields[$key]);
        } else {
            $fields[$key] = $value;
        }

        return $this->keep($sheet, $sheet->with(campaigns: [...$sheet->campaigns, $campaign => $fields]), Change::Field);
    }

    /**
     * Erases the sheet, with its equipment and the fields of every campaign.
     *
     * @throws SheetNotFound
     */
    public function delete(string $id): void
    {
        $this->store->delete($this->get($id));
        $this->tell(new SheetDeleted($id));
    }

    /**
     * @throws SheetNotFound
     */
    private function rulesOf(string $system): SheetRules
    {
        return $this->rules->rules($system) ?? throw SheetNotFound::rules($system);
    }

    /**
     * @throws SheetNotFound
     * @throws SheetRefused
     */
    private function joinedSheet(string $id, string $campaign): CharacterSheet
    {
        $sheet = $this->get($id);
        if (!$sheet->joined(Identifier::check($campaign, 'a campaign'))) {
            throw SheetRefused::because(\sprintf('The sheet %s did not join the campaign %s.', $id, $campaign));
        }

        return $sheet;
    }

    /**
     * @param int|string $key an integer for a key such as "1", which PHP makes a number of in an array
     *
     * @throws SheetRefused
     */
    private function checkAttribute(SheetRules $rules, string $id, int|string $key, int $value): void
    {
        $key = (string) $key;

        if (!$rules->system->hasAttribute($key)) {
            throw SheetRefused::because(\sprintf('The system of the sheet %s has no attribute "%s".', $id, $key));
        }

        $attribute = $rules->system->attribute($key);
        if (!$attribute->allows($value)) {
            throw SheetRefused::because(\sprintf('The attribute "%s" is %s to %s, not %d.', $key, $attribute->minimum ?? 'any', $attribute->maximum ?? 'any', $value));
        }
    }

    /**
     * @throws SheetRefused
     */
    private function checkLevel(SheetRules $rules, int $level): void
    {
        if ($level > $rules->maxLevel) {
            throw SheetRefused::because(\sprintf('The rules of the system %s go to level %d.', $rules->systemKey(), $rules->maxLevel));
        }
    }

    /**
     * @throws InvalidSheet
     */
    private function checkCharges(int $charges): void
    {
        if ($charges < 1 || $charges > self::MAX_CHARGES) {
            throw InvalidSheet::because(\sprintf('Charges are spent or restored 1 to %d at once.', self::MAX_CHARGES));
        }
    }

    /**
     * @throws SheetRefused
     * @throws InvalidFormula
     */
    private function pool(CharacterSheet $sheet, SheetRules $rules, string $pool): Pool
    {
        if (!$rules->isPool($pool)) {
            throw SheetRefused::because(\sprintf('The rules of the system %s have no pool "%s".', $rules->systemKey(), $pool));
        }

        return $this->calculator->compute($sheet, $rules)->pools[$pool];
    }

    /**
     * @throws SheetConflict
     */
    private function keep(CharacterSheet $sheet, CharacterSheet $changed, Change $change): CharacterSheet
    {
        if ($changed->sameAs($sheet)) {
            return $sheet;
        }

        $kept = $this->store->save($changed);
        $this->tell(new SheetChanged($sheet->id, $change));

        return $kept;
    }

    private function tell(SheetEvent $event): void
    {
        $this->observer?->notify($event);
    }
}
