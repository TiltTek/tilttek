<?php

declare(strict_types=1);

namespace Tilttek\GameShelfBundle\Infrastructure\Form;

use Override;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\EnumType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\NotNull;
use Tilttek\GameShelf\Visibility;

/**
 * Who sees the shelf and the wishlist, and whether the games are shown at the game nights.
 *
 * @extends AbstractType<SharingData>
 */
final class SharingType extends AbstractType
{
    #[Override]
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $visibility = [
            'class' => Visibility::class,
            'choice_label' => static fn (Visibility $visibility): string => 'visibility.'.$visibility->value,
            'expanded' => true,
            'constraints' => [new NotNull()],
        ];
        $builder
            ->add('shelf', EnumType::class, ['label' => 'sharing.shelf', 'help' => 'sharing.shelf_help'] + $visibility)
            ->add('wishlist', EnumType::class, ['label' => 'sharing.wishlist', 'help' => 'sharing.wishlist_help'] + $visibility)
            ->add('nights', CheckboxType::class, ['label' => 'sharing.nights', 'help' => 'sharing.nights_help', 'required' => false]);
    }

    #[Override]
    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['data_class' => SharingData::class, 'translation_domain' => Checks::DOMAIN, 'csrf_token_id' => 'tilttek_game_shelf_sharing']);
    }
}
