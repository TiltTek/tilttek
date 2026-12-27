<?php

declare(strict_types=1);

namespace Tilttek\CosplayContestBundle\Infrastructure\Form;

use Tilttek\CosplayContest\Division;
use Tilttek\CosplayContestBundle\Application\NewId;

/**
 * A line of the divisions; one without a name is left out.
 */
final class DivisionData
{
    public ?string $id = null;

    public ?string $label = null;

    public ?int $capacity = null;

    public ?int $stageSeconds = Division::DEFAULT_STAGE_SECONDS;

    public static function of(Division $division): self
    {
        $data = new self();
        $data->id = $division->id;
        $data->label = $division->label;
        $data->capacity = $division->capacity;
        $data->stageSeconds = $division->maxStageSeconds;

        return $data;
    }

    public function isBlank(): bool
    {
        return null === $this->label || '' === trim($this->label);
    }

    public function division(): Division
    {
        return new Division($this->id ?? NewId::of('d', null), $this->label ?? '', $this->capacity, $this->stageSeconds ?? Division::DEFAULT_STAGE_SECONDS);
    }
}
