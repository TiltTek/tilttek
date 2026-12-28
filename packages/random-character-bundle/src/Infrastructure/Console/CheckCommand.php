<?php

declare(strict_types=1);

namespace Tilttek\RandomCharacterBundle\Infrastructure\Console;

use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Style\SymfonyStyle;
use Tilttek\Generator\Exception\GeneratorException;
use Tilttek\RandomCharacter\CharacterRoller;
use Tilttek\RandomCharacter\Exception\InvalidDocument;
use Tilttek\RandomCharacterBundle\Application\Exception\RulesNotLoaded;
use Tilttek\RandomCharacterBundle\Infrastructure\Rules\RuleFiles;

/**
 * Reads the creation rules from their files, not from the cache, and lists what is wrong in each: a document that cannot
 * be read, a key used twice, and all that `CharacterRoller::check()` finds against the systems and the generators.
 */
#[AsCommand('tilttek:random-character:check', 'Checks the creation rules of the application')]
final readonly class CheckCommand
{
    public function __construct(private RuleFiles $files, private CharacterRoller $roller)
    {
    }

    public function __invoke(SymfonyStyle $io): int
    {
        try {
            $files = $this->files->files();
        } catch (RulesNotLoaded $rulesNotLoaded) {
            $io->error($rulesNotLoaded->getMessage());

            return Command::FAILURE;
        }

        $found = 0;
        $owners = [];

        foreach ($files as $file) {
            $problems = $this->problems($file, $owners);

            if ([] !== $problems) {
                $found += \count($problems);
                $io->section($file);
                $io->listing($problems);
            }
        }

        if ($found > 0) {
            $io->error(\sprintf('Problems found: %d.', $found));

            return Command::FAILURE;
        }

        if ([] === $owners) {
            $io->warning('There are no creation rules to check.');

            return Command::SUCCESS;
        }

        $io->success(\sprintf('Creation rules that can be rolled: %d.', \count($owners)));

        return Command::SUCCESS;
    }

    /**
     * @param array<string, string> $owners the file of each key read so far, completed with those of this file
     *
     * @return list<string>
     */
    private function problems(string $file, array &$owners): array
    {
        try {
            $catalogue = $this->files->catalogue([$file => $this->files->document($file)]);
        } catch (InvalidDocument|RulesNotLoaded $invalid) {
            // Without the file, which titles the list already.
            return [($invalid->getPrevious() ?? $invalid)->getMessage()];
        }

        $problems = [];

        foreach ($catalogue->all() as $key => $rules) {
            if (isset($owners[$key])) {
                $problems[] = \sprintf('%s: These rules are already in %s.', $key, $owners[$key]);

                continue;
            }

            $owners[$key] = $file;

            try {
                $found = $this->roller->check($rules);
            } catch (GeneratorException $generatorException) {
                $found = [\sprintf('The generators cannot be used, as tilttek:generator:validate tells: %s', $generatorException->getMessage())];
            }

            foreach ($found as $problem) {
                $problems[] = \sprintf('%s: %s', $key, $problem);
            }
        }

        return $problems;
    }
}
