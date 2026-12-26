<?php

declare(strict_types=1);

namespace Tilttek\Polyglot;

use Tilttek\Polyglot\Exception\InvalidLanguage;

/**
 * A language of the game world, and the script it is usually written with; without one, it is only spoken. Two
 * languages with the same identifier are the same language, whatever their names and their related languages.
 */
final readonly class Language
{
    public string $id;

    public string $name;

    /**
     * @param array<int|string, int> $related by language identifier, the share of a proficiency in it, 1 to 100, that
     *                                        also serves in this language
     */
    public function __construct(string $id, string $name, public ?Script $script = null, public array $related = [])
    {
        $this->id = Guard::name($id, 'The identifier of a language');
        $this->name = Guard::name($name, 'The name of a language');

        foreach ($related as $relatedId => $share) {
            Guard::name((string) $relatedId, 'The identifier of a related language');

            if ((string) $relatedId === $id) {
                throw InvalidLanguage::because(\sprintf('The language "%s" is not related to itself.', $id));
            }

            if ($share < 1 || $share > 100) {
                throw InvalidLanguage::because(\sprintf('The share a related language gives is 1 to 100, not %d.', $share));
            }
        }
    }

    /**
     * Whoever understands or reads the other language gets this one at that share of their proficiency, in percent:
     * at 50, a fluent speaker of Aquan gets half of a message in Ignan. One way only, and never through a third
     * language: relate the other language too when it goes both ways.
     */
    public function relatedTo(self $other, int $share): self
    {
        return new self($this->id, $this->name, $this->script, [$other->id => $share] + $this->related);
    }

    public function isWritten(): bool
    {
        return $this->script instanceof Script;
    }
}
