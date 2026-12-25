<?php

declare(strict_types=1);

namespace Tilttek\SessionSchedulerBundle\Infrastructure\Form;

use DateTimeImmutable;
use Override;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\DateTimeType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\NotNull;
use Symfony\Component\Validator\Constraints\Range;

/**
 * The start of a session, on the wall clock of its series.
 *
 * @extends AbstractType<array{startsAt?: DateTimeImmutable|null}>
 */
final class StartType extends AbstractType
{
    #[Override]
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder->add('startsAt', DateTimeType::class, [
            'label' => 'start.starts_at',
            'widget' => 'single_text',
            'input' => 'datetime_immutable',
            'model_timezone' => 'UTC',
            'view_timezone' => 'UTC',
            'constraints' => [new NotNull(), new Range(min: '2000-01-01', max: '2999-12-31')],
        ]);
    }

    #[Override]
    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['translation_domain' => Checks::DOMAIN, 'csrf_token_id' => 'tilttek_session_scheduler_start']);
    }
}
