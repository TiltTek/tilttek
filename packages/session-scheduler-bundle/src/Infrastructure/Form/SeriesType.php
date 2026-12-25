<?php

declare(strict_types=1);

namespace Tilttek\SessionSchedulerBundle\Infrastructure\Form;

use Override;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\DateTimeType;
use Symfony\Component\Form\Extension\Core\Type\DateType;
use Symfony\Component\Form\Extension\Core\Type\EnumType;
use Symfony\Component\Form\Extension\Core\Type\HiddenType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\TimezoneType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\NotNull;
use Symfony\Component\Validator\Constraints\Range;
use Tilttek\SessionScheduler\Series;

/**
 * When a table meets, who plays, and what it asks of its players.
 *
 * @extends AbstractType<SeriesData>
 */
final class SeriesType extends AbstractType
{
    #[Override]
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        /** @var array<string, string> $members */
        $members = $options['members'];
        /** @var array<string, string> $masters */
        $masters = $options['masters'];
        $people = ['choice_translation_domain' => false];
        $builder
            ->add('startsAt', DateTimeType::class, [
                'label' => 'series.starts_at',
                'help' => 'series.starts_at_help',
                'widget' => 'single_text',
                'input' => 'datetime_immutable',
                'model_timezone' => 'UTC',
                'view_timezone' => 'UTC',
                'constraints' => [new NotNull(), new Range(min: '2000-01-01', max: '2999-12-31')],
            ])
            ->add('timeZone', TimezoneType::class, [
                'label' => 'series.time_zone',
                'help' => 'series.time_zone_help',
                'intl' => true,
                // A zone the list does not have, such as an offset, is chosen again rather than replaced by the first one.
                'placeholder' => 'series.time_zone_choose',
                'constraints' => [new NotNull()],
            ])
            ->add('repeat', EnumType::class, [
                'label' => 'series.repeat',
                'class' => Repeat::class,
                'choices' => true === $options['kept'] ? [Repeat::Kept, ...Repeat::offered()] : Repeat::offered(),
                'choice_label' => static fn (Repeat $repeat): string => 'repeat.'.$repeat->value,
                'constraints' => [new NotNull()],
            ])
            ->add('until', DateType::class, [
                'label' => 'series.until',
                'help' => 'series.until_help',
                'widget' => 'single_text',
                'input' => 'datetime_immutable',
                'model_timezone' => 'UTC',
                'view_timezone' => 'UTC',
                'required' => false,
                'constraints' => [new Range(min: '2000-01-01', max: '2999-12-31')],
            ])
            ->add('minutes', IntegerType::class, ['label' => 'series.minutes', 'constraints' => [new NotNull(), new Range(min: Series::MIN_MINUTES, max: Series::MAX_MINUTES)]]);

        if ([] !== $masters) {
            $builder->add('gameMaster', ChoiceType::class, [
                'label' => 'series.game_master',
                'help' => 'series.game_master_help',
                'choices' => array_keys($masters),
                // The names are the application's, never keys of the catalogue.
                'choice_label' => static fn (string $member): string => $masters[$member],
                'constraints' => [new NotNull()],
            ] + $people);
        }

        $builder
            ->add('players', ChoiceType::class, [
                'label' => 'series.players',
                'help' => 'series.players_help',
                // The boxes are a group named by the label, which the default theme of Symfony ties to nothing.
                'label_attr' => ['id' => 'tilttek-session-scheduler-players'],
                'attr' => ['role' => 'group', 'aria-labelledby' => 'tilttek-session-scheduler-players'],
                'multiple' => true,
                'expanded' => true,
                'required' => false,
                'choices' => array_map(strval(...), array_keys($members)),
                'choice_label' => static fn (string $member): string => $members[$member],
            ] + $people)
            ->add('quorum', IntegerType::class, ['label' => 'series.quorum', 'help' => 'series.quorum_help', 'constraints' => [new NotNull(), new Range(min: 1, max: Series::MAX_PLAYERS)]])
            ->add('notice', IntegerType::class, ['label' => 'series.notice', 'help' => 'series.notice_help', 'constraints' => [new NotNull(), new Range(min: 0, max: Series::MAX_NOTICE)]])
            ->add('reminder', IntegerType::class, ['label' => 'series.reminder', 'help' => 'series.reminder_help', 'required' => false, 'constraints' => [new Range(min: 1, max: Series::MAX_REMINDER)]])
            ->add('key', HiddenType::class)
            ->add('version', HiddenType::class);
    }

    #[Override]
    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['data_class' => SeriesData::class, 'members' => [], 'masters' => [], 'kept' => false, 'translation_domain' => Checks::DOMAIN, 'csrf_token_id' => 'tilttek_session_scheduler_series']);
        $resolver->setAllowedTypes('members', 'string[]');
        $resolver->setAllowedTypes('masters', 'string[]');
        $resolver->setAllowedTypes('kept', 'bool');
    }
}
