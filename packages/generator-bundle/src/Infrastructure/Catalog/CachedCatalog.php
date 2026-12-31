<?php

declare(strict_types=1);

namespace Tilttek\GeneratorBundle\Infrastructure\Catalog;

use Closure;
use RuntimeException;
use Symfony\Component\Config\Resource\DirectoryResource;
use Symfony\Component\Config\Resource\FileResource;
use Symfony\Component\Config\Resource\ResourceInterface;
use Symfony\Component\Config\ResourceCheckerConfigCache;
use Tilttek\Generator\Definition\Catalog;
use Tilttek\Generator\Exception\InvalidCatalog;
use Tilttek\Generator\Exception\InvalidDefinition;
use Tilttek\Generator\Loading\FileLoader;
use Tilttek\Generator\Loading\Reader;

/**
 * The application's lists and generators, read from their files once and kept in a file of the cache, from which each is
 * read when it is asked for; in debug, the cache is written again when a file or a directory changes, even in the second
 * the cache was written.
 */
final readonly class CachedCatalog
{
    /**
     * @param list<string> $paths   files and directories of YAML and JSON documents
     * @param string       $version what the cache was written with besides the files, such as the build of the container:
     *                              another one writes it again
     */
    public function __construct(
        private array $paths,
        private string $cacheFile,
        private bool $debug,
        private FileLoader $loader = new FileLoader(),
        private Reader $reader = new Reader(),
        private string $version = '',
    ) {
    }

    /**
     * The catalog of the cache, written first when it is not there or no longer fresh.
     *
     * @param ?Closure(Catalog): mixed $check   checks the whole catalog, and throws when it is not valid; called once, and
     *                                          again only after the cache is written or while the check fails
     * @param bool                     $refresh whether the cache is written again even when it is fresh
     *
     * @throws InvalidDefinition
     * @throws InvalidCatalog    when the check refuses the catalog
     */
    public function catalog(?Closure $check = null, bool $refresh = false): Catalog
    {
        $cache = new ResourceCheckerConfigCache($this->cacheFile, $this->debug ? [new FileChanges()] : []);
        $file = !$refresh && $cache->isFresh() ? CatalogFile::open($this->cacheFile, $this->version, $this->reader) : null;

        $file ??= $this->read($cache);

        if ($check instanceof Closure && !$file->checked) {
            $check($file->all());
            $file = $this->write($cache, $file->checkedContents());
        }

        return Catalog::onDemand($file);
    }

    /**
     * Reads the source of the documents from the files, not from the cache.
     *
     * @throws InvalidDefinition
     */
    public function fresh(): Catalog
    {
        return $this->loader->catalog($this->paths);
    }

    /**
     * The first directory of the paths, where a new generator is written.
     */
    public function directory(): ?string
    {
        foreach ($this->paths as $path) {
            if (is_dir($path)) {
                return $path;
            }
        }

        return null;
    }

    /**
     * Reads the files, and writes them in the cache as a catalog to check.
     *
     * @throws InvalidDefinition
     */
    private function read(ResourceCheckerConfigCache $cache): CatalogFile
    {
        $documents = $this->loader->read($this->paths);
        // Read whole before it is split: two lists or two generators of the same name are refused.
        $this->reader->catalog($documents);
        $resources = array_map(static fn (string $path): DirectoryResource|FileResource => is_dir($path) ? new DirectoryResource($path, '/\.(ya?ml|json)$/i') : new FileResource($path), $this->paths);

        return $this->write($cache, CatalogFile::contents($this->reader->split($documents), $this->version), $resources);
    }

    /**
     * @param ?list<ResourceInterface> $resources null to keep those the cache has
     */
    private function write(ResourceCheckerConfigCache $cache, string $contents, ?array $resources = null): CatalogFile
    {
        $cache->write($contents, $resources);

        return CatalogFile::open($this->cacheFile, $this->version, $this->reader) ?? throw new RuntimeException(\sprintf('The cache of the generators cannot be read from "%s".', $this->cacheFile));
    }
}
