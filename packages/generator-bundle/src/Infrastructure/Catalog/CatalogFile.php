<?php

declare(strict_types=1);

namespace Tilttek\GeneratorBundle\Infrastructure\Catalog;

use JsonException;
use Override;
use RuntimeException;
use SplFileObject;
use Tilttek\Generator\Definition\Catalog;
use Tilttek\Generator\Definition\Contract\CatalogSource;
use Tilttek\Generator\Definition\EntryList;
use Tilttek\Generator\Definition\GeneratorDefinition;
use Tilttek\Generator\Loading\Reader;

/**
 * The cache of a catalog, as data and never as code: a first line in JSON that says where each list and each generator
 * is, then each of them as a JSON document, read alone when it is asked for.
 *
 * The file stays open: a long-running process keeps reading the catalog it started with after another one replaces it.
 *
 * @phpstan-type Parts array{lists: array<string, array<string, mixed>>, generators: array<string, array<string, mixed>>}
 * @phpstan-type Places array<string, array{int, int}>
 */
final class CatalogFile implements CatalogSource
{
    private ?Catalog $all = null;

    /**
     * @param Places $lists      the offset and the length of each list, by name
     * @param Places $generators the offset and the length of each generator, by name
     * @param int    $start      where the first document starts
     */
    private function __construct(
        private readonly SplFileObject $file,
        private readonly Reader $reader,
        private readonly string $version,
        public readonly bool $checked,
        private readonly array $lists,
        private readonly array $generators,
        private readonly int $start,
    ) {
    }

    /**
     * What to write in the file of a catalog no one checked yet.
     *
     * @param Parts $parts
     *
     * @throws JsonException
     */
    public static function contents(array $parts, string $version): string
    {
        $body = '';
        $places = ['lists' => [], 'generators' => []];

        foreach (['lists', 'generators'] as $kind) {
            foreach ($parts[$kind] as $name => $document) {
                $json = json_encode($document, \JSON_THROW_ON_ERROR);
                $places[$kind][$name] = [\strlen($body), \strlen($json)];
                $body .= $json;
            }
        }

        return self::header($version, false, $places['lists'], $places['generators']).$body;
    }

    /**
     * What to write in the file once the catalog it holds is checked: the same documents, without reading them again.
     *
     * @throws JsonException
     */
    public function checkedContents(): string
    {
        return self::header($this->version, true, $this->lists, $this->generators).implode('', array_map($this->text(...), $this->lists)).implode('', array_map($this->text(...), $this->generators));
    }

    /**
     * The file, or null when it cannot be read or was written by another version.
     */
    public static function open(string $path, string $version, Reader $reader): ?self
    {
        try {
            $file = new SplFileObject($path);
            $line = $file->fgets();
        } catch (RuntimeException) {
            return null;
        }

        $header = json_decode($line, true);

        if (!\is_array($header) || $version !== ($header['version'] ?? null)) {
            return null;
        }

        /** @var array{version: string, checked: bool, lists: Places, generators: Places} $header as `contents()` writes it */
        return new self($file, $reader, $version, $header['checked'], $header['lists'], $header['generators'], \strlen($line));
    }

    #[Override]
    public function hasList(string $name): bool
    {
        return isset($this->lists[$name]);
    }

    #[Override]
    public function hasGenerator(string $name): bool
    {
        return isset($this->generators[$name]);
    }

    #[Override]
    public function list(string $name): ?EntryList
    {
        return isset($this->lists[$name]) ? $this->reader->catalog(['the cache' => $this->read($this->lists[$name])])->list($name) : null;
    }

    #[Override]
    public function generator(string $name): ?GeneratorDefinition
    {
        return isset($this->generators[$name]) ? $this->reader->catalog(['the cache' => $this->read($this->generators[$name])])->generator($name) : null;
    }

    #[Override]
    public function all(): Catalog
    {
        if (!$this->all instanceof Catalog) {
            $documents = [];

            foreach ($this->parts() as $kind => $parts) {
                foreach ($parts as $name => $document) {
                    $documents[$kind.' > '.$name] = $document;
                }
            }

            $this->all = $this->reader->catalog($documents);
        }

        return $this->all;
    }

    /**
     * Every document of the file, by name.
     *
     * @return Parts
     */
    private function parts(): array
    {
        return ['lists' => array_map($this->read(...), $this->lists), 'generators' => array_map($this->read(...), $this->generators)];
    }

    /**
     * @param Places $lists
     * @param Places $generators
     *
     * @throws JsonException
     */
    private static function header(string $version, bool $checked, array $lists, array $generators): string
    {
        return json_encode(['version' => $version, 'checked' => $checked, 'lists' => $lists, 'generators' => $generators], \JSON_THROW_ON_ERROR)."\n";
    }

    /**
     * @param array{int, int} $place
     *
     * @return array<string, mixed>
     */
    private function read(array $place): array
    {
        $document = json_decode($this->text($place), true, flags: \JSON_THROW_ON_ERROR);

        /** @var array<string, mixed> $document as `contents()` writes it */
        return $document;
    }

    /**
     * @param array{int, int} $place
     */
    private function text(array $place): string
    {
        [$offset, $length] = $place;
        $this->file->fseek($this->start + $offset);

        return (string) $this->file->fread($length);
    }
}
