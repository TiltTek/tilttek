<?php

declare(strict_types=1);

namespace Tilttek\GameShelfBundle\Infrastructure\Form;

use Override;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\Length;
use Symfony\Component\Validator\Constraints\Range;
use Tilttek\GameShelf\Note;

/**
 * What a member keeps of a game for themselves: a rating, the plays, tags and a comment.
 *
 * @extends AbstractType<NoteData>
 */
final class NoteType extends AbstractType
{
    /** The tags with the separators between them. */
    private const int TAGS = Note::MAX_TAGS * (Note::MAX_TAG + 2);

    #[Override]
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('rating', IntegerType::class, ['label' => 'note.rating', 'help' => 'note.rating_help', 'required' => false, 'attr' => ['min' => 1, 'max' => 10], 'constraints' => [new Range(min: 1, max: 10)]])
            ->add('plays', IntegerType::class, ['label' => 'note.plays', 'required' => false, 'attr' => ['min' => 0, 'max' => Note::MAX_PLAYS], 'constraints' => [new Range(min: 0, max: Note::MAX_PLAYS)]])
            ->add('tags', TextType::class, ['label' => 'note.tags', 'help' => 'note.tags_help', 'required' => false, 'attr' => ['maxlength' => self::TAGS], 'constraints' => [new Length(max: self::TAGS)]])
            ->add('comment', TextareaType::class, [
                'label' => 'note.comment',
                'help' => 'note.comment_help',
                'required' => false,
                'attr' => ['maxlength' => Note::MAX_COMMENT, 'rows' => 6],
                'constraints' => [new Length(max: Note::MAX_COMMENT)],
            ]);
    }

    #[Override]
    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['data_class' => NoteData::class, 'translation_domain' => Checks::DOMAIN, 'csrf_token_id' => 'tilttek_game_shelf_note']);
    }
}
