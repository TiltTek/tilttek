<?php

declare(strict_types=1);

namespace Tilttek\Travel;

use Tilttek\Travel\Exception\InvalidTravel;

/**
 * The rules a journey is planned by: how long a stage lasts, how the paces and fatigue weigh, which hazards may come.
 *
 * The rules are versioned: a journey keeps the identifier and the version of its rules with its seed, so it is
 * replayed by the very rules that planned it, and a table that changes its rules publishes a new version.
 */
final readonly class TravelRules
{
    public const int MAX_FATIGUE = 9;

    public const int MAX_HAZARDS = 200;

    /** Digits joined by dots, as in 1, 1.2 or 2.0.1. */
    private const string VERSION = '/\A[0-9]{1,5}(?:\.[0-9]{1,5}){0,2}\z/';

    public string $id;

    public string $version;

    public int $travelMinutes;

    public int $stageMinutes;

    public int $hazardChance;

    /** @var array<string, PaceRule> by the value of the pace */
    public array $paces;

    /** @var list<Hazard> */
    public array $hazards;

    public int $rationsPerTraveller;

    public int $fatiguePenalty;

    /**
     * @param int                        $travelMinutes       1 to 1 440 minutes of travel in a stage
     * @param int                        $stageMinutes        60 to 10 080: the fictional length of a stage, rests
     *                                                        and nights included, at least its travel
     * @param int                        $hazardChance        0 to 100 percent chance of a hazard on a stage
     * @param array<array-key, PaceRule> $paces               one rule for each pace, by the value of the pace
     * @param array<array-key, Hazard>   $hazards             0 to 200, each identifier once
     * @param int                        $rationsPerTraveller 0 to 100 rations each traveller eats on a stage
     * @param int                        $fatiguePenalty      0 to 10 percent of speed lost per point of fatigue: at
     *                                                        most 9 points, so a group keeps a tenth of its speed
     * @param ?HazardTable               $table               a table that remembers, whose cells name the hazards
     *                                                        in place of the draw by weight; null for that draw
     */
    public function __construct(
        string $id,
        string $version,
        int $travelMinutes,
        int $stageMinutes,
        int $hazardChance,
        array $paces,
        array $hazards = [],
        int $rationsPerTraveller = 1,
        int $fatiguePenalty = 10,
        public ?HazardTable $table = null,
    ) {
        $this->id = Guard::slug($id, 'A rule set');

        if (1 !== preg_match(self::VERSION, $version)) {
            throw InvalidTravel::because('A version is one to three numbers joined by dots, such as 1.0.');
        }

        $this->version = $version;
        $this->travelMinutes = Guard::between($travelMinutes, 1, 1_440, 'The travel minutes of a stage');
        $this->stageMinutes = Guard::between($stageMinutes, max(60, $travelMinutes), 10_080, 'The fictional minutes of a stage');
        $this->hazardChance = Guard::between($hazardChance, 0, 100, 'The hazard chance of a stage');

        if (\count($paces) !== \count(Pace::cases())) {
            throw InvalidTravel::because('The rules give a rule for each pace, and for nothing else.');
        }

        $byPace = [];

        foreach (Pace::cases() as $pace) {
            $byPace[$pace->value] = $paces[$pace->value] ?? throw InvalidTravel::because(\sprintf('The rules give no rule for the pace "%s".', $pace->value));
        }

        $this->paces = $byPace;

        if (\count($hazards) > self::MAX_HAZARDS) {
            throw InvalidTravel::because(\sprintf('The rules hold 0 to %d hazards, not %d.', self::MAX_HAZARDS, \count($hazards)));
        }

        $byId = [];

        foreach ($hazards as $hazard) {
            if (isset($byId[$hazard->id])) {
                throw InvalidTravel::because(\sprintf('The rules hold the hazard "%s" twice.', $hazard->id));
            }

            $byId[$hazard->id] = $hazard;
        }

        $this->hazards = array_values($byId);
        $this->rationsPerTraveller = Guard::between($rationsPerTraveller, 0, 100, 'The rations of a traveller per stage');
        $this->fatiguePenalty = Guard::between($fatiguePenalty, 0, 10, 'The speed lost per point of fatigue, in percent');

        foreach ($table->cells ?? [] as $cell) {
            if (null !== $cell->hazard && !isset($byId[$cell->hazard])) {
                throw InvalidTravel::because(\sprintf('The cell "%s" names the hazard "%s", which the rules do not hold.', $cell->id, $cell->hazard));
            }
        }
    }

    public function pace(Pace $pace): PaceRule
    {
        return $this->paces[$pace->value];
    }

    public function hazard(string $id): ?Hazard
    {
        foreach ($this->hazards as $hazard) {
            if ($hazard->id === $id) {
                return $hazard;
            }
        }

        return null;
    }

    /**
     * @return list<Hazard> the hazards that may happen on a terrain
     */
    public function hazardsOn(string $terrain): array
    {
        return array_values(array_filter($this->hazards, static fn (Hazard $hazard): bool => $hazard->canHappenOn($terrain)));
    }
}
