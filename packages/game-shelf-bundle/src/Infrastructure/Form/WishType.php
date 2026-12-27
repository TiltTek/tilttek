<?php

declare(strict_types=1);

namespace Tilttek\GameShelfBundle\Infrastructure\Form;

use Override;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\EnumType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Tilttek\GameShelf\WishKind;
use Tilttek\GameShelf\WishLevel;

/**
 * What a member wishes of a game, and how much.
 *
 * @extends AbstractType<WishData>
 */
final class WishType extends AbstractType
{
    #[Override]
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('kinds', EnumType::class, [
                'label' => 'wish.kinds',
                'class' => WishKind::class,
                'choice_label' => static fn (WishKind $kind): string => 'kind.'.$kind->value,
                'multiple' => true,
                'expanded' => true,
            ])
            ->add('level', EnumType::class, [
                'label' => 'wish.level',
                'help' => 'wish.level_help',
                'class' => WishLevel::class,
                'choice_label' => static fn (WishLevel $level): string => 'level.'.$level->value,
                'required' => false,
                'placeholder' => 'level.none',
            ]);
    }

    #[Override]
    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['data_class' => WishData::class, 'translation_domain' => Checks::DOMAIN, 'csrf_token_id' => 'tilttek_game_shelf_wish']);
    }
}
