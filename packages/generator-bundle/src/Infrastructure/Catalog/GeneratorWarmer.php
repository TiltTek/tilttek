<?php

declare(strict_types=1);

namespace Tilttek\GeneratorBundle\Infrastructure\Catalog;

use Override;
use Symfony\Component\HttpKernel\CacheWarmer\CacheWarmerInterface;
use Tilttek\Generator\Exception\InvalidCatalog;
use Tilttek\Generator\Exception\InvalidDefinition;

/**
 * Reads, checks and compiles the whole catalog when the cache is warmed up, so that the first draw after a deployment
 * does not. A catalog that is not valid stops the warm-up, with every problem listed.
 */
final readonly class GeneratorWarmer implements CacheWarmerInterface
{
    public function __construct(private GeneratorFactory $factory)
    {
    }

    /**
     * @return list<string>
     *
     * @throws InvalidDefinition
     * @throws InvalidCatalog
     */
    #[Override]
    public function warmUp(string $cacheDir, ?string $buildDir = null): array
    {
        $this->factory->warmUp();

        return [];
    }

    #[Override]
    public function isOptional(): bool
    {
        return true;
    }
}
