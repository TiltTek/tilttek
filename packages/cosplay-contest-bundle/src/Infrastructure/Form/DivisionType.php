<?php

declare(strict_types=1);

namespace Tilttek\CosplayContestBundle\Infrastructure\Form;

use Override;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\HiddenType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\Length;
use Symfony\Component\Validator\Constraints\Range;
use Tilttek\CosplayContest\Division;
use Tilttek\CosplayContestBundle\Infrastructure\Http\Screens;

/**
 * @extends AbstractType<DivisionData>
 */
final class DivisionType extends AbstractType
{
    #[Override]
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('id', HiddenType::class)
            ->add('label', TextType::class, ['label' => 'division.label', 'required' => false, 'attr' => ['maxlength' => Division::MAX_LABEL], 'constraints' => [new Length(max: Division::MAX_LABEL)]])
            ->add('capacity', IntegerType::class, ['label' => 'division.capacity', 'required' => false, 'attr' => ['min' => 1, 'max' => Division::MAX_CAPACITY], 'constraints' => [new Range(min: 1, max: Division::MAX_CAPACITY)]])
            ->add('stageSeconds', IntegerType::class, ['label' => 'division.seconds', 'required' => false, 'attr' => ['min' => Division::MIN_STAGE_SECONDS, 'max' => Division::MAX_STAGE_SECONDS], 'constraints' => [new Range(min: Division::MIN_STAGE_SECONDS, max: Division::MAX_STAGE_SECONDS)]]);
    }

    #[Override]
    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['data_class' => DivisionData::class, 'translation_domain' => Screens::DOMAIN]);
    }
}
