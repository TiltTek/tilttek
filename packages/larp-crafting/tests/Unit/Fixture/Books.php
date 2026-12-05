<?php

declare(strict_types=1);

namespace Tilttek\LarpCrafting\Tests\Unit\Fixture;

use Tilttek\LarpCrafting\LarpRecipeBook;

/**
 * The recipe book of the tests: a sword at the forge, a potion that takes no time, a downtime scroll and an evolving
 * blade.
 */
final class Books
{
    /**
     * @return array{recipes: array<string, array<string, mixed>>}
     */
    public static function definition(): array
    {
        return ['recipes' => [
            'iron-sword' => [
                'ingredients' => [['tag' => 'metal', 'quantity' => 2], ['item' => 'anvil', 'consumed' => false]],
                'outputs' => [['item' => 'iron-sword']],
                'returns' => [['item' => 'slag']],
                'skills' => ['smithing' => 3],
                'workshop' => 'forge',
                'minutes' => 30,
            ],
            'healing-potion' => [
                'ingredients' => [['item' => 'red-herb', 'quantity' => 2]],
                'outputs' => [['item' => 'healing-potion'], ['item' => 'herb-dust', 'quantity' => 2]],
            ],
            'scroll' => [
                'ingredients' => [['item' => 'parchment']],
                'outputs' => [['item' => 'scroll']],
                'window' => 'downtime',
                'minutes' => 60,
            ],
            'sharp-blade' => [
                'kind' => 'evolve',
                'ingredients' => [['item' => 'iron-sword'], ['item' => 'whetstone']],
                'outputs' => [['item' => 'sharp-blade']],
                'minutes' => 10,
                'window' => 'both',
            ],
        ]];
    }

    public static function book(): LarpRecipeBook
    {
        return LarpRecipeBook::fromArray(self::definition());
    }
}
