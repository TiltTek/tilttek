<?php

declare(strict_types=1);

namespace Tilttek\RandomCharacterBundle\Infrastructure\Rules;

use Override;
use Symfony\Component\Config\ConfigCache;
use Symfony\Component\HttpKernel\CacheWarmer\CacheWarmerInterface;
use Tilttek\RandomCharacter\Exception\InvalidDocument;
use Tilttek\RandomCharacter\RulesCatalogue;
use Tilttek\RandomCharacterBundle\Application\Exception\RulesNotLoaded;

/**
 * The creation rules of the application, read from their files when the cache is warmed up, or at their first use, and
 * kept there; in debug, they are read again when a file changes.
 *
 * Only documents that were read as rules are written: a wrong one stops the warm-up, and names its file.
 */
final readonly class CachedRules implements CacheWarmerInterface
{
    private const string FILE = '/tilttek_random_character/rules.php';

    public function __construct(
        private RuleFiles $files,
        private string $cacheDirectory,
        private bool $debug,
    ) {
    }

    /**
     * @throws RulesNotLoaded
     */
    public function catalogue(): RulesCatalogue
    {
        $cache = new ConfigCache($this->cacheDirectory.self::FILE, $this->debug);

        return $cache->isFresh() ? $this->files->catalogue($this->documents(require $cache->getPath())) : $this->write($cache);
    }

    /**
     * @return list<string>
     *
     * @throws RulesNotLoaded
     */
    #[Override]
    public function warmUp(string $cacheDir, ?string $buildDir = null): array
    {
        // The directory given, not that of the service: `cache:clear` warms up another one, then swaps them.
        $this->write(new ConfigCache($cacheDir.self::FILE, $this->debug));

        return [];
    }

    #[Override]
    public function isOptional(): bool
    {
        return true;
    }

    /**
     * @throws RulesNotLoaded
     */
    private function write(ConfigCache $cache): RulesCatalogue
    {
        $documents = [];

        foreach ($this->files->files() as $file) {
            try {
                $documents[$file] = $this->files->document($file);
            } catch (InvalidDocument $invalid) {
                throw RulesNotLoaded::at($file, $invalid->getMessage(), $invalid);
            }
        }

        $catalogue = $this->files->catalogue($documents);
        $json = addcslashes(json_encode($documents, \JSON_THROW_ON_ERROR), "'\\");
        $cache->write("<?php\n\nreturn json_decode('".$json."', true, flags: \\JSON_THROW_ON_ERROR);\n", $this->files->resources());

        return $catalogue;
    }

    /**
     * @return array<string, array<mixed>>
     */
    private function documents(mixed $cached): array
    {
        $documents = [];

        foreach (\is_array($cached) ? $cached : [] as $file => $document) {
            $documents[(string) $file] = \is_array($document) ? $document : [];
        }

        return $documents;
    }
}
