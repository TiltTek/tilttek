<?php

declare(strict_types=1);

namespace Tilttek\CosplayContestBundle\Infrastructure\Form;

use Override;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\EnumType;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Form\Extension\Core\Type\HiddenType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\File;
use Symfony\Component\Validator\Constraints\Length;
use Symfony\Component\Validator\Constraints\NotBlank;
use Symfony\Component\Validator\Constraints\NotNull;
use Symfony\Component\Validator\Constraints\Range;
use Tilttek\CosplayContest\Division;
use Tilttek\CosplayContest\Entry;
use Tilttek\CosplayContest\PhotoConsent;
use Tilttek\CosplayContestBundle\Infrastructure\Http\Screens;

/**
 * The form of an entry. The division is chosen once: an entry changes division by a new registration.
 *
 * @extends AbstractType<EntryData>
 */
final class EntryType extends AbstractType
{
    private const array AUDIO = ['audio/mpeg', 'audio/mp4', 'audio/x-m4a', 'audio/ogg', 'application/ogg', 'audio/flac', 'audio/x-flac', 'audio/wav', 'audio/x-wav', 'audio/vnd.wave'];

    #[Override]
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        /** @var array<string, string> $people */
        $people = $options['people'];
        /** @var array<string, string> $divisions */
        $divisions = $options['divisions'];

        if (true === $options['is_new']) {
            $builder->add('key', HiddenType::class)->add('division', ChoiceType::class, [
                'label' => 'entry.division',
                'choices' => array_map(strval(...), array_keys($divisions)),
                'choice_label' => static fn (string $division): string => $divisions[$division],
                'choice_translation_domain' => false,
                'placeholder' => 'entry.choose',
                'constraints' => [new NotBlank()],
            ]);
        } else {
            $builder->add('seen', HiddenType::class);
        }

        if ([] !== $people) {
            $builder->add('people', ChoiceType::class, [
                'label' => true === $options['is_new'] ? 'entry.others' : 'entry.people',
                'help' => 'entry.people_help',
                'required' => false,
                'multiple' => true,
                'expanded' => true,
                'choices' => array_map(strval(...), array_keys($people)),
                'choice_label' => static fn (string $person): string => $people[$person],
                'choice_translation_domain' => false,
            ]);
        }

        $builder
            ->add('character', TextType::class, ['label' => 'entry.character', 'attr' => ['maxlength' => Entry::MAX_CHARACTER], 'constraints' => [new NotBlank(), new Length(max: Entry::MAX_CHARACTER)]])
            ->add('source', TextType::class, ['label' => 'entry.source', 'help' => 'entry.source_help', 'attr' => ['maxlength' => Entry::MAX_SOURCE], 'constraints' => [new NotBlank(), new Length(max: Entry::MAX_SOURCE)]])
            ->add('stageSeconds', IntegerType::class, ['label' => 'entry.seconds', 'help' => 'entry.seconds_help', 'attr' => ['min' => 1, 'max' => Division::MAX_STAGE_SECONDS], 'constraints' => [new NotNull(), new Range(min: 1, max: Division::MAX_STAGE_SECONDS)]])
            ->add('photos', EnumType::class, ['class' => PhotoConsent::class, 'label' => 'entry.photos', 'expanded' => true, 'choice_label' => static fn (PhotoConsent $consent): string => 'photos.'.$consent->value, 'constraints' => [new NotNull()]])
            ->add('minor', CheckboxType::class, ['label' => 'entry.minor', 'help' => true === $options['keeps_minor'] ? 'entry.minor_kept' : null, 'required' => false, 'disabled' => $options['keeps_minor']])
            ->add('guardianConsent', CheckboxType::class, ['label' => true === $options['confirms'] ? 'entry.guardian_confirm' : 'entry.guardian', 'help' => match ([$options['confirms'], $options['unconfirmed']]) {
                [true, true] => 'entry.guardian_said',
                [false, true] => 'entry.guardian_waiting',
                default => 'entry.guardian_help',
            }, 'required' => false]);

        if (true === $options['takes_music']) {
            $builder->add('file', FileType::class, ['label' => 'entry.music', 'help' => true === $options['has_music'] ? 'entry.music_replace' : 'entry.music_help', 'required' => false, 'attr' => ['accept' => 'audio/*'], 'constraints' => [new File(maxSize: '20M', mimeTypes: self::AUDIO)]]);
        }

        if (true === $options['has_music']) {
            $builder->add('withoutMusic', CheckboxType::class, ['label' => 'entry.without_music', 'required' => false]);
        }
    }

    #[Override]
    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['data_class' => EntryData::class, 'people' => [], 'divisions' => [], 'is_new' => false, 'keeps_minor' => false, 'confirms' => false, 'unconfirmed' => false, 'has_music' => false, 'takes_music' => false, 'translation_domain' => Screens::DOMAIN, 'csrf_token_id' => 'tilttek_cosplay_contest_entry']);
        $resolver->setAllowedTypes('people', 'string[]');
        $resolver->setAllowedTypes('divisions', 'string[]');
        $resolver->setAllowedTypes('is_new', 'bool');
        $resolver->setAllowedTypes('keeps_minor', 'bool');
        $resolver->setAllowedTypes('confirms', 'bool');
        $resolver->setAllowedTypes('unconfirmed', 'bool');
        $resolver->setAllowedTypes('has_music', 'bool');
        $resolver->setAllowedTypes('takes_music', 'bool');
    }
}
