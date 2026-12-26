<?php

declare(strict_types=1);

namespace Tilttek\CosplayContestBundle\Infrastructure\Form;

use Override;
use Phil\ProposalReview\Criterion;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\NotNull;
use Symfony\Component\Validator\Constraints\Range;
use Tilttek\CosplayContestBundle\Infrastructure\Http\Screens;

/**
 * The grid of a judge: a whole number for each criterion.
 *
 * @extends AbstractType<array<string, int|null>>
 */
final class ScoreType extends AbstractType
{
    #[Override]
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        /** @var list<Criterion> $criteria */
        $criteria = $options['criteria'];

        foreach ($criteria as $criterion) {
            $builder->add($criterion->id, IntegerType::class, [
                'label' => 'criteria.'.$criterion->id,
                'help' => 'jury.grid',
                'help_translation_parameters' => ['min' => $criterion->min, 'max' => $criterion->max, 'weight' => $criterion->weight],
                'attr' => ['min' => $criterion->min, 'max' => $criterion->max],
                'constraints' => [new NotNull(), new Range(min: $criterion->min, max: $criterion->max)],
            ]);
        }
    }

    #[Override]
    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['translation_domain' => Screens::DOMAIN, 'csrf_token_id' => 'tilttek_cosplay_contest_score']);
        $resolver->setRequired('criteria');
        $resolver->setAllowedTypes('criteria', Criterion::class.'[]');
    }
}
