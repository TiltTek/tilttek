<?php

declare(strict_types=1);

namespace Tilttek\CosplayContestBundle\Infrastructure\Form;

use DateTimeImmutable;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Context\ExecutionContextInterface;
use Tilttek\CosplayContest\Contest;
use Tilttek\CosplayContest\Division;
use Tilttek\CosplayContest\Exception\InvalidCosplayContest;
use Tilttek\CosplayContestBundle\Application\Fingerprint;
use Tilttek\CosplayContestBundle\Application\Show;
use Tilttek\CosplayContestBundle\Application\Timetable;
use Tilttek\CosplayContestBundle\Infrastructure\Http\Screens;

/**
 * What the form of a contest holds.
 */
final class ContestData
{
    /** The blank lines the form offers for more divisions. */
    private const int LINES = 3;

    /** The fingerprint of the settings the form was opened on. */
    public ?string $seen = null;

    public ?string $id = null;

    public ?string $name = null;

    public ?DateTimeImmutable $opens = null;

    public ?DateTimeImmutable $closes = null;

    public ?int $entriesPerPerson = 1;

    public ?int $changeoverSeconds = 30;

    public ?DateTimeImmutable $showAt = null;

    public ?DateTimeImmutable $judgingOpens = null;

    public ?DateTimeImmutable $judgingCloses = null;

    public ?DateTimeImmutable $voteOpens = null;

    public ?DateTimeImmutable $voteCloses = null;

    public bool $published = false;

    public bool $bestInShow = true;

    /** @var array<array-key, DivisionData> */
    public array $divisions = [];

    public static function blank(): self
    {
        $data = new self();
        $data->divisions = self::lines([]);

        return $data;
    }

    public static function of(Show $show): self
    {
        $data = new self();
        $data->seen = Fingerprint::settings($show);
        $data->id = $show->contest->id;
        $data->name = $show->contest->name;
        $data->opens = $show->contest->opens;
        $data->closes = $show->contest->closes;
        $data->entriesPerPerson = $show->contest->entriesPerPerson;
        $data->changeoverSeconds = $show->contest->changeoverSeconds;
        $data->showAt = $show->timetable->showAt;
        $data->judgingOpens = $show->timetable->judgingOpens;
        $data->judgingCloses = $show->timetable->judgingCloses;
        $data->voteOpens = $show->timetable->voteOpens;
        $data->voteCloses = $show->timetable->voteCloses;
        $data->published = $show->published;
        $data->bestInShow = $show->bestInShow;
        $data->divisions = self::lines(array_map(DivisionData::of(...), $show->contest->divisions));

        return $data;
    }

    /**
     * @throws InvalidCosplayContest when a value is out of its shape
     */
    public function contest(string $id): Contest
    {
        if (!$this->opens instanceof DateTimeImmutable || !$this->closes instanceof DateTimeImmutable || null === $this->entriesPerPerson || null === $this->changeoverSeconds) {
            throw InvalidCosplayContest::because('A contest has its dates, its entries per person and its changeover.');
        }

        return new Contest($id, $this->name ?? '', $this->given(), $this->opens, $this->closes, $this->entriesPerPerson, $this->changeoverSeconds);
    }

    /**
     * @throws InvalidCosplayContest when a window has one end only
     */
    public function timetable(): Timetable
    {
        return new Timetable($this->showAt, $this->judgingOpens, $this->judgingCloses, $this->voteOpens, $this->voteCloses);
    }

    #[Assert\Callback]
    public function validate(ExecutionContextInterface $context): void
    {
        $lines = \count(array_filter($this->divisions, static fn (DivisionData $line): bool => !$line->isBlank()));
        $windows = [
            'closes' => !$this->opens instanceof DateTimeImmutable || !$this->closes instanceof DateTimeImmutable || $this->opens < $this->closes,
            'judgingCloses' => Timetable::isWindow($this->judgingOpens, $this->judgingCloses),
            'voteCloses' => Timetable::isWindow($this->voteOpens, $this->voteCloses),
        ];

        if ($lines < 1 || $lines > Contest::MAX_DIVISIONS) {
            $context->buildViolation('invalid.divisions')->setTranslationDomain(Screens::DOMAIN)->atPath('divisions')->addViolation();
        }

        foreach ($windows as $path => $isWindow) {
            if (!$isWindow) {
                $context->buildViolation('invalid.window')->setTranslationDomain(Screens::DOMAIN)->atPath($path)->addViolation();
            }
        }
    }

    /**
     * @return list<Division>
     */
    private function given(): array
    {
        $divisions = [];

        foreach ($this->divisions as $line) {
            if (!$line->isBlank()) {
                $divisions[] = $line->division();
            }
        }

        return $divisions;
    }

    /**
     * @param list<DivisionData> $lines
     *
     * @return list<DivisionData>
     */
    private static function lines(array $lines): array
    {
        for ($more = 0; $more < self::LINES && \count($lines) < Contest::MAX_DIVISIONS; ++$more) {
            $lines[] = new DivisionData();
        }

        return $lines;
    }
}
