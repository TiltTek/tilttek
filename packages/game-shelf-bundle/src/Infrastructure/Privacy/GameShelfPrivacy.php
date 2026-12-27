<?php

declare(strict_types=1);

namespace Tilttek\GameShelfBundle\Infrastructure\Privacy;

use Override;
use Phil\PrivacyBundle\Application\Contract\PersonalDataEraser;
use Phil\PrivacyBundle\Application\Contract\PersonalDataExporter;
use Phil\PrivacyBundle\Domain\Retention\ErasureEffect;
use Phil\PrivacyBundle\Domain\Subject\DataSubject;
use Phil\PrivacyBundle\Domain\Subject\ErasureReport;
use Phil\PrivacyBundle\Domain\Subject\ModuleName;
use Tilttek\GameShelf\Contract\ShelfStore;
use Tilttek\GameShelf\Copy;
use Tilttek\GameShelf\CopyStatus;
use Tilttek\GameShelf\Exception\InvalidShelf;
use Tilttek\GameShelf\Note;
use Tilttek\GameShelf\Shelf;
use Tilttek\GameShelf\Wish;
use Tilttek\GameShelf\WishKind;
use Tilttek\GameShelfBundle\Application\Contract\ShelfRegistry;
use Tilttek\GameShelfBundle\Application\ShelfForgetter;
use Tilttek\GameShelfBundle\Domain\Model\CopyRecord;
use Tilttek\GameShelfBundle\Domain\Model\NoteRecord;
use Tilttek\GameShelfBundle\Domain\Model\ShelfRecord;
use Tilttek\GameShelfBundle\Domain\Model\WishRecord;

/**
 * The part of the game shelves in an access or erasure request: the whole shelf of the member, whose locations, notes and
 * choices nobody else reads, and its removal by `ShelfForgetter`.
 */
final readonly class GameShelfPrivacy implements PersonalDataExporter, PersonalDataEraser
{
    public const string MODULE = 'tilttek_game_shelf';

    public function __construct(
        private ShelfStore $store,
        private ShelfRegistry $registry,
        private ShelfForgetter $forgetter,
    ) {
    }

    #[Override]
    public function module(): ModuleName
    {
        return ModuleName::fromString(self::MODULE);
    }

    /**
     * @return array<string, mixed>
     */
    #[Override]
    public function export(DataSubject $subject): array
    {
        $member = self::member($subject);

        if (null === $member) {
            return [];
        }

        $shelf = $this->store->shelf($member);

        if (0 === $shelf->version) {
            return [];
        }

        return [
            'shelf_shown_to' => $shelf->shelfVisibility->value,
            'wishlist_shown_to' => $shelf->wishlistVisibility->value,
            'shown_at_game_nights' => $this->registry->showsAtNights($member),
            'copies' => array_map(static fn (Copy $copy): array => [
                'id' => $copy->id,
                'game' => $copy->game,
                'statuses' => array_map(static fn (CopyStatus $status): string => $status->value, $copy->statuses),
                'edition' => $copy->edition,
                'location' => $copy->location,
                'can_be_brought' => $copy->bringable,
                'imported' => $copy->imported,
            ], $shelf->copies()),
            'wishes' => array_map(static fn (Wish $wish): array => [
                'game' => $wish->game,
                'kinds' => array_map(static fn (WishKind $kind): string => $kind->value, $wish->kinds),
                'level' => $wish->level?->value,
            ], $shelf->wishes()),
            'notes' => array_map(static fn (Note $note): array => [
                'game' => $note->game,
                'rating' => $note->rating,
                'comment' => $note->comment,
                'tags' => $note->tags,
                'plays' => $note->plays,
            ], $shelf->notes()),
        ];
    }

    #[Override]
    public function erase(DataSubject $subject): ErasureReport
    {
        $member = self::member($subject);

        if (null !== $member) {
            $this->forgetter->forget($member);
        }

        return ErasureReport::of(self::MODULE, [
            ShelfRecord::TABLE => ErasureEffect::Deleted,
            CopyRecord::TABLE => ErasureEffect::Deleted,
            WishRecord::TABLE => ErasureEffect::Deleted,
            NoteRecord::TABLE => ErasureEffect::Deleted,
        ]);
    }

    /**
     * The member the subject is, or null for a subject of another shape, under which the shelves keep nothing.
     */
    private static function member(DataSubject $subject): ?string
    {
        try {
            return new Shelf($subject->value)->member;
        } catch (InvalidShelf) {
            return null;
        }
    }
}
