<?php

declare(strict_types=1);

namespace Tilttek\DiceTowerBundle\Application\Contract;

use Phil\Resource\ResourceReference;

/**
 * The events of the application that end someone's access to tables: once one is dispatched, the topic of each table it
 * concerns is renewed, so that the subscription given before receives nothing more. Dispatch them after the access is
 * gone: the pages read the new topic at once, and `TableAccess` answers for the viewer then.
 */
interface TableDepartures
{
    /**
     * @return list<class-string>
     */
    public static function events(): array;

    /**
     * The tables an event ends an access to; none when it ends none.
     *
     * @return iterable<ResourceReference>
     */
    public function tables(object $event): iterable;
}
