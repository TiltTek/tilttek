<?php

declare(strict_types=1);

namespace Tilttek\GmScreen\Adapter;

use Override;
use Tilttek\Conditions\ConditionCatalogue;
use Tilttek\Conditions\ConditionDefinition;
use Tilttek\GmScreen\Contract\ConditionIndex;

/**
 * The conditions of a `ConditionCatalogue` of `tilttek/conditions`, by their identifiers.
 */
final readonly class ConditionsIndex implements ConditionIndex
{
    public function __construct(private ConditionCatalogue $catalogue)
    {
    }

    #[Override]
    public function has(string $id): bool
    {
        return $this->catalogue->find($id) instanceof ConditionDefinition;
    }
}
