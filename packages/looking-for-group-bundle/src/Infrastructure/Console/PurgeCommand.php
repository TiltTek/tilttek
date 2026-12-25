<?php

declare(strict_types=1);

namespace Tilttek\LookingForGroupBundle\Infrastructure\Console;

use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Output\OutputInterface;
use Tilttek\LookingForGroupBundle\Application\PostRecords;

/**
 * `tilttek:looking-for-group:purge`: deletes the details of the posts whose listing is gone, and the messages of
 * applications older than their retention. Scheduled once a day; it writes counts only.
 */
#[AsCommand(name: 'tilttek:looking-for-group:purge', description: 'Deletes the details of deleted posts and the application messages past their retention')]
final readonly class PurgeCommand
{
    public function __construct(
        private PostRecords $records,
    ) {
    }

    public function __invoke(OutputInterface $output): int
    {
        $result = $this->records->purge();
        $output->writeln(\sprintf('%d deleted posts and %d messages purged.', $result->posts, $result->messages));

        return Command::SUCCESS;
    }
}
