<?php

declare(strict_types=1);

namespace Tilttek\CampaignWiki\Internal;

use Normalizer;

/**
 * The key a name is compared by: two names that read the same — "Duke  Orlo" and "duke orlo", "Café" composed or not —
 * have the same key, so that a mention finds its page however it was typed.
 *
 * @internal
 */
final class Name
{
    private function __construct()
    {
    }

    /** The key of a name of valid UTF-8. */
    public static function key(string $name): string
    {
        $normalized = Normalizer::normalize($name, Normalizer::FORM_KC);
        $folded = mb_convert_case(\is_string($normalized) ? $normalized : $name, \MB_CASE_FOLD, 'UTF-8');

        return trim((string) preg_replace('/\s+/u', ' ', $folded));
    }
}
