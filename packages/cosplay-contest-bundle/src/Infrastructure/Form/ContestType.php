<?php

declare(strict_types=1);

namespace Tilttek\CosplayContestBundle\Infrastructure\Form;

use Override;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Event\PreSubmitEvent;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\CollectionType;
use Symfony\Component\Form\Extension\Core\Type\DateTimeType;
use Symfony\Component\Form\Extension\Core\Type\HiddenType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\FormEvents;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\Length;
use Symfony\Component\Validator\Constraints\NotBlank;
use Symfony\Component\Validator\Constraints\NotNull;
use Symfony\Component\Validator\Constraints\Range;
use Symfony\Component\Validator\Constraints\Regex;
use Tilttek\CosplayContest\Contest;
use Tilttek\CosplayContestBundle\Infrastructure\Http\Screens;

/**
 * The settings of a contest. Its identifier, which its address shows, is chosen once.
 *
 * @extends AbstractType<ContestData>
 */
final class ContestType extends AbstractType
{
    #[Override]
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        if (true === $options['is_new']) {
            $builder->add('id', TextType::class, ['label' => 'contest.id', 'help' => 'contest.id_help', 'attr' => ['maxlength' => 64], 'constraints' => [new NotBlank(), new Regex('/^[a-z0-9][a-z0-9-]{0,63}$/D')]]);
        } else {
            $builder->add('seen', HiddenType::class);
        }

        $builder
            ->add('name', TextType::class, ['label' => 'contest.name', 'attr' => ['maxlength' => Contest::MAX_NAME], 'constraints' => [new NotBlank(), new Length(max: Contest::MAX_NAME)]])
            ->add('opens', DateTimeType::class, ['label' => 'contest.opens', 'widget' => 'single_text', 'input' => 'datetime_immutable', 'model_timezone' => 'UTC', 'constraints' => [new NotNull()]])
            ->add('closes', DateTimeType::class, ['label' => 'contest.closes', 'widget' => 'single_text', 'input' => 'datetime_immutable', 'model_timezone' => 'UTC', 'constraints' => [new NotNull()]])
            ->add('divisions', CollectionType::class, ['label' => 'contest.divisions', 'help' => 'contest.divisions_help', 'entry_type' => DivisionType::class, 'entry_options' => ['label' => false], 'allow_add' => true, 'prototype' => false, 'error_bubbling' => false])
            ->add('entriesPerPerson', IntegerType::class, ['label' => 'contest.per_person', 'attr' => ['min' => 1, 'max' => Contest::MAX_ENTRIES_PER_PERSON], 'constraints' => [new NotNull(), new Range(min: 1, max: Contest::MAX_ENTRIES_PER_PERSON)]])
            ->add('changeoverSeconds', IntegerType::class, ['label' => 'contest.changeover', 'attr' => ['min' => 0, 'max' => Contest::MAX_CHANGEOVER_SECONDS], 'constraints' => [new NotNull(), new Range(min: 0, max: Contest::MAX_CHANGEOVER_SECONDS)]])
            ->add('showAt', DateTimeType::class, ['label' => 'contest.show_at', 'required' => false, 'widget' => 'single_text', 'input' => 'datetime_immutable', 'model_timezone' => 'UTC'])
            ->add('judgingOpens', DateTimeType::class, ['label' => 'contest.judging_opens', 'required' => false, 'widget' => 'single_text', 'input' => 'datetime_immutable', 'model_timezone' => 'UTC'])
            ->add('judgingCloses', DateTimeType::class, ['label' => 'contest.judging_closes', 'required' => false, 'widget' => 'single_text', 'input' => 'datetime_immutable', 'model_timezone' => 'UTC'])
            ->add('voteOpens', DateTimeType::class, ['label' => 'contest.vote_opens', 'required' => false, 'widget' => 'single_text', 'input' => 'datetime_immutable', 'model_timezone' => 'UTC'])
            ->add('voteCloses', DateTimeType::class, ['label' => 'contest.vote_closes', 'required' => false, 'widget' => 'single_text', 'input' => 'datetime_immutable', 'model_timezone' => 'UTC'])
            ->add('bestInShow', CheckboxType::class, ['label' => 'contest.best_in_show', 'required' => false])
            ->add('published', CheckboxType::class, ['label' => 'contest.published', 'required' => false]);

        // One line more than a contest has divisions is refused by the check of the divisions; the others are never built.
        $builder->addEventListener(FormEvents::PRE_SUBMIT, static function (PreSubmitEvent $event): void {
            $data = $event->getData();

            if (\is_array($data) && \is_array($data['divisions'] ?? null)) {
                $data['divisions'] = \array_slice(array_values($data['divisions']), 0, Contest::MAX_DIVISIONS + 1);
                $event->setData($data);
            }
        });
    }

    #[Override]
    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['data_class' => ContestData::class, 'is_new' => false, 'translation_domain' => Screens::DOMAIN, 'csrf_token_id' => 'tilttek_cosplay_contest_settings']);
        $resolver->setAllowedTypes('is_new', 'bool');
    }
}
