<?php

declare(strict_types=1);

namespace Tilttek\Travel;

/**
 * Something that may befall the group on a stage: a lost trail, a storm, spoiled food. The application names and
 * describes it by its identifier; the library only counts what it costs.
 */
final readonly class Hazard
{
    public string $id;

    public int $weight;

    /** @var list<string> */
    public array $terrains;

    public int $delayMinutes;

    public int $fatigue;

    public int $rations;

    /**
     * @param int                      $weight       1 to 1 000: how often it is drawn against the others
     * @param array<array-key, string> $terrains     where it may happen; none means anywhere
     * @param int                      $delayMinutes 0 to 1 440 minutes of travel lost on its stage
     * @param int                      $fatigue      0 to 9 points of fatigue it adds
     * @param int                      $rations      0 to 1 000 rations it spoils or loses
     */
    public function __construct(string $id, int $weight = 1, array $terrains = [], int $delayMinutes = 0, int $fatigue = 0, int $rations = 0)
    {
        $this->id = Guard::slug($id, 'A hazard');
        $this->weight = Guard::between($weight, 1, 1_000, 'The weight of a hazard');
        $this->terrains = array_values(array_unique(array_map(static fn (string $terrain): string => Guard::slug($terrain, 'A terrain'), $terrains)));
        $this->delayMinutes = Guard::between($delayMinutes, 0, 1_440, 'The delay of a hazard, in minutes');
        $this->fatigue = Guard::between($fatigue, 0, TravelRules::MAX_FATIGUE, 'The fatigue of a hazard');
        $this->rations = Guard::between($rations, 0, 1_000, 'The rations a hazard costs');
    }

    public function canHappenOn(string $terrain): bool
    {
        return [] === $this->terrains || \in_array($terrain, $this->terrains, true);
    }
}
