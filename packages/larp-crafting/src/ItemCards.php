<?php

declare(strict_types=1);

namespace Tilttek\LarpCrafting;

use DateTimeImmutable;
use Tilttek\Crafting\ItemQuantity;
use Tilttek\LarpCrafting\Exception\InvalidLarpCrafting;
use Tilttek\LarpCrafting\Exception\LarpCraftRefused;

/**
 * The cards of the items a finished craft gave, one per item: a serial number drawn from the key of the craft, the
 * item and its rank, so the same craft always prints the same cards, and the code of the signer.
 */
final readonly class ItemCards
{
    /** The most cards one craft prints. */
    public const int MAX_CARDS = 1000;

    /** The most tags printed on a card. */
    public const int MAX_TAGS = 16;

    public function __construct(
        private CardSigner $signer,
    ) {
    }

    /**
     * @param array<string, list<string>> $tags the tags to print, by item
     *
     * @return list<ItemCard>
     *
     * @throws LarpCraftRefused    when the craft is not finished, or gave more items than cards are printed
     * @throws InvalidLarpCrafting when a tag is out of its shape
     */
    public function issue(Job $job, array $tags = [], ?DateTimeImmutable $expiresAt = null): array
    {
        if (JobState::Finished !== $job->state) {
            throw LarpCraftRefused::because(\sprintf('The craft "%s" gives its cards once finished; it is %s.', $job->key, $job->state->value));
        }

        $count = array_sum(array_map(static fn (ItemQuantity $item): int => $item->quantity, $job->produced));

        if ($count > self::MAX_CARDS) {
            throw LarpCraftRefused::because(\sprintf('A craft prints at most %d cards; "%s" gave %d items.', self::MAX_CARDS, $job->key, $count));
        }

        $cards = [];

        foreach ($job->produced as $produced) {
            $printed = $this->tags($produced->item, $tags[$produced->item] ?? []);

            for ($rank = 1; $rank <= $produced->quantity; ++$rank) {
                $serial = Crockford::encode(hash('sha256', $job->key."\n".$produced->item."\n".$rank, true));
                $cards[] = new ItemCard($serial, $produced->item, $printed, $job->key, $expiresAt, $this->signer->sign($serial, $produced->item, $expiresAt));
            }
        }

        return $cards;
    }

    /**
     * @param list<string> $tags
     *
     * @return list<string>
     *
     * @throws InvalidLarpCrafting
     */
    private function tags(string $item, array $tags): array
    {
        if (\count($tags) > self::MAX_TAGS) {
            throw InvalidLarpCrafting::because(\sprintf('A card prints at most %d tags; "%s" has %d.', self::MAX_TAGS, $item, \count($tags)));
        }

        return array_map(static fn (string $tag): string => Text::code($tag, 'a tag'), $tags);
    }
}
