<?php

declare(strict_types=1);

namespace Tilttek\GmScreen\Internal;

use Tilttek\GmScreen\Exception\InvalidScreen;

/**
 * The shape of every identifier, key and reference the library takes. An identifier is stable and opaque, never a name
 * or an address: it holds no "@". It starts with a letter, so that PHP never reads it as an integer key. A key names a
 * panel within one screen, and is shorter. A reference names a reference table or a condition, as their own catalogues
 * key them: it may start with a digit.
 *
 * @internal
 */
final class Identifier
{
    public const int MAX_LENGTH = 128;

    public const int MAX_KEY_LENGTH = 64;

    private const string IDENTIFIER = '/^[A-Za-z][A-Za-z0-9_.:-]{0,127}$/D';

    private const string KEY = '/^[A-Za-z][A-Za-z0-9_.:-]{0,63}$/D';

    private const string REFERENCE = '/^[A-Za-z0-9][A-Za-z0-9_.:-]{0,127}$/D';

    private function __construct()
    {
    }

    /**
     * @param string $what "a screen", "a campaign", "a member"
     *
     * @throws InvalidScreen when the value is not an identifier
     */
    public static function check(string $value, string $what): string
    {
        if (1 !== preg_match(self::IDENTIFIER, $value)) {
            throw InvalidScreen::because(\sprintf('The identifier of %s is 1 to %d letters, digits, "_", ".", ":" or "-", starting with a letter.', $what, self::MAX_LENGTH));
        }

        return $value;
    }

    /**
     * @throws InvalidScreen when the value is not the key of a panel
     */
    public static function key(string $value): string
    {
        if (1 !== preg_match(self::KEY, $value)) {
            throw InvalidScreen::because(\sprintf('The key of a panel is 1 to %d letters, digits, "_", ".", ":" or "-", starting with a letter.', self::MAX_KEY_LENGTH));
        }

        return $value;
    }

    /**
     * Distinct references, in their order, at least one and at most so many.
     *
     * @param list<string> $references
     *
     * @return list<string>
     *
     * @throws InvalidScreen when there are none or too many, one is not a reference, or one comes twice
     */
    public static function references(array $references, int $max): array
    {
        if ([] === $references || \count($references) > $max) {
            throw InvalidScreen::because(\sprintf('A panel of tables or conditions names 1 to %d of them.', $max));
        }

        foreach ($references as $reference) {
            if (1 !== preg_match(self::REFERENCE, $reference)) {
                throw InvalidScreen::because(\sprintf('A reference is 1 to %d letters, digits, "_", ".", ":" or "-", starting with a letter or a digit.', self::MAX_LENGTH));
            }
        }

        if (\count(array_unique($references)) !== \count($references)) {
            throw InvalidScreen::because('A panel names a table or a condition twice.');
        }

        return $references;
    }
}
