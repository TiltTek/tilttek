<?php

declare(strict_types=1);

namespace Tilttek\LootTablesBundle\Infrastructure\Twig\Components;

use Symfony\UX\TwigComponent\Attribute\AsTwigComponent;
use Tilttek\LootTables\LootCatalog;
use Tilttek\LootTables\Odds\BoxOdds;
use Tilttek\LootTablesBundle\Infrastructure\Twig\KitComponents;

/**
 * The odds of a box on the product page, before the purchase, `<twig:TilttekLootTables:Odds box="starter" boxes="3" />`,
 * drawn with the recipe `Card` of the UX kit and without JavaScript: each table once, with the source and the licence
 * it comes from, the chance of each object, and the chance that the same object comes back over the boxes bought.
 */
#[AsTwigComponent(name: 'TilttekLootTables:Odds', template: '@TilttekLootTables/components/Odds.html.twig', exposePublicProps: false)]
final class OddsComponent
{
    /** The key of the box in the catalogue. */
    public string $box = '';

    /** The boxes bought; brought within 1 to 100, as a quantity read from a request may be anything. */
    public int $boxes = 1;

    public function __construct(
        private readonly LootCatalog $catalog,
        private readonly KitComponents $kit = new KitComponents(),
    ) {
    }

    /**
     * The odds of the purchase, or null for a box the catalogue does not hold.
     */
    public function odds(): ?BoxOdds
    {
        if (!$this->catalog->hasBox($this->box)) {
            return null;
        }

        return BoxOdds::of($this->catalog->box($this->box), max(1, min(BoxOdds::MAX_BOXES, $this->boxes)));
    }

    /**
     * A chance as a percentage of one decimal, never rounded to 0 or to 100 when it is neither: a buyer reads "< 0.1"
     * rather than "0.0" for a chance that exists.
     */
    public function percent(float $chance, string $decimal = '.'): string
    {
        if ($chance > 0.0 && $chance < 0.0005) {
            return '< 0'.$decimal.'1';
        }

        if ($chance < 1.0 && $chance >= 0.9995) {
            return '> 99'.$decimal.'9';
        }

        return number_format(100 * $chance, 1, $decimal, '');
    }

    /**
     * The name of a recipe of the UX kit, as the application installed it.
     */
    public function kit(string $component): string
    {
        return $this->kit->name($component);
    }
}
