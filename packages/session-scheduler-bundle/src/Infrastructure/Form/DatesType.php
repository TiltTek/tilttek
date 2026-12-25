<?php

declare(strict_types=1);

namespace Tilttek\SessionSchedulerBundle\Infrastructure\Form;

use DateTimeImmutable;
use Override;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\DateTimeType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\Range;

/**
 * Dates to put to the table for a new session, on the wall clock of its series; those left empty are not asked.
 *
 * @extends AbstractType<array<string, DateTimeImmutable|null>>
 */
final class DatesType extends AbstractType
{
    /** The dates the form asks for: fields enough, without JavaScript to add one. */
    private const int DATES = 8;

    #[Override]
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        for ($number = 1; $number <= self::DATES; ++$number) {
            $builder->add('date'.$number, DateTimeType::class, [
                'label' => 'dates.date',
                'label_translation_parameters' => ['number' => $number],
                'required' => 1 === $number,
                'widget' => 'single_text',
                'input' => 'datetime_immutable',
                'model_timezone' => 'UTC',
                'view_timezone' => 'UTC',
                'constraints' => [new Range(min: '2000-01-01', max: '2999-12-31')],
            ]);
        }
    }

    #[Override]
    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['translation_domain' => Checks::DOMAIN, 'csrf_token_id' => 'tilttek_session_scheduler_dates']);
    }
}
