<?php

declare(strict_types=1);

namespace Tilttek\LookingForGroup\Contract;

use Phil\Listings\ResponseId;
use Tilttek\LookingForGroup\ApplicationMessage;

/**
 * Where the message of each application is kept, by the response it came with. Who may read it — the applicant and
 * the author of the post — is the application's authorization.
 */
interface ApplicationMessages
{
    public function save(ResponseId $response, ApplicationMessage $message): void;

    public function get(ResponseId $response): ?ApplicationMessage;
}
