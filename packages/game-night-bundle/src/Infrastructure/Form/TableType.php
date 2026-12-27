<?php

declare(strict_types=1);

namespace Tilttek\GameNightBundle\Infrastructure\Form;

use Override;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\HiddenType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\NotNull;
use Symfony\Component\Validator\Constraints\Range;
use Tilttek\GameNight\Table;

/**
 * The seats of a table, who leads it, and whether it keeps the game shown.
 *
 * @extends AbstractType<TableData>
 */
final class TableType extends AbstractType
{
    #[Override]
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        /** @var array<string, string> $leaders */
        $leaders = $options['leaders'];

        if (\is_string($options['title'])) {
            $builder->add('game', CheckboxType::class, ['label' => 'table.game', 'label_translation_parameters' => ['title' => $options['title']], 'help' => 'table.game_help', 'required' => false]);
        }

        $builder
            ->add('seats', IntegerType::class, ['label' => 'table.seats', 'attr' => ['min' => 1, 'max' => Table::MAX_SEATS], 'constraints' => [new NotNull(), new Range(min: 1, max: Table::MAX_SEATS)]])
            ->add('leader', ChoiceType::class, [
                'label' => 'table.leader',
                'help' => 'table.leader_help',
                'required' => false,
                'placeholder' => 'table.nobody',
                'choices' => array_keys($leaders),
                // The names are those of people, never keys of the catalogue.
                'choice_label' => static fn (string $leader): string => $leaders[$leader],
                'choice_translation_domain' => false,
            ])
            ->add('key', HiddenType::class)
            ->add('seen', HiddenType::class);
    }

    #[Override]
    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['data_class' => TableData::class, 'leaders' => [], 'title' => null, 'translation_domain' => Checks::DOMAIN, 'csrf_token_id' => 'tilttek_game_night_table']);
        $resolver->setAllowedTypes('leaders', 'string[]');
        $resolver->setAllowedTypes('title', ['null', 'string']);
    }
}
