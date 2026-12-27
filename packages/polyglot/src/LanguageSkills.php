<?php

declare(strict_types=1);

namespace Tilttek\Polyglot;

use Tilttek\Polyglot\Exception\InvalidLanguage;

/**
 * The languages a character speaks, understands, reads and writes, each skill as a proficiency of 0 to 100, and the
 * scripts they know. A proficiency is the share of the words of a message the character gets: the application maps the
 * ranks of its game system to it.
 */
final readonly class LanguageSkills
{
    /**
     * @param array<int|string, non-empty-array<value-of<Skill>, int>> $proficiencies by language identifier, then by skill
     * @param array<int|string, true>                                  $scripts       the identifiers of the scripts known
     */
    private function __construct(private array $proficiencies = [], private array $scripts = [])
    {
    }

    public static function none(): self
    {
        return new self();
    }

    public function with(Language $language, Skill $skill, int $proficiency): self
    {
        if ($proficiency < 0 || $proficiency > 100) {
            throw InvalidLanguage::because(\sprintf('A proficiency is 0 to 100, not %d.', $proficiency));
        }

        $proficiencies = $this->proficiencies;
        $proficiencies[$language->id][$skill->value] = $proficiency;

        return new self($proficiencies, $this->scripts);
    }

    /**
     * The four skills at the same proficiency: a native or a fluent speaker, at 100.
     */
    public function withAll(Language $language, int $proficiency): self
    {
        $skills = $this;

        foreach (Skill::cases() as $skill) {
            $skills = $skills->with($language, $skill, $proficiency);
        }

        return $skills;
    }

    public function withScript(Script $script): self
    {
        return new self($this->proficiencies, $this->scripts + [$script->id => true]);
    }

    public function proficiency(Language $language, Skill $skill): int
    {
        return $this->ownProficiency($language->id, $skill);
    }

    /**
     * The proficiency a message is understood or read with: the character's own, or the best share a related language
     * gives when it is higher. Speaking and writing are never lent by a related language.
     */
    public function comprehension(Language $language, Skill $skill): int
    {
        $best = $this->proficiency($language, $skill);

        if (Skill::Understand !== $skill && Skill::Read !== $skill) {
            return $best;
        }

        foreach ($language->related as $id => $share) {
            $best = max($best, intdiv($this->ownProficiency($id, $skill) * $share, 100));
        }

        return $best;
    }

    public function knowsScript(Script $script): bool
    {
        return $this->scripts[$script->id] ?? false;
    }

    public function canSpeak(Language $language): bool
    {
        return $this->proficiency($language, Skill::Speak) > 0;
    }

    /**
     * Writing a language asks for its skill and for the script written with: the language's own, unless another one
     * is given.
     */
    public function canWrite(Language $language, ?Script $script = null): bool
    {
        $script ??= $language->script;

        return $script instanceof Script && $this->knowsScript($script) && $this->proficiency($language, Skill::Write) > 0;
    }

    /**
     * The skills of both, each at the higher proficiency: a character's own, and what a spell or an interpreter lends
     * them for a scene.
     */
    public function combinedWith(self $other): self
    {
        $proficiencies = $this->proficiencies;

        foreach ($other->proficiencies as $language => $skills) {
            foreach ($skills as $skill => $proficiency) {
                $proficiencies[$language][$skill] = max($proficiency, $proficiencies[$language][$skill] ?? $proficiency);
            }
        }

        return new self($proficiencies, $this->scripts + $other->scripts);
    }

    /**
     * @return list<string> the identifiers of the languages with at least one skill above 0, in the order first given;
     *                      a numeric identifier comes back as the string it was given as, not as the integer PHP keys it by
     */
    public function languageIds(): array
    {
        return array_map(strval(...), array_keys(array_filter($this->proficiencies, static fn (array $skills): bool => max($skills) > 0)));
    }

    /**
     * @return list<string> the identifiers of the scripts known, in the order first learned
     */
    public function scriptIds(): array
    {
        return array_map(strval(...), array_keys($this->scripts));
    }

    private function ownProficiency(int|string $languageId, Skill $skill): int
    {
        return $this->proficiencies[$languageId][$skill->value] ?? 0;
    }
}
