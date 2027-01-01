<?php

declare(strict_types=1);

namespace Tilttek\Badges\Store;

use Phil\Resource\ResourceReference;
use Tilttek\Badges\Profile;

/**
 * Where the members' profiles are kept: the badges each shows, their showcase and their title.
 */
interface ProfileStore
{
    /**
     * The member's profile; an empty one when they never showed a badge.
     */
    public function get(ResourceReference $member): Profile;

    /**
     * Keeps the profile in place of the one before; an empty profile is removed. For an import: a gesture of the member
     * goes through `update()`.
     */
    public function save(Profile $profile): void;

    /**
     * Changes the member's profile in one step: the callable receives the profile as it stands, and no other change
     * comes between that reading and the writing. An empty profile is removed.
     *
     * @param callable(Profile): Profile $change
     */
    public function update(ResourceReference $member, callable $change): Profile;

    /**
     * Removes the member's profile; false when there was none.
     */
    public function erase(ResourceReference $member): bool;
}
