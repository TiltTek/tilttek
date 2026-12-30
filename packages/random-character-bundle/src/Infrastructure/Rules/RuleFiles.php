<?php

declare(strict_types=1);

namespace Tilttek\RandomCharacterBundle\Infrastructure\Rules;

use Symfony\Component\Config\Resource\DirectoryResource;
use Symfony\Component\Config\Resource\FileExistenceResource;
use Symfony\Component\Config\Resource\FileResource;
use Symfony\Component\Finder\Finder;
use Tilttek\RandomCharacter\Exception\InvalidDocument;
use Tilttek\RandomCharacter\Exception\InvalidRules;
use Tilttek\RandomCharacter\Format\RulesReader;
use Tilttek\RandomCharacter\Format\Syntax;
use Tilttek\RandomCharacter\RulesCatalogue;
use Tilttek\RandomCharacterBundle\Application\Exception\RulesNotLoaded;

/**
 * The YAML and JSON documents of the creation rules: those of the configuration, or of the default directory when the
 * configuration names none and that directory exists.
 */
final readonly class RuleFiles
{
    private const string NAMES = '/\.(ya?ml|json)$/i';

    /**
     * @param ?list<string> $paths     files and directories, or null for the default directory
     * @param string        $directory the default directory
     */
    public function __construct(
        private ?array $paths,
        private string $directory,
        private RulesReader $reader = new RulesReader(),
    ) {
    }

    /**
     * The files, in the order of the paths, then of their names.
     *
     * @return list<string>
     *
     * @throws RulesNotLoaded when a path of the configuration does not exist
     */
    public function files(): array
    {
        $files = [];

        foreach ($this->paths() as $path) {
            if (is_file($path)) {
                $files[] = $path;

                continue;
            }

            if (!is_dir($path)) {
                throw RulesNotLoaded::at($path, 'there is no such file or directory.');
            }

            foreach (new Finder()->files()->in($path)->name(self::NAMES)->sortByName() as $file) {
                $files[] = $file->getPathname();
            }
        }

        return array_values(array_unique($files));
    }

    /**
     * The document of a file, decoded and not yet read as rules.
     *
     * @return array<mixed>
     *
     * @throws InvalidDocument
     * @throws RulesNotLoaded
     */
    public function document(string $file): array
    {
        // One byte more than the reader takes: enough for it to refuse a longer file, which is never read whole.
        $text = is_readable($file) ? file_get_contents($file, length: RulesReader::MAX_BYTES + 1) : false;

        if (false === $text) {
            throw RulesNotLoaded::at($file, 'the file cannot be read.');
        }

        return $this->reader->decode($text, Syntax::ofPath($file));
    }

    /**
     * The rules of every document, in one catalogue.
     *
     * @param array<string, array<mixed>> $documents by file
     *
     * @throws RulesNotLoaded
     */
    public function catalogue(array $documents): RulesCatalogue
    {
        $rules = [];

        foreach ($documents as $file => $document) {
            try {
                $catalogue = $this->reader->catalogue($document);
            } catch (InvalidDocument $invalid) {
                throw RulesNotLoaded::at($file, $invalid->getMessage(), $invalid);
            }

            foreach ($catalogue->all() as $key => $creation) {
                if (isset($rules[$key])) {
                    throw RulesNotLoaded::at($file, \sprintf('the rules "%s" are already those of another document.', $key));
                }

                $rules[$key] = $creation;
            }
        }

        try {
            return new RulesCatalogue(...array_values($rules));
        } catch (InvalidRules $invalidRules) {
            throw RulesNotLoaded::at(implode(', ', $this->paths()), $invalidRules->getMessage(), $invalidRules);
        }
    }

    /**
     * What makes the rules kept in the cache stale, in debug.
     *
     * @return list<DirectoryResource|FileExistenceResource|FileResource>
     */
    public function resources(): array
    {
        $resources = array_map(static fn (string $path): DirectoryResource|FileResource => is_dir($path) ? new DirectoryResource($path, self::NAMES) : new FileResource($path), $this->paths());

        // The default directory may be made later.
        return null === $this->paths ? [new FileExistenceResource($this->directory), ...$resources] : $resources;
    }

    /**
     * @return list<string>
     */
    private function paths(): array
    {
        return $this->paths ?? (is_dir($this->directory) ? [$this->directory] : []);
    }
}
