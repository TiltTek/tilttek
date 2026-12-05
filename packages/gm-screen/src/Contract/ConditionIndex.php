<?php

declare(strict_types=1);

namespace Tilttek\GmScreen\Contract;

/**
 * The conditions a screen may name, by their identifiers: the port to the application's catalogue of conditions.
 * `Adapter\ConditionsIndex` reads a `ConditionCatalogue` of `tilttek/conditions`.
 */
interface ConditionIndex
{
    /**
     * Whether a condition has the identifier. It answers from memory or from one indexed read: a screen asks it once
     * for each condition it names.
     */
    public function has(string $id): bool;
}
