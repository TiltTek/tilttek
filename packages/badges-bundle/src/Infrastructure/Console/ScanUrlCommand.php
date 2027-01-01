<?php

declare(strict_types=1);

namespace Tilttek\BadgesBundle\Infrastructure\Console;

use Symfony\Component\Console\Attribute\Argument;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Style\SymfonyStyle;
use Tilttek\Badges\Exception\BadgesException;
use Tilttek\BadgesBundle\Infrastructure\Scan\ScanLinks;

/**
 * Prints the address of a badge's scan code: `tilttek:badges:scan-url met-2027`.
 */
#[AsCommand('tilttek:badges:scan-url', 'Prints the address to put in the QR code of a badge.')]
final readonly class ScanUrlCommand
{
    public function __construct(
        private ScanLinks $links,
    ) {
    }

    public function __invoke(SymfonyStyle $io, #[Argument('The code of the badge.')] string $badge): int
    {
        try {
            $io->writeln($this->links->url($badge));
        } catch (BadgesException $badgesException) {
            $io->error($badgesException->getMessage());

            return Command::FAILURE;
        }

        return Command::SUCCESS;
    }
}
