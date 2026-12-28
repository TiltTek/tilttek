<?php

declare(strict_types=1);

namespace Tilttek\RandomCharacterBundle\Infrastructure\View;

use Symfony\Contracts\Translation\TranslatorInterface;
use Twig\Attribute\AsTwigFunction;

/**
 * The words the pages give to a key of the documents: the translation `rules.<key>`, `fields.<key>` or `values.<key>` that
 * the application writes in the texts of the bundle, or the key itself, made readable.
 */
final readonly class Labels
{
    public const string DOMAIN = 'tilttek_random_character';

    public function __construct(private TranslatorInterface $translator)
    {
    }

    public function rules(string $key): string
    {
        return $this->label('rules', $key);
    }

    public function field(string $key): string
    {
        return $this->label('fields', $key);
    }

    /**
     * The label of a value in a structured result, `tilttek_character_label(key)` in a template.
     */
    #[AsTwigFunction('tilttek_character_label')]
    public function value(int|string $key): string
    {
        return $this->label('values', (string) $key);
    }

    private function label(string $kind, string $key): string
    {
        $id = $kind.'.'.$key;
        $label = $this->translator->trans($id, [], self::DOMAIN);

        return $label === $id ? mb_ucfirst(trim(strtr($key, '._-', '   '))) : $label;
    }
}
