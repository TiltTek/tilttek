<?php

declare(strict_types=1);

namespace Tilttek\GameShelfBundle\Infrastructure\Doctrine;

use Tilttek\GameShelf\Copy;
use Tilttek\GameShelf\CopyStatus;
use Tilttek\GameShelf\Exception\InvalidShelf;
use Tilttek\GameShelf\Note;
use Tilttek\GameShelf\Visibility;
use Tilttek\GameShelf\Wish;
use Tilttek\GameShelf\WishKind;
use Tilttek\GameShelf\WishLevel;

/**
 * The values of the shelves as the columns hold them, both ways. A row read is checked: one changed by something else than
 * the bundle is refused.
 *
 * @internal
 */
final class Rows
{
    private function __construct()
    {
    }

    /**
     * @return array<literal-string, scalar|null> by column
     */
    public static function ofCopy(Copy $copy): array
    {
        return [
            'game' => $copy->game,
            'owned' => $copy->has(CopyStatus::Owned),
            'previously_owned' => $copy->has(CopyStatus::PreviouslyOwned),
            'preordered' => $copy->has(CopyStatus::Preordered),
            'for_trade' => $copy->has(CopyStatus::ForTrade),
            'edition' => $copy->edition,
            'location' => $copy->location,
            'bringable' => $copy->bringable,
            'imported' => $copy->imported,
        ];
    }

    /**
     * @param array<string, mixed> $row
     */
    public static function copy(array $row): Copy
    {
        return new Copy(
            self::text($row['copy_id']),
            self::text($row['game']),
            array_values(array_filter(CopyStatus::cases(), static fn (CopyStatus $status): bool => self::boolean($row[$status->value]))),
            self::nullableText($row['edition']),
            self::nullableText($row['location']),
            self::boolean($row['bringable']),
            self::boolean($row['imported']),
        );
    }

    /**
     * @return array<literal-string, scalar|null> by column
     */
    public static function ofWish(Wish $wish): array
    {
        return [
            'wishlist' => $wish->has(WishKind::Wishlist),
            'want_to_buy' => $wish->has(WishKind::WantToBuy),
            'want_in_trade' => $wish->has(WishKind::WantInTrade),
            'want_to_play' => $wish->has(WishKind::WantToPlay),
            'level' => $wish->level?->value,
        ];
    }

    /**
     * @param array<string, mixed> $row
     */
    public static function wish(array $row): Wish
    {
        return new Wish(
            self::text($row['game']),
            array_values(array_filter(WishKind::cases(), static fn (WishKind $kind): bool => self::boolean($row[$kind->value]))),
            null === $row['level'] ? null : WishLevel::tryFrom(self::integer($row['level'])) ?? throw InvalidShelf::because('A row of the wishes holds an unknown level.'),
        );
    }

    /**
     * @return array<literal-string, scalar|null> by column
     */
    public static function ofNote(Note $note): array
    {
        return [
            'rating' => $note->rating,
            'comment' => $note->comment,
            'tags' => [] === $note->tags ? null : implode(';', $note->tags),
            'plays' => $note->plays,
        ];
    }

    /**
     * @param array<string, mixed> $row
     */
    public static function note(array $row): Note
    {
        $tags = self::nullableText($row['tags']);

        return new Note(
            self::text($row['game']),
            null === $row['rating'] ? null : self::integer($row['rating']),
            self::nullableText($row['comment']),
            null === $tags ? [] : explode(';', $tags),
            self::integer($row['plays']),
        );
    }

    public static function visibility(mixed $value): Visibility
    {
        return Visibility::tryFrom(self::text($value)) ?? throw InvalidShelf::because('A row of the game shelves holds an unknown visibility.');
    }

    public static function integer(mixed $value): int
    {
        if (\is_int($value)) {
            return $value;
        }

        // Some drivers give every column as text.
        if (\is_string($value) && 1 === preg_match('/^-?\d{1,18}$/D', $value)) {
            return (int) $value;
        }

        throw InvalidShelf::because('A column of the game shelves holds an integer.');
    }

    public static function boolean(mixed $value): bool
    {
        return match ($value) {
            true, 1, '1', 't' => true,
            false, 0, '0', 'f' => false,
            default => throw InvalidShelf::because('A column of the game shelves holds a boolean.'),
        };
    }

    public static function text(mixed $value): string
    {
        return \is_string($value) ? $value : throw InvalidShelf::because('A column of the game shelves holds a text.');
    }

    public static function nullableText(mixed $value): ?string
    {
        return null === $value ? null : self::text($value);
    }
}
