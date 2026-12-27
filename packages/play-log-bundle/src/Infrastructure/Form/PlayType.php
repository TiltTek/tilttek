<?php

declare(strict_types=1);

namespace Tilttek\PlayLogBundle\Infrastructure\Form;

use Override;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Event\PreSubmitEvent;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\CollectionType;
use Symfony\Component\Form\Extension\Core\Type\DateTimeType;
use Symfony\Component\Form\Extension\Core\Type\EnumType;
use Symfony\Component\Form\Extension\Core\Type\HiddenType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\FormEvents;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\Length;
use Symfony\Component\Validator\Constraints\NotNull;
use Symfony\Component\Validator\Constraints\Range;
use Symfony\Component\Validator\Constraints\Sequentially;
use Tilttek\PlayLog\Play;
use Tilttek\PlayLog\Result;

/**
 * A play of a game already chosen: how it ended, its players, and what is known of its date, its length and its place.
 *
 * @extends AbstractType<PlayData>
 */
final class PlayType extends AbstractType
{
    #[Override]
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        /** @var array<string, string> $groups */
        $groups = $options['groups'];
        $builder
            ->add('result', EnumType::class, ['class' => Result::class, 'label' => 'play.result', 'choice_label' => static fn (Result $result): string => 'results.'.$result->value, 'constraints' => [new NotNull()]])
            ->add('seats', CollectionType::class, ['label' => 'play.seats', 'help' => 'play.seats_help', 'entry_type' => SeatType::class, 'entry_options' => ['label' => false, 'players' => $options['players']], 'allow_add' => true, 'prototype' => false, 'error_bubbling' => false])
            ->add('playedAt', DateTimeType::class, ['label' => 'play.played_at', 'help' => 'play.played_at_help', 'required' => false, 'widget' => 'single_text', 'input' => 'datetime_immutable', 'model_timezone' => 'UTC', 'constraints' => [new Range(min: '1900-01-01')]])
            ->add('minutes', IntegerType::class, ['label' => 'play.minutes', 'required' => false, 'attr' => ['min' => 1, 'max' => Play::MAX_MINUTES], 'constraints' => [new Range(min: 1, max: Play::MAX_MINUTES)]])
            ->add('place', TextType::class, ['label' => 'play.place', 'help' => 'play.place_help', 'required' => false, 'attr' => ['maxlength' => Play::MAX_PLACE], 'constraints' => [new Sequentially([new Length(max: Play::MAX_PLACE), Checks::place()])]])
            ->add('version', HiddenType::class)
            ->add('key', HiddenType::class);

        if ([] !== $groups) {
            $builder->add('group', ChoiceType::class, [
                'label' => 'play.group',
                'help' => 'play.group_help',
                'required' => false,
                'placeholder' => 'play.no_group',
                'choices' => array_keys($groups),
                'choice_label' => static fn (string $group): string => $groups[$group],
                'choice_translation_domain' => false,
            ]);
        }

        // One line more than a play has seats is refused by the check of the seats; the others are never built.
        $builder->addEventListener(FormEvents::PRE_SUBMIT, static function (PreSubmitEvent $event): void {
            $data = $event->getData();

            if (\is_array($data) && \is_array($data['seats'] ?? null)) {
                $data['seats'] = \array_slice(array_values($data['seats']), 0, Play::MAX_SEATS + 1);
                $event->setData($data);
            }
        });
    }

    #[Override]
    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['data_class' => PlayData::class, 'players' => [], 'groups' => [], 'translation_domain' => Checks::DOMAIN, 'csrf_token_id' => 'tilttek_play_log_play']);
        $resolver->setAllowedTypes('players', 'string[]');
        $resolver->setAllowedTypes('groups', 'string[]');
    }
}
