<?php

declare(strict_types=1);

namespace Tilttek\Polyglot;

/**
 * A language of the game world, and the script it is usually written with; without one, it is only spoken. Two
 * languages with the same identifier are the same language.
 */
final readonly class Language
{
    public string $id;

    public string $name;

    public function __construct(string $id, string $name, public ?Script $script = null)
    {
        $this->id = Guard::name($id, 'The identifier of a language');
        $this->name = Guard::name($name, 'The name of a language');
    }

    public function isWritten(): bool
    {
        return $this->script instanceof Script;
    }
}
