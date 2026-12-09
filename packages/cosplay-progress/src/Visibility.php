<?php

declare(strict_types=1);

namespace Tilttek\CosplayProgress;

/**
 * Who sees a project besides its owner: no one, the owner's friends, or everyone. A project starts private.
 */
enum Visibility: string
{
    case Private = 'private';
    case Friends = 'friends';
    case Public = 'public';
}
