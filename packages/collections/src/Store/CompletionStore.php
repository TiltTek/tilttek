<?php

declare(strict_types=1);

namespace Tilttek\Collections\Store;

use Phil\Resource\ResourceReference;
use Tilttek\Collections\SetCompletion;

/**
 * Where the sets completed are kept, one per set, member and foil or not.
 */
interface CompletionStore
{
    /**
     * Adds a completion; returns false, writing nothing, when the member completed the set — or its foil set — before.
     */
    public function add(SetCompletion $completion): bool;

    /**
     * A member's completions, by moment, then by set, the plain one before the foil one.
     *
     * @return list<SetCompletion>
     */
    public function ofMember(ResourceReference $member): array;

    /**
     * Removes a member's completions; returns how many.
     */
    public function eraseMember(ResourceReference $member): int;
}
