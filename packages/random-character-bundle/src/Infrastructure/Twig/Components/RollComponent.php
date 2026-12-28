<?php

declare(strict_types=1);

namespace Tilttek\RandomCharacterBundle\Infrastructure\Twig\Components;

use Symfony\Contracts\Translation\TranslatorInterface;
use Symfony\UX\TwigComponent\Attribute\AsTwigComponent;
use Tilttek\RandomCharacter\CreationRules;
use Tilttek\RandomCharacter\RulesCatalogue;
use Tilttek\RandomCharacterBundle\Infrastructure\View\Labels;
use Tilttek\RandomCharacterBundle\Infrastructure\View\Wording;
use Tilttek\RpgSystems\Systems;

/**
 * The button that rolls a character, on any page of the application: `<twig:TilttekRandomCharacter:Roll />` with the choice
 * of the rules, by system, or `<twig:TilttekRandomCharacter:Roll rules="lanterns.wanderer" />` for one set of rules. It
 * works without JavaScript, and draws nothing while the pages are off or when there are no such rules.
 */
#[AsTwigComponent(name: 'TilttekRandomCharacter:Roll', template: '@TilttekRandomCharacter/components/Roll.html.twig', exposePublicProps: false)]
final class RollComponent
{
    /** The only rules the button rolls; the person chooses when null. */
    public ?string $rules = null;

    /** The rules chosen at first. */
    public ?string $selected = null;

    public function __construct(
        private readonly bool $enabled,
        private readonly RulesCatalogue $catalogue,
        private readonly Systems $systems,
        private readonly Labels $labels,
        private readonly TranslatorInterface $translator,
    ) {
    }

    /**
     * The rules offered, under the name of their system.
     *
     * @return array<array-key, list<array{key: string, label: string}>>
     */
    public function choices(): array
    {
        $choices = [];

        foreach ($this->offered() as $rules) {
            $system = $this->systems->has($rules->system) ? $this->systems->get($rules->system)->name(Wording::locale($this->translator->getLocale())) : $rules->system;
            $choices[$system][] = ['key' => $rules->key, 'label' => $this->labels->rules($rules->key)];
        }

        return $choices;
    }

    /**
     * The key of the rules when there is no choice to make.
     */
    public function only(): ?string
    {
        $offered = $this->offered();

        return 1 === \count($offered) ? $offered[0]->key : null;
    }

    /**
     * @return list<CreationRules>
     */
    private function offered(): array
    {
        if (!$this->enabled) {
            return [];
        }

        if (null === $this->rules) {
            return array_values($this->catalogue->all());
        }

        return $this->catalogue->has($this->rules) ? [$this->catalogue->get($this->rules)] : [];
    }
}
