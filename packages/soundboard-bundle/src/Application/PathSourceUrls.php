<?php

declare(strict_types=1);

namespace Tilttek\SoundboardBundle\Application;

use Override;
use Tilttek\SoundboardBundle\Application\Contract\SourceUrls;

/**
 * The sources as addresses of the application's own site: an `https://` address or a path from the root is played as
 * it is, any other source is a file under the base path, each segment encoded. A protocol-relative `//host` source is
 * taken as a file name, never as another host, and an `http://` one too: a page served over HTTPS would not play it.
 */
final readonly class PathSourceUrls implements SourceUrls
{
    public const string BASE = '/sounds/';

    private string $base;

    public function __construct(string $base = self::BASE)
    {
        $this->base = rtrim($base, '/').'/';
    }

    #[Override]
    public function url(string $source): string
    {
        if (str_starts_with($source, 'https://') || (str_starts_with($source, '/') && !str_starts_with($source, '//'))) {
            return $source;
        }

        return $this->base.implode('/', array_map(rawurlencode(...), explode('/', ltrim($source, '/'))));
    }
}
