<?php

declare(strict_types=1);

namespace Tilttek\GameShelfBundle\Infrastructure\Form;

use Override;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\EnumType;
use Symfony\Component\Form\Extension\Core\Type\HiddenType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\Length;
use Tilttek\GameShelf\Copy;
use Tilttek\GameShelf\CopyStatus;

/**
 * The statuses of a copy, its edition, where it is kept and whether it may leave the house.
 *
 * @extends AbstractType<CopyData>
 */
final class CopyType extends AbstractType
{
    #[Override]
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('statuses', EnumType::class, [
                'label' => 'copy.statuses',
                'class' => CopyStatus::class,
                'choice_label' => static fn (CopyStatus $status): string => 'status.'.$status->value,
                'multiple' => true,
                'expanded' => true,
            ])
            ->add('edition', TextType::class, ['label' => 'copy.edition', 'help' => 'copy.edition_help', 'required' => false, 'attr' => ['maxlength' => Copy::MAX_EDITION], 'constraints' => [new Length(max: Copy::MAX_EDITION)]])
            ->add('location', TextType::class, ['label' => 'copy.location', 'help' => 'copy.location_help', 'required' => false, 'attr' => ['maxlength' => Copy::MAX_LOCATION], 'constraints' => [new Length(max: Copy::MAX_LOCATION)]])
            ->add('bringable', CheckboxType::class, ['label' => 'copy.bringable', 'help' => 'copy.bringable_help', 'required' => false])
            ->add('key', HiddenType::class);
    }

    #[Override]
    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['data_class' => CopyData::class, 'translation_domain' => Checks::DOMAIN, 'csrf_token_id' => 'tilttek_game_shelf_copy']);
    }
}
