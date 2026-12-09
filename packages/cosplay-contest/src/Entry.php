<?php

declare(strict_types=1);

namespace Tilttek\CosplayContest;

use Tilttek\CosplayContest\Exception\InvalidCosplayContest;

/**
 * An entry of a contest: an identifier, its division, the people who wear the costumes — one for a solo entry, up to
 * twenty for a group —, the character and the work it comes from, the seconds it asks on stage, the music handed in
 * beforehand, and what it allows of its photos. The people are the application's stable identifiers; names, pictures
 * and files stay in the application. It is immutable: each `with…()` gives a new entry.
 *
 * A minor's photos are shown or published only with the consent of a guardian, whatever the entry allows.
 */
final readonly class Entry
{
    public const int MAX_CONTESTANTS = 20;

    public const int MAX_CHARACTER = 200;

    public const int MAX_SOURCE = 200;

    public const int MAX_MUSIC = 200;

    /**
     * @param non-empty-list<string> $contestants
     */
    private function __construct(
        public string $id,
        public string $division,
        public array $contestants,
        public string $character,
        public string $source,
        public int $stageSeconds,
        public ?string $music,
        public PhotoConsent $photos,
        public bool $minor,
        public bool $guardianConsent,
    ) {
    }

    /**
     * An entry of 60 seconds on stage, without music, allowing no photo.
     *
     * @param list<string> $contestants
     *
     * @throws InvalidCosplayContest when an identifier, the character or the source is out of its shape, or the
     *                               contestants are none, too many or not distinct
     */
    public static function of(string $id, string $division, array $contestants, string $character, string $source): self
    {
        return new self(
            Text::identifier($id, 'An entry identifier'),
            Text::identifier($division, 'A division identifier'),
            self::contestants($id, $contestants),
            Text::line($character, 'The character of an entry', self::MAX_CHARACTER),
            Text::line($source, 'The work an entry comes from', self::MAX_SOURCE),
            60,
            null,
            PhotoConsent::None,
            false,
            false,
        );
    }

    /**
     * The seconds the entry asks on stage; its division sets the most it may ask.
     *
     * @throws InvalidCosplayContest when the seconds are below 1 or above the longest a division allows
     */
    public function withStageSeconds(int $seconds): self
    {
        if ($seconds < 1 || $seconds > Division::MAX_STAGE_SECONDS) {
            throw InvalidCosplayContest::because(\sprintf('Entry "%s" asks 1 to %d seconds on stage.', $this->id, Division::MAX_STAGE_SECONDS));
        }

        return new self($this->id, $this->division, $this->contestants, $this->character, $this->source, $seconds, $this->music, $this->photos, $this->minor, $this->guardianConsent);
    }

    /**
     * The music the entry handed in beforehand, as the application's reference to its file, or null for none.
     *
     * @throws InvalidCosplayContest when the reference is blank, too long, on several lines or not UTF-8
     */
    public function withMusic(?string $music): self
    {
        return new self($this->id, $this->division, $this->contestants, $this->character, $this->source, $this->stageSeconds, null === $music ? null : Text::line($music, 'The music of an entry', self::MAX_MUSIC), $this->photos, $this->minor, $this->guardianConsent);
    }

    public function withPhotos(PhotoConsent $photos): self
    {
        return new self($this->id, $this->division, $this->contestants, $this->character, $this->source, $this->stageSeconds, $this->music, $photos, $this->minor, $this->guardianConsent);
    }

    /**
     * Marks the entry as one with a minor among its contestants, and whether a guardian consents to the photos.
     */
    public function withMinor(bool $guardianConsent): self
    {
        return new self($this->id, $this->division, $this->contestants, $this->character, $this->source, $this->stageSeconds, $this->music, $this->photos, true, $guardianConsent);
    }

    /**
     * Restores an entry as a stored form keeps it.
     *
     * @param list<string> $contestants
     *
     * @throws InvalidCosplayContest when a value is out of its shape or its bounds
     */
    public static function restore(
        string $id,
        string $division,
        array $contestants,
        string $character,
        string $source,
        int $stageSeconds,
        ?string $music,
        PhotoConsent $photos,
        bool $minor,
        bool $guardianConsent,
    ): self {
        $entry = self::of($id, $division, $contestants, $character, $source)->withStageSeconds($stageSeconds)->withMusic($music)->withPhotos($photos);

        return $minor ? $entry->withMinor($guardianConsent) : $entry;
    }

    /**
     * Whether a person wears a costume of the entry.
     */
    public function hasContestant(string $person): bool
    {
        return \in_array($person, $this->contestants, true);
    }

    /**
     * Whether the photos may be shown within the contest: to the jury, on the screen of the hall.
     */
    public function photosShown(): bool
    {
        return PhotoConsent::None !== $this->photos && (!$this->minor || $this->guardianConsent);
    }

    /**
     * Whether the photos may be published outside the contest.
     */
    public function photosPublished(): bool
    {
        return PhotoConsent::Public === $this->photos && (!$this->minor || $this->guardianConsent);
    }

    /**
     * @param list<string> $contestants
     *
     * @return non-empty-list<string>
     *
     * @throws InvalidCosplayContest
     */
    private static function contestants(string $id, array $contestants): array
    {
        if ([] === $contestants || \count($contestants) > self::MAX_CONTESTANTS) {
            throw InvalidCosplayContest::because(\sprintf('Entry "%s" has 1 to %d contestants.', $id, self::MAX_CONTESTANTS));
        }

        $seen = [];

        foreach ($contestants as $person) {
            Text::identifier($person, 'A contestant identifier');

            if (isset($seen[$person])) {
                throw InvalidCosplayContest::because(\sprintf('Entry "%s" names the contestant "%s" twice.', $id, $person));
            }

            $seen[$person] = $person;
        }

        return $contestants;
    }
}
