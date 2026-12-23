<?php

declare(strict_types=1);

namespace Tilttek\Generator\Loading;

use FilesystemIterator;
use JsonException;
use LimitIterator;
use RecursiveArrayIterator;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use SplFileInfo;
use Symfony\Component\Yaml\Exception\ParseException;
use Symfony\Component\Yaml\Yaml;
use Tilttek\Generator\Definition\Catalog;
use Tilttek\Generator\Exception\InvalidDefinition;
use Tilttek\Generator\Limits;

/**
 * Reads lists and generators from YAML (`.yaml`, `.yml`) and JSON (`.json`) files, given one by one or by directory,
 * in the order of their paths. The number of files, their bytes and the values they hold are bounded by the limits: a
 * file too long is refused before it is decoded.
 */
final readonly class FileLoader
{
    private const array EXTENSIONS = ['yaml', 'yml', 'json'];

    public function __construct(private Reader $reader = new Reader(), private Limits $limits = new Limits())
    {
    }

    /**
     * @param list<string> $paths files and directories
     *
     * @throws InvalidDefinition
     */
    public function catalog(array $paths): Catalog
    {
        return $this->reader->catalog($this->read($paths));
    }

    /**
     * The decoded documents, by file path.
     *
     * @param list<string> $paths files and directories
     *
     * @return array<string, mixed>
     *
     * @throws InvalidDefinition
     */
    public function read(array $paths): array
    {
        $documents = [];
        $bytes = 0;
        $values = 0;

        foreach ($this->files($paths) as $file) {
            $contents = $this->contents($file);
            $bytes += \strlen($contents);

            if ($bytes > $this->limits->loadBytes) {
                throw InvalidDefinition::at($file, \sprintf('the files read together take more than %d bytes', $this->limits->loadBytes));
            }

            $documents[$file] = $this->decode($file, $contents);
            $values += $this->values($documents[$file], $this->limits->values - $values);

            if ($values > $this->limits->values) {
                throw InvalidDefinition::at($file, \sprintf('the files read together hold more than %d values', $this->limits->values));
            }
        }

        return $documents;
    }

    /**
     * The files of these paths, the directories searched in depth.
     *
     * @param list<string> $paths
     *
     * @return list<string>
     *
     * @throws InvalidDefinition
     */
    public function files(array $paths): array
    {
        $files = [];

        foreach ($paths as $path) {
            if (is_file($path)) {
                $files[] = $path;
                $this->countFiles($path, \count($files));

                continue;
            }

            if (!is_dir($path)) {
                throw InvalidDefinition::at($path, 'no such file or directory');
            }

            $found = [];

            /** @var SplFileInfo $file */
            foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($path, FilesystemIterator::SKIP_DOTS)) as $file) {
                if (\in_array(strtolower($file->getExtension()), self::EXTENSIONS, true)) {
                    $found[] = $file->getPathname();
                    $this->countFiles($path, \count($files) + \count($found));
                }
            }

            sort($found);
            array_push($files, ...$found);
        }

        return $files;
    }

    private function countFiles(string $path, int $count): void
    {
        if ($count > $this->limits->files) {
            throw InvalidDefinition::at($path, \sprintf('there are more than %d files to read', $this->limits->files));
        }
    }

    /**
     * The contents of a file, read no further than the limit: a file may grow after its size is asked for.
     */
    private function contents(string $file): string
    {
        $contents = @file_get_contents($file, length: self::past($this->limits->fileBytes));

        if (false === $contents) {
            throw InvalidDefinition::at($file, 'the file cannot be read');
        }

        if (\strlen($contents) > $this->limits->fileBytes) {
            throw InvalidDefinition::at($file, \sprintf('the file takes more than %d bytes', $this->limits->fileBytes));
        }

        return $contents;
    }

    /**
     * The values and arrays a document holds, counted up to one past the limit: YAML aliases that repeat an array share
     * it in memory, and unfold in whatever reads it.
     */
    private function values(mixed $document, int $limit): int
    {
        if (!\is_array($document)) {
            return 1;
        }

        return iterator_count(new LimitIterator(new RecursiveIteratorIterator(new RecursiveArrayIterator($document, RecursiveArrayIterator::CHILD_ARRAYS_ONLY), RecursiveIteratorIterator::SELF_FIRST), 0, self::past($limit)));
    }

    /**
     * One more than a limit, enough to see it passed; the largest integer, which nothing passes, stays as it is.
     *
     * @return positive-int
     */
    private static function past(int $limit): int
    {
        return max(1, $limit < \PHP_INT_MAX ? $limit + 1 : $limit);
    }

    private function decode(string $file, string $contents): mixed
    {
        try {
            if ('json' === strtolower(pathinfo($file, \PATHINFO_EXTENSION))) {
                return json_decode($contents, true, flags: \JSON_THROW_ON_ERROR);
            }

            return Yaml::parse($contents);
        } catch (JsonException|ParseException $exception) {
            throw InvalidDefinition::at($file, $exception->getMessage());
        }
    }
}
