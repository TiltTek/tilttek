<?php

declare(strict_types=1);

namespace Tilttek\GameNightBundle\Infrastructure\Form;

use Override;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\HiddenType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\Count;
use Symfony\Component\Validator\Constraints\NotNull;
use Symfony\Component\Validator\Constraints\Range;
use Symfony\Contracts\Translation\TranslatorInterface;
use Tilttek\GameNight\GameNight;
use Tilttek\GameNight\Table;

/**
 * Where a game was played, by whom, and for how long.
 *
 * @extends AbstractType<PlayedData>
 */
final class PlayedType extends AbstractType
{
    public function __construct(
        private readonly TranslatorInterface $translator,
    ) {
    }

    #[Override]
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        /** @var array<string, array{number: int, game: string}> $tables */
        $tables = $options['tables'];
        /** @var array<string, string> $players */
        $players = $options['players'];
        $builder
            ->add('table', ChoiceType::class, [
                'label' => 'played.table',
                'placeholder' => 'plan.choose',
                'choices' => array_keys($tables),
                'choice_label' => fn (string $table): string => $this->translator->trans('' === $tables[$table]['game'] ? 'table.number' : 'table.name', $tables[$table], Checks::DOMAIN),
                'choice_translation_domain' => false,
                'constraints' => [new NotNull()],
            ])
            ->add('players', ChoiceType::class, [
                'label' => 'played.players',
                'help' => 'played.players_help',
                'multiple' => true,
                'expanded' => true,
                'choices' => array_keys($players),
                // The names are those of people, never keys of the catalogue.
                'choice_label' => static fn (string $player): string => $players[$player],
                'choice_translation_domain' => false,
                'constraints' => [new Count(min: 1, max: Table::MAX_SEATS)],
            ])
            ->add('guests', IntegerType::class, ['label' => 'played.guests', 'help' => 'played.guests_help', 'attr' => ['min' => 0, 'max' => Table::MAX_SEATS], 'constraints' => [new NotNull(), new Range(min: 0, max: Table::MAX_SEATS)]])
            ->add('minutes', IntegerType::class, ['label' => 'played.minutes', 'required' => false, 'attr' => ['min' => 1, 'max' => GameNight::MAX_MINUTES], 'constraints' => [new Range(min: 1, max: GameNight::MAX_MINUTES)]])
            ->add('key', HiddenType::class);
    }

    #[Override]
    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['data_class' => PlayedData::class, 'tables' => [], 'players' => [], 'translation_domain' => Checks::DOMAIN, 'csrf_token_id' => 'tilttek_game_night_played']);
        $resolver->setAllowedTypes('tables', 'array[]');
        $resolver->setAllowedTypes('players', 'string[]');
    }
}
