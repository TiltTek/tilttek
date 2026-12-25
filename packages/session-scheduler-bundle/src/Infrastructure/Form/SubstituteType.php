<?php

declare(strict_types=1);

namespace Tilttek\SessionSchedulerBundle\Infrastructure\Form;

use Override;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * Who runs a session in place of the series' game master, or nobody.
 *
 * @extends AbstractType<array{gameMaster?: string|null}>
 */
final class SubstituteType extends AbstractType
{
    #[Override]
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        /** @var array<string, string> $members */
        $members = $options['members'];
        $builder->add('gameMaster', ChoiceType::class, [
            'label' => 'substitute.game_master',
            'placeholder' => 'substitute.nobody',
            'required' => false,
            'choices' => array_map(strval(...), array_keys($members)),
            'choice_label' => static fn (string $member): string => $members[$member],
            'choice_translation_domain' => false,
        ]);
    }

    #[Override]
    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['members' => [], 'translation_domain' => Checks::DOMAIN, 'csrf_token_id' => 'tilttek_session_scheduler_substitute']);
        $resolver->setAllowedTypes('members', 'string[]');
    }
}
