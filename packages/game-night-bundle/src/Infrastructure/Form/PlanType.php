<?php

declare(strict_types=1);

namespace Tilttek\GameNightBundle\Infrastructure\Form;

use Override;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\DateTimeType;
use Symfony\Component\Form\Extension\Core\Type\HiddenType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\NotNull;
use Symfony\Component\Validator\Constraints\Range;

/**
 * When and where a night is held, and who hosts it when the member may choose.
 *
 * @extends AbstractType<PlanData>
 */
final class PlanType extends AbstractType
{
    #[Override]
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        /** @var array<string, string> $venues */
        $venues = $options['venues'];
        /** @var array<string, string> $hosts */
        $hosts = $options['hosts'];
        $moment = ['model_timezone' => 'UTC', 'constraints' => [new NotNull(), new Range(max: '2999-12-31')]];
        $builder
            ->add('startsAt', DateTimeType::class, ['label' => 'plan.starts_at'] + $moment)
            ->add('endsAt', DateTimeType::class, ['label' => 'plan.ends_at', 'help' => 'plan.ends_at_help'] + $moment)
            ->add('venue', ChoiceType::class, [
                'label' => 'plan.venue',
                'placeholder' => 'plan.choose',
                'choices' => array_keys($venues),
                // The names are the application's, never keys of the catalogue.
                'choice_label' => static fn (string $venue): string => $venues[$venue],
                'choice_translation_domain' => false,
                'constraints' => [new NotNull()],
            ])
            ->add('key', HiddenType::class);

        if ([] !== $hosts) {
            $builder->add('host', ChoiceType::class, [
                'label' => 'plan.host',
                'choices' => array_keys($hosts),
                'choice_label' => static fn (string $host): string => $hosts[$host],
                'choice_translation_domain' => false,
                'constraints' => [new NotNull()],
            ]);
        }
    }

    #[Override]
    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['data_class' => PlanData::class, 'venues' => [], 'hosts' => [], 'translation_domain' => Checks::DOMAIN, 'csrf_token_id' => 'tilttek_game_night_plan']);
        $resolver->setAllowedTypes('venues', 'string[]');
        $resolver->setAllowedTypes('hosts', 'string[]');
    }
}
