<?php

declare(strict_types=1);

namespace Tilttek\LarpCharacters;

/**
 * A batch as one HTML fragment for a paged-media renderer, such as phil/paged-media: an envelope cover per group when
 * the batch is grouped, then one sheet per character, each starting a page by the style sheet of `css()`, its inserts
 * after its fields. Every text is escaped; a long text keeps its paragraphs and its line breaks; picks and lists are
 * bulleted.
 *
 * ```html
 * <section class="larp-sheet" data-character="aldric">
 *   <h1 class="larp-sheet__name">Aldric the Grey</h1>
 *   <p class="larp-sheet__player">Player: Marie</p>
 *   <section class="larp-sheet__section" data-section="identity"><h2>Identity</h2>
 *     <dl><dt>Faction</dt><dd>North</dd></dl></section>
 * </section>
 * ```
 */
final readonly class HtmlSheets
{
    public function __construct(
        private Words $words = new Words(),
    ) {
    }

    public function render(Batch $batch): string
    {
        $html = '';

        foreach ($batch->groups() as $group) {
            if ($batch->isGrouped()) {
                $html .= \sprintf('<h1 class="larp-batch__cover">%s</h1>', self::escape($group->option ?? $this->words->others));
            }

            foreach ($group->sheets as $sheet) {
                $html .= $this->sheet($sheet);
            }
        }

        return $html;
    }

    /**
     * The style sheet the fragment needs: a page per sheet and per cover, a section kept whole when it fits.
     */
    public static function css(): string
    {
        return <<<'CSS'
            .larp-batch__cover, .larp-sheet { break-before: page; }
            .larp-sheet__section { break-inside: avoid; }
            .larp-sheet__insert h2 { break-after: avoid; }
            .larp-sheet__note { border-left: 2px solid; padding-left: 1em; }
            .larp-sheet__section dt { font-weight: bold; }
            .larp-sheet__blank { min-height: 2em; border-bottom: 1px solid; }
            CSS;
    }

    private function sheet(Sheet $sheet): string
    {
        $character = $sheet->character;
        $html = \sprintf('<section class="larp-sheet" data-character="%s"><h1 class="larp-sheet__name">%s</h1>', self::escape($character->id), self::escape($character->name));

        if (null !== $character->player) {
            $html .= \sprintf('<p class="larp-sheet__player">%s: %s</p>', self::escape($this->words->player), self::escape($character->player));
        }

        foreach ($sheet->sections as $section) {
            $html .= \sprintf('<section class="larp-sheet__section" data-section="%s"><h2>%s</h2><dl>', self::escape($section->section->key), self::escape($section->section->title));

            foreach ($section->lines as $line) {
                $html .= \sprintf('<dt>%s</dt>%s', self::escape($line->field->label), $this->value($line));
            }

            $html .= '</dl></section>';
        }

        foreach ($sheet->inserts as $insert) {
            $html .= $this->insert($insert);
        }

        return $html.'</section>';
    }

    private function insert(Insert $insert): string
    {
        $html = \sprintf('<section class="larp-sheet__insert" data-source="%s"><h2>%s</h2>', self::escape($insert->source), self::escape($insert->title));

        if (null !== $insert->text) {
            $html .= $this->paragraphs($insert->text);
        }

        foreach ($insert->teamNotes as $note) {
            $html .= \sprintf('<aside class="larp-sheet__note">%s</aside>', $this->paragraphs($note));
        }

        return $html.'</section>';
    }

    private function value(Line $line): string
    {
        $value = $line->value;

        return match (true) {
            null === $value => '<dd class="larp-sheet__blank"></dd>',
            \is_bool($value) => \sprintf('<dd>%s</dd>', self::escape($value ? $this->words->yes : $this->words->no)),
            \is_int($value) => \sprintf('<dd>%d</dd>', $value),
            \is_array($value) => \sprintf('<dd><ul>%s</ul></dd>', implode('', array_map(static fn (string $item): string => \sprintf('<li>%s</li>', self::escape($item)), $value))),
            FieldType::LongText === $line->field->type => \sprintf('<dd>%s</dd>', $this->paragraphs($value)),
            default => \sprintf('<dd>%s</dd>', self::escape($value)),
        };
    }

    /**
     * The paragraphs of a long text, split at its blank lines, each line break kept.
     */
    private function paragraphs(string $text): string
    {
        $paragraphs = [[]];

        foreach (explode("\n", str_replace(["\r\n", "\r"], "\n", $text)) as $line) {
            if ('' === trim($line)) {
                $paragraphs[] = [];
            } else {
                $paragraphs[array_key_last($paragraphs)][] = self::escape($line);
            }
        }

        return implode('', array_map(static fn (array $lines): string => \sprintf('<p>%s</p>', implode('<br>', $lines)), array_filter($paragraphs)));
    }

    private static function escape(string $text): string
    {
        return htmlspecialchars($text, \ENT_QUOTES | \ENT_SUBSTITUTE | \ENT_HTML5, 'UTF-8');
    }
}
