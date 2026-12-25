<?php

declare(strict_types=1);

namespace Tilttek\LookingForGroupBundle\Domain;

/**
 * What a member wrote: the details of a post, or the message of an application.
 */
enum RecordKind: string
{
    case Post = 'post';
    case Application = 'application';
}
