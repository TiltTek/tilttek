<?php

declare(strict_types=1);

namespace Tilttek\SessionSchedulerBundle\Infrastructure\Form;

use DateTimeImmutable;
use Override;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\DateType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\NotNull;
use Symfony\Component\Validator\Constraints\Range;
use Tilttek\SessionScheduler\DateProposal;

/**
 * The last day to plan sessions for, or to look for a free one, and then how many dates to propose.
 *
 * @extends AbstractType<array{through?: DateTimeImmutable|null, count?: int|null}>
 */
final class ThroughType extends AbstractType
{
    #[Override]
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder->add('through', DateType::class, [
            'label' => 'through.day',
            'widget' => 'single_text',
            'input' => 'datetime_immutable',
            'model_timezone' => 'UTC',
            'view_timezone' => 'UTC',
            'constraints' => [new NotNull(), new Range(min: '2000-01-01', max: '2999-12-31')],
        ]);

        if (true === $options['counted']) {
            $builder->add('count', IntegerType::class, ['label' => 'through.count', 'constraints' => [new NotNull(), new Range(min: 1, max: DateProposal::MAX_CANDIDATES)]]);
        }
    }

    #[Override]
    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['counted' => false, 'translation_domain' => Checks::DOMAIN, 'csrf_token_id' => 'tilttek_session_scheduler_through']);
        $resolver->setAllowedTypes('counted', 'bool');
    }
}
