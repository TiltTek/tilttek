<?php

declare(strict_types=1);

namespace Tilttek\GameShelfBundle\Infrastructure\Form;

use Override;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\EnumType;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\File;
use Symfony\Component\Validator\Constraints\NotNull;
use Tilttek\GameCatalog\IdentifierScheme;
use Tilttek\GameShelf\ImportMode;

/**
 * The file a member exported, where from, and what becomes of the games it does not name.
 *
 * @extends AbstractType<ImportData>
 */
final class ImportType extends AbstractType
{
    /** The most the reader of the catalogue takes by default. */
    private const int BYTES = 2_097_152;

    #[Override]
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('file', FileType::class, [
                'label' => 'import.file',
                'help' => 'import.file_help',
                'attr' => ['accept' => '.csv,text/csv'],
                'constraints' => [new NotNull(), new File(maxSize: self::BYTES)],
            ])
            ->add('database', EnumType::class, [
                'label' => 'import.database',
                'class' => IdentifierScheme::class,
                // Wikidata exports no collection.
                'choices' => [IdentifierScheme::BoardGameGeek, IdentifierScheme::RpgGeek],
                'choice_label' => static fn (IdentifierScheme $database): string => 'import.'.$database->value,
                'expanded' => true,
                'constraints' => [new NotNull()],
            ])
            ->add('mode', EnumType::class, [
                'label' => 'import.mode',
                'help' => 'import.mode_help',
                'class' => ImportMode::class,
                'choice_label' => static fn (ImportMode $mode): string => 'import.'.$mode->value,
                'expanded' => true,
                'constraints' => [new NotNull()],
            ]);
    }

    #[Override]
    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['data_class' => ImportData::class, 'translation_domain' => Checks::DOMAIN, 'csrf_token_id' => 'tilttek_game_shelf_import']);
    }
}
