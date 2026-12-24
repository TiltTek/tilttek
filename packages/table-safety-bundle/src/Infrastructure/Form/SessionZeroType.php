<?php

declare(strict_types=1);

namespace Tilttek\TableSafetyBundle\Infrastructure\Form;

use Override;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\HiddenType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\Form\FormView;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Tilttek\TableSafety\SessionZero\Question;
use Tilttek\TableSafety\SessionZero\QuestionKind;
use Tilttek\TableSafety\SessionZero\Template;

/**
 * The form of a session zero: one field per question of the table's template, in order — a text area, a group of
 * radio buttons or a group of checkboxes. A question the game master wrote shows their prompt and labels; a built-in
 * one is translated from its key. Its data is the answers by question key, as `Template::answer()` takes them. A hidden
 * field, `QUESTIONS`, says which questions the page showed, so that an answer is never saved under another one.
 *
 * @extends AbstractType<array<string, string|list<string>|null>>
 */
final class SessionZeroType extends AbstractType
{
    /** The field of the template's fingerprint; no question key starts with an underscore. */
    public const string QUESTIONS = '_questions';

    #[Override]
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $template = $options['template'];
        \assert($template instanceof Template);
        $builder->add(self::QUESTIONS, HiddenType::class, ['mapped' => false, 'data' => $template->fingerprint()]);

        foreach ($template->questions() as $question) {
            $label = $question->prompt ?? 'session_zero.questions.'.$question->key;
            $common = ['label' => $label, 'required' => $question->required, 'translation_domain' => $question->isWritten() ? false : 'tilttek_table_safety'];

            if (QuestionKind::Text === $question->kind) {
                $builder->add($question->key, TextareaType::class, [...$common, 'attr' => ['maxlength' => Question::MAX_ANSWER_LENGTH, 'rows' => 3]]);

                continue;
            }

            $builder->add($question->key, ChoiceType::class, [
                ...$common,
                'choices' => $this->choices($question),
                'expanded' => true,
                'multiple' => QuestionKind::Choices === $question->kind,
                'placeholder' => false,
                'choice_translation_domain' => $question->isWritten() ? false : 'tilttek_table_safety',
            ]);
        }
    }

    /**
     * A form shown again names the questions it shows now, not those of the page it was sent from.
     */
    #[Override]
    public function finishView(FormView $view, FormInterface $form, array $options): void
    {
        $template = $options['template'];
        \assert($template instanceof Template);
        $view[self::QUESTIONS]->vars['value'] = $template->fingerprint();
    }

    #[Override]
    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setRequired('template')->setAllowedTypes('template', Template::class);
        $resolver->setDefaults(['translation_domain' => 'tilttek_table_safety']);
    }

    /**
     * @return array<string, string> the option keys by their label
     */
    private function choices(Question $question): array
    {
        $choices = [];

        foreach ($question->options as $option => $label) {
            $choices[$label ?? 'session_zero.options.'.$question->key.'.'.$option] = (string) $option;
        }

        return $choices;
    }
}
