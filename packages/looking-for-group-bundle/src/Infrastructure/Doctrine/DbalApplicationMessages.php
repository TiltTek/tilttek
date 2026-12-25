<?php

declare(strict_types=1);

namespace Tilttek\LookingForGroupBundle\Infrastructure\Doctrine;

use Doctrine\DBAL\Connection;
use Override;
use Phil\Listings\ResponseId;
use Tilttek\LookingForGroup\ApplicationMessage;
use Tilttek\LookingForGroup\Contract\ApplicationMessages;
use Tilttek\LookingForGroup\Exception\InvalidPost;
use Tilttek\LookingForGroupBundle\Domain\Exception\StoredRowUnreadable;

/**
 * The message of each application, in `<prefix>application_message` of {@see LookingForGroupTables}, one row per
 * response. The role of the application needs `SELECT`, `INSERT`, `UPDATE` and `DELETE` on the table.
 */
final readonly class DbalApplicationMessages implements ApplicationMessages
{
    /** @var non-empty-literal-string */
    private string $table;

    public function __construct(
        private Connection $connection,
        string $prefix = LookingForGroupTables::DEFAULT_PREFIX,
    ) {
        $this->table = LookingForGroupTables::messages($prefix);
    }

    #[Override]
    public function save(ResponseId $response, ApplicationMessage $message): void
    {
        StoredRows::upsert($this->connection, $this->table, ['response' => $response->value], ['message' => $message->text]);
    }

    #[Override]
    public function get(ResponseId $response): ?ApplicationMessage
    {
        $row = $this->connection->fetchAssociative('SELECT message FROM '.$this->table.' WHERE response = ?', [$response->value]);

        if (false === $row) {
            return null;
        }

        try {
            return ApplicationMessage::of(StoredRows::text($row, 'message', $this->table));
        } catch (InvalidPost $invalidPost) {
            throw StoredRowUnreadable::column($this->table, 'message', $invalidPost);
        }
    }

    #[Override]
    public function delete(ResponseId $response): void
    {
        $this->connection->delete($this->table, ['response' => $response->value]);
    }
}
