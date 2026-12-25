<?php

declare(strict_types=1);

namespace Tilttek\SessionSchedulerBundle\Infrastructure\Form;

use Override;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\NotNull;
use Symfony\Component\Validator\Constraints\Range;
use Tilttek\SessionScheduler\SessionScheduler;

/**
 * How many days to postpone a session and the next ones by.
 *
 * @extends AbstractType<array{days?: int|null}>
 */
final class PostponeType extends AbstractType
{
    #[Override]
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder->add('days', IntegerType::class, ['label' => 'postpone.days', 'constraints' => [new NotNull(), new Range(min: 1, max: SessionScheduler::MAX_POSTPONE)]]);
    }

    #[Override]
    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['translation_domain' => Checks::DOMAIN, 'csrf_token_id' => 'tilttek_session_scheduler_postpone']);
    }
}
