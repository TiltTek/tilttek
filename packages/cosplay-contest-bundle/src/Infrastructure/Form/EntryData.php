<?php

declare(strict_types=1);

namespace Tilttek\CosplayContestBundle\Infrastructure\Form;

use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Context\ExecutionContextInterface;
use Tilttek\CosplayContest\Entry;
use Tilttek\CosplayContest\Exception\InvalidCosplayContest;
use Tilttek\CosplayContest\PhotoConsent;
use Tilttek\CosplayContestBundle\Application\Fingerprint;
use Tilttek\CosplayContestBundle\Application\NewId;
use Tilttek\CosplayContestBundle\Infrastructure\Http\Screens;

/**
 * What the form of an entry holds.
 */
final class EntryData
{
    public ?string $key = null;

    /** The fingerprint of the entry the form was opened on. */
    public ?string $seen = null;

    public ?string $division = null;

    /** @var array<int, string> the form keeps the keys of its choices */
    public array $people = [];

    public ?string $character = null;

    public ?string $source = null;

    public ?int $stageSeconds = 60;

    public ?PhotoConsent $photos = PhotoConsent::None;

    public bool $minor = false;

    public bool $guardianConsent = false;

    public ?UploadedFile $file = null;

    public bool $withoutMusic = false;

    private bool $isNew = false;

    public static function blank(): self
    {
        $data = new self();
        $data->key = NewId::key();
        $data->isNew = true;

        return $data;
    }

    /**
     * @param bool $isUnconfirmed whether the team has still to confirm the agreement of the guardian
     * @param bool $confirms      whether the form is for the team, whose box confirms it
     */
    public static function of(Entry $entry, bool $isUnconfirmed = false, bool $confirms = false): self
    {
        $data = new self();
        $data->seen = Fingerprint::entry($entry, $isUnconfirmed);
        $data->division = $entry->division;
        $data->people = $entry->contestants;
        $data->character = $entry->character;
        $data->source = $entry->source;
        $data->stageSeconds = $entry->stageSeconds;
        $data->photos = $entry->photos;
        $data->minor = $entry->minor;
        $data->guardianConsent = $entry->guardianConsent || ($isUnconfirmed && !$confirms);

        return $data;
    }

    /**
     * The entry of a valid form, without its music, which the registry keeps; `$member` wears one of its costumes too,
     * unless null.
     *
     * @throws InvalidCosplayContest when a value is out of its shape
     */
    public function entry(string $id, ?string $member): Entry
    {
        return Entry::restore(
            $id,
            $this->division ?? '',
            array_values(array_unique(null === $member ? $this->people : [$member, ...$this->people])),
            $this->character ?? '',
            $this->source ?? '',
            $this->stageSeconds ?? throw InvalidCosplayContest::because('An entry has its seconds on stage.'),
            null,
            $this->photos ?? PhotoConsent::None,
            $this->minor,
            $this->guardianConsent,
        );
    }

    #[Assert\Callback]
    public function validate(ExecutionContextInterface $context): void
    {
        $count = \count($this->people) + ($this->isNew ? 1 : 0);

        if ($count < 1 || $count > Entry::MAX_CONTESTANTS) {
            $context->buildViolation('invalid.people')->setTranslationDomain(Screens::DOMAIN)->atPath('people')->addViolation();
        }

        if ($this->guardianConsent && !$this->minor) {
            $context->buildViolation('invalid.guardian')->setTranslationDomain(Screens::DOMAIN)->atPath('guardianConsent')->addViolation();
        }
    }
}
