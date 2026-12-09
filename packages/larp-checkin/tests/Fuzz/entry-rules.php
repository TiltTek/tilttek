<?php

declare(strict_types=1);

/*
 * The fuzz target of the stored form of a rulebook, run by `phil-dev fuzz`: any JSON text gives a rulebook or the
 * library's own exception, never another error; a rulebook written back reads back to the same form, each of its
 * rules parses for the bundle, and the expression admits exactly the participants the refusals let through.
 */
use Phil\Checkin\CheckpointId;
use Phil\CheckinBundle\Infrastructure\Rules\CheckpointRules;
use Symfony\Component\ExpressionLanguage\ExpressionLanguage;
use Tilttek\LarpCheckin\EntryRulebook;
use Tilttek\LarpCheckin\Exception\InvalidLarpCheckin;

require getenv('PHIL_DEV_AUTOLOAD');

/** @var PhpFuzzer\Config $config */
$config->setTarget(static function (string $input): void {
    try {
        $data = json_decode($input, true, 16, \JSON_THROW_ON_ERROR);
    } catch (JsonException) {
        return;
    }

    if (!is_array($data)) {
        return;
    }

    try {
        $rulebook = EntryRulebook::fromArray($data);
    } catch (InvalidLarpCheckin) {
        return;
    }

    $written = $rulebook->toArray();

    if (EntryRulebook::fromArray($written)->toArray() !== $written) {
        throw new LogicException('A rulebook written back does not read back to the same form.');
    }

    $language = new ExpressionLanguage();
    $participants = [];

    foreach (['player', 'npc', 'staff', null] as $role) {
        foreach (['Wolves', 'Ravens', null] as $faction) {
            foreach ([true, false] as $flag) {
                $participants[] = ['known' => null !== $role, 'participant' => 'p', 'role' => $role, 'faction' => $faction, 'adult' => $flag, 'waiver' => !$flag, 'rules_quiz' => $flag];
            }
        }
    }

    foreach ($written['checkpoints'] as $entry) {
        $rules = $rulebook->rulesOf(CheckpointId::of($entry['checkpoint']));
        $expression = (string) $rules?->expression();

        if (null !== CheckpointRules::lint($expression, $language)) {
            throw new LogicException('A rule of the rulebook does not parse for the bundle.');
        }

        foreach ($participants as $larp) {
            if (([] === $rules?->refusals($larp)) !== $language->evaluate($expression, ['attributes' => ['larp' => $larp]])) {
                throw new LogicException('The expression and the refusals disagree.');
            }
        }
    }
});
$config->setMaxLen(4_000);
