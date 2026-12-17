<?php

declare(strict_types=1);

namespace Tilttek\LarpCharacters\Tests\Benchmark;

use Tilttek\LarpCharacters\Batch;
use Tilttek\LarpCharacters\Character;
use Tilttek\LarpCharacters\CharacterCodec;
use Tilttek\LarpCharacters\Copy;
use Tilttek\LarpCharacters\Field;
use Tilttek\LarpCharacters\FieldType;
use Tilttek\LarpCharacters\HtmlSheets;
use Tilttek\LarpCharacters\Order;
use Tilttek\LarpCharacters\Section;
use Tilttek\LarpCharacters\SheetTemplate;
use Tilttek\LarpCharacters\Visibility;

/**
 * What the hot paths cost on a large game: 1 000 characters on a template of 60 fields in six sections, read back from
 * their stored form, moved to a newer template, sorted and grouped in a batch, and printed as HTML.
 */
final readonly class LarpCharactersBench
{
    private SheetTemplate $template;

    private SheetTemplate $newer;

    /** @var list<Character> */
    private array $characters;

    /** @var list<array<string, mixed>> */
    private array $stored;

    public function __construct()
    {
        $this->template = $this->template(1, 10);
        $this->newer = $this->template(2, 5);
        $codec = new CharacterCodec();
        $characters = [];

        for ($i = 0; $i < 1_000; ++$i) {
            $character = $this->template->character('c'.$i, 'Character '.(1_000 - $i), 0 === $i % 9 ? null : 'Player '.$i)
                ->with('faction', ['North', 'South', 'Free cities'][$i % 3]);

            foreach ($this->template->fields() as $field) {
                $character = match ($field->key) {
                    'faction' => $character,
                    default => $character->with($field->key, match ($field->type) {
                        FieldType::Number => $i % 10,
                        FieldType::LongText => "A background of character {$i}.\n\nIn two paragraphs.",
                        FieldType::List => ['A contact', 'Another contact'],
                        default => 'A line',
                    }),
                };
            }

            $characters[] = $character;
        }

        $this->characters = $characters;
        $this->stored = array_map($codec->toArray(...), $characters);
    }

    public function benchReadBack(): void
    {
        $codec = new CharacterCodec();

        foreach ($this->stored as $data) {
            $codec->fromArray($data, $this->template);
        }
    }

    public function benchRebase(): void
    {
        $codec = new CharacterCodec();

        foreach ($this->stored as $data) {
            $codec->rebase($data, $this->newer);
        }
    }

    public function benchSortedAndGrouped(): void
    {
        Batch::of($this->template, Copy::Team, ...$this->characters)->sortedBy(Order::Name)->groupedBy('faction')->sheets();
    }

    public function benchPrintedAsHtml(): void
    {
        new HtmlSheets()->render(Batch::of($this->template, Copy::Player, ...$this->characters)->sortedBy(Order::Player)->groupedBy('faction'));
    }

    private function template(int $version, int $max): SheetTemplate
    {
        $sections = [];

        for ($s = 0; $s < 6; ++$s) {
            $fields = 0 === $s ? [Field::choice('faction', 'Faction', ['North', 'South', 'Free cities'])->required()] : [];

            for ($f = 0 === $s ? 1 : 0; $f < 10; ++$f) {
                $key = \sprintf('f%d-%d', $s, $f);
                $fields[] = match ($f % 4) {
                    0 => Field::number($key, 'Number '.$key, 0, $max),
                    1 => Field::longText($key, 'Background '.$key)->required(),
                    2 => Field::list($key, 'List '.$key),
                    default => Field::text($key, 'Text '.$key)->withVisibility(0 === $s % 2 ? Visibility::Player : Visibility::Team),
                };
            }

            $sections[] = Section::of('s'.$s, 'Section '.$s, ...$fields);
        }

        return SheetTemplate::of('bench', $version, ...$sections);
    }
}
