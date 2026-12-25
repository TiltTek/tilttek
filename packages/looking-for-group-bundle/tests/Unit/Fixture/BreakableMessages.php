<?php

declare(strict_types=1);

namespace Tilttek\LookingForGroupBundle\Tests\Unit\Fixture;

use Override;
use Phil\Listings\ResponseId;
use RuntimeException;
use Tilttek\LookingForGroup\ApplicationMessage;
use Tilttek\LookingForGroup\Contract\ApplicationMessages;

/**
 * A store of messages that breaks down when it is asked to: on every save, or on the deletion of one response.
 */
final class BreakableMessages implements ApplicationMessages
{
    public bool $savesBreak = false;

    public ?string $deletionThatBreaks = null;

    /** @var list<string> */
    public array $deleted = [];

    public function __construct(
        private readonly ApplicationMessages $messages,
    ) {
    }

    #[Override]
    public function save(ResponseId $response, ApplicationMessage $message): void
    {
        if ($this->savesBreak) {
            throw new RuntimeException('The store of messages is down.');
        }

        $this->messages->save($response, $message);
    }

    #[Override]
    public function get(ResponseId $response): ?ApplicationMessage
    {
        return $this->messages->get($response);
    }

    #[Override]
    public function delete(ResponseId $response): void
    {
        if ($this->deletionThatBreaks === $response->value) {
            throw new RuntimeException('The store of messages is down.');
        }

        $this->messages->delete($response);
        $this->deleted[] = $response->value;
    }
}
