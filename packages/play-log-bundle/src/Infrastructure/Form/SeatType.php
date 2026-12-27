<?php

declare(strict_types=1);

namespace Tilttek\PlayLogBundle\Infrastructure\Form;

use Override;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\Range;
use Symfony\Contracts\Translation\TranslatorInterface;
use Tilttek\PlayLog\Seat;

/**
 * A line of the players: who, their score, and whether they won.
 *
 * @extends AbstractType<SeatData>
 */
final class SeatType extends AbstractType
{
    public function __construct(
        private readonly TranslatorInterface $translator,
    ) {
    }

    #[Override]
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        /** @var array<string, string> $players */
        $players = $options['players'];
        $builder
            ->add('who', ChoiceType::class, [
                'label' => 'seat.who',
                'required' => false,
                'placeholder' => 'seat.nobody',
                'choices' => [SeatData::GUEST, ...array_keys($players)],
                // The names are those of people, never keys of the catalogue.
                'choice_label' => fn (string $who): string => SeatData::GUEST === $who ? $this->translator->trans('seat.guest', [], Checks::DOMAIN) : $players[$who],
                'choice_translation_domain' => false,
            ])
            ->add('score', IntegerType::class, ['label' => 'seat.score', 'required' => false, 'constraints' => [new Range(min: -Seat::MAX_SCORE, max: Seat::MAX_SCORE)]])
            ->add('winner', CheckboxType::class, ['label' => 'seat.winner', 'required' => false]);
    }

    #[Override]
    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['data_class' => SeatData::class, 'players' => [], 'translation_domain' => Checks::DOMAIN]);
        $resolver->setAllowedTypes('players', 'string[]');
    }
}
