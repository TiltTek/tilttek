<?php

declare(strict_types=1);

namespace Tilttek\Bingo;

use Random\Engine\Xoshiro256StarStar;
use Random\Randomizer;
use SensitiveParameter;
use Tilttek\Bingo\Exception\InvalidBingo;

/**
 * Draws the layout of a card from a secret of the server alone: the seed of card `n` of a game is the HMAC-SHA256 of
 * the game and the serial under a key that HKDF-SHA256 derives from the secret with the label `LAYOUT_KEY_USAGE`, and a
 * seeded generator picks and shuffles the squares, as many of each difficulty on every card (`SquarePool::mix()`). The same secret draws the same card again, so that a printed card
 * is checked by its serial; without the secret, no player can tell the cards of others or choose their own. No seed
 * comes from the browser.
 */
final readonly class CardDealer
{
    /** The shortest secret, in bytes. */
    public const int SHORTEST_SECRET = 32;

    /** The label under which the key of the layouts is derived from the secret with HKDF-SHA256. */
    public const string LAYOUT_KEY_USAGE = 'tilttek_bingo.card_layout';

    /** The label under which the key of the check codes is derived from the secret with HKDF-SHA256. */
    public const string LABEL_KEY_USAGE = 'tilttek_bingo.card_label';

    private string $layoutKey;

    private string $labelKey;

    public function __construct(
        #[SensitiveParameter]
        string $secret,
    ) {
        if (\strlen($secret) < self::SHORTEST_SECRET) {
            throw InvalidBingo::because(\sprintf('The secret that draws the cards is at least %d bytes.', self::SHORTEST_SECRET));
        }

        $this->layoutKey = hash_hkdf('sha256', $secret, 32, self::LAYOUT_KEY_USAGE);
        $this->labelKey = hash_hkdf('sha256', $secret, 32, self::LABEL_KEY_USAGE);
    }

    /**
     * The layout of card `$serial` of the game: the square of each cell, row by row, null for the free centre.
     *
     * @return list<string|null>
     */
    public function layout(BingoGame $game, int $serial): array
    {
        $seed = hash_hmac('sha256', \sprintf("tilttek-bingo\0%s\0%d", $game->id, $serial), $this->layoutKey, true);
        $randomizer = new Randomizer(new Xoshiro256StarStar($seed));
        $levels = $game->pool->byDifficulty();
        $picked = [];

        foreach ($game->pool->mix($game->grid->squares()) as $level => $count) {
            // The generator refuses to pick nothing: a level too rare for the card is passed over.
            foreach ($count > 0 ? $randomizer->pickArrayKeys($levels[$level], $count) : [] as $key) {
                $picked[] = $levels[$level][$key]->id;
            }
        }

        $layout = $randomizer->shuffleArray($picked);
        $centre = $game->grid->centre();

        if (null !== $centre) {
            array_splice($layout, $centre, 0, [null]);
        }

        return $layout;
    }

    /**
     * The label a printed card shows: its serial and the check code the secret draws for it, under a key derived with
     * the label `LABEL_KEY_USAGE`, so that the code tells nothing of the layout.
     */
    public function label(BingoGame $game, int $serial): SerialLabel
    {
        $mac = hash_hmac('sha256', \sprintf("tilttek-bingo-label\0%s\0%d", $game->id, $serial), $this->labelKey, true);

        return SerialLabel::of($serial, SerialLabel::encode(substr($mac, 0, 5)));
    }

    /**
     * What tells two layouts apart, whatever the game: the same layout gives the same fingerprint.
     *
     * @param list<string|null> $layout
     */
    public static function fingerprint(array $layout): string
    {
        return hash('sha256', implode("\n", $layout));
    }
}
