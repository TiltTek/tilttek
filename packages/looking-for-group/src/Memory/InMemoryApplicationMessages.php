<?php

declare(strict_types=1);

namespace Tilttek\LookingForGroup\Memory;

use Override;
use Phil\Listings\ResponseId;
use Tilttek\LookingForGroup\ApplicationMessage;
use Tilttek\LookingForGroup\Contract\ApplicationMessages;

/**
 * The messages of applications kept for the life of the object: for tests and demonstrations.
 */
final class InMemoryApplicationMessages implements ApplicationMessages
{
    /** @var array<string, ApplicationMessage> */
    private array $messages = [];

    #[Override]
    public function save(ResponseId $response, ApplicationMessage $message): void
    {
        $this->messages[$response->value] = $message;
    }

    #[Override]
    public function get(ResponseId $response): ?ApplicationMessage
    {
        return $this->messages[$response->value] ?? null;
    }

    #[Override]
    public function delete(ResponseId $response): void
    {
        unset($this->messages[$response->value]);
    }

    public function reset(): void
    {
        $this->messages = [];
    }
}
