<?php

declare(strict_types=1);

/*
 * The import profiles of the small systems whose records are read from a web page, by the key of their extract. `build.php` builds the packages from them and the tests of tilttek/rpg-systems read the packages back with
 * them; they are kept here rather than in `ImportProfile` because no application imports these systems itself.
 */

use Tilttek\RpgSystems\Import\ImportProfile;
use Tilttek\RpgSystems\Import\TableMapping;
use Tilttek\RpgSystems\Licence;

$terms = static fn (string $table, string $category): TableMapping => new TableMapping($table, $category, 'key', description: 'description');

return [
    '24xx' => new ImportProfile(
        '24xx',
        '24XX',
        [Licence::CcBy40],
        '1.4',
        terms: [
            $terms('skills', 'skill'),
            $terms('specialties', 'specialty'),
            $terms('origins', 'origin'),
            $terms('armor', 'armor'),
            $terms('cybernetics', 'cybernetic'),
            $terms('tools', 'tool'),
            $terms('weapons', 'weapon'),
            $terms('ship-functions', 'ship-function'),
            $terms('surnames', 'surname'),
            $terms('nicknames', 'nickname'),
            $terms('demeanors', 'demeanor'),
            $terms('ship-names', 'ship-name'),
        ],
        dice: [
            'skill' => '1d6',
            'skill-hindered' => '1d4',
            'skill-d8' => '1d8',
            'skill-d10' => '1d10',
            'skill-d12' => '1d12',
            'skill-helped' => '2d6kh1',
            'skill-hindered-helped' => '{1d4, 1d6}kh1',
            'skill-d8-helped' => '{1d8, 1d6}kh1',
            'skill-d10-helped' => '{1d10, 1d6}kh1',
            'skill-d12-helped' => '{1d12, 1d6}kh1',
            'job-pay' => '1d6',
            'job-search' => '1d6',
        ],
        diceNames: [
            'skill' => 'Skill die',
            'skill-hindered' => 'Skill die, hindered',
            'skill-d8' => 'Skill die d8',
            'skill-d10' => 'Skill die d10',
            'skill-d12' => 'Skill die d12',
            'skill-helped' => 'Skill die, helped',
            'skill-hindered-helped' => 'Skill die, hindered and helped',
            'skill-d8-helped' => 'Skill die d8, helped',
            'skill-d10-helped' => 'Skill die d10, helped',
            'skill-d12-helped' => 'Skill die d12, helped',
            'job-pay' => 'Credits gained after a job',
            'job-search' => 'Finding a job',
        ],
        difficulties: [
            [
                'key' => 'outcome',
                'name' => 'Outcomes of a roll',
                'method' => 'highest-die',
                'bands' => [
                    ['key' => 'disaster', 'name' => 'Disaster', 'number' => 1],
                    ['key' => 'setback', 'name' => 'Setback', 'number' => 3],
                    ['key' => 'success', 'name' => 'Success', 'number' => 5],
                ],
            ],
            [
                'key' => 'job-search',
                'name' => 'Finding a job',
                'method' => 'highest-die',
                'bands' => [
                    ['key' => 'nothing', 'name' => 'Nothing', 'number' => 1],
                    ['key' => 'suspicious', 'name' => 'A job that seems off', 'number' => 3],
                    ['key' => 'choice', 'name' => 'A choice between two jobs', 'number' => 5],
                ],
            ],
            [
                'key' => 'credits',
                'name' => 'Credits',
                'method' => 'cost',
                'numbers' => ['starting' => 2, 'item' => 1, 'battle-armor' => 2, 'hardsuit' => 3, 'ship-upgrade' => 10, 'job-search-reroll' => 1],
            ],
        ],
    ),
    'boundless' => new ImportProfile(
        'boundless',
        'Boundless',
        [Licence::Orc],
        '1.4',
        new TableMapping('attributes', key: 'key', description: 'description'),
        [
            $terms('conditions', 'condition'),
            $terms('positions', 'position'),
            $terms('pools', 'pool'),
            $terms('physiques', 'physique'),
            $terms('ages', 'age'),
            $terms('looks', 'look'),
            $terms('speeches', 'speech'),
            $terms('physical-spells', 'physical-spell'),
            $terms('physical-effects', 'physical-effect'),
            $terms('ethereal-spells', 'ethereal-spell'),
            $terms('ethereal-effects', 'ethereal-effect'),
        ],
        [
            'pool-p2' => '2d6>=5',
            'pool-p4' => '4d6>=5',
            'pool-p6' => '6d6>=5',
            'pool-p8' => '8d6>=5',
            'fortune-very-likely' => '4d6>=5',
            'fortune-likely' => '3d6>=5',
            'fortune-even' => '2d6>=5',
            'fortune-unlikely' => '1d6>=5',
            'fortune-very-unlikely' => '1d6=6',
            'damage-weak' => '1d6',
            'damage-standard' => '1d6+1',
            'damage-dangerous' => '1d6+2',
            'damage-deadly' => '1d6+3',
            'damage-bad-position' => '1d6-1',
            'damage-good-position' => '1d6+3',
            'short-rest' => '1d6',
            'starting-coins' => '1d6*10',
        ],
        [
            'pool-p2' => 'Pool P2',
            'pool-p4' => 'Pool P4',
            'pool-p6' => 'Pool P6',
            'pool-p8' => 'Pool P8',
            'fortune-very-likely' => 'Fortune Roll, very likely',
            'fortune-likely' => 'Fortune Roll, likely',
            'fortune-even' => 'Fortune Roll, even odds',
            'fortune-unlikely' => 'Fortune Roll, unlikely',
            'fortune-very-unlikely' => 'Fortune Roll, very unlikely',
            'damage-weak' => 'Damage of a weak enemy',
            'damage-standard' => 'Damage of a standard enemy',
            'damage-dangerous' => 'Damage of a dangerous enemy',
            'damage-deadly' => 'Damage of a deadly enemy',
            'damage-bad-position' => 'Damage from a Bad Position',
            'damage-good-position' => 'Damage from a Good Position',
            'short-rest' => 'Hit Points recovered by a Short Rest',
            'starting-coins' => 'Starting coins',
        ],
        attributeMinimum: 0,
        attributeMaximum: 6,
        difficulties: [
            [
                'key' => 'position',
                'name' => 'Lowest face that is a Hit',
                'method' => 'hit-face',
                'bands' => [
                    ['key' => 'good', 'name' => 'Good', 'number' => 4],
                    ['key' => 'standard', 'name' => 'Standard', 'number' => 5],
                    ['key' => 'bad', 'name' => 'Bad', 'number' => 6],
                ],
            ],
            [
                'key' => 'check',
                'name' => 'Hits of a Check',
                'method' => 'hits',
                'bands' => [
                    ['key' => 'failure', 'name' => 'Failure', 'number' => 0],
                    ['key' => 'partial', 'name' => 'Partial success', 'number' => 1],
                    ['key' => 'success', 'name' => 'Success', 'number' => 2],
                ],
            ],
            [
                'key' => 'critical-save',
                'name' => 'Hits of a Critical Save',
                'method' => 'hits',
                'bands' => [
                    ['key' => 'taken-out', 'name' => 'Taken out', 'number' => 0],
                    ['key' => 'wounded', 'name' => 'Wounded', 'number' => 1],
                ],
                'numbers' => ['attribute-loss-max' => 2],
            ],
            [
                'key' => 'enemy',
                'name' => 'Hit Points of an enemy',
                'method' => 'hit-points',
                'bands' => [
                    ['key' => 'weak', 'name' => 'Weak', 'number' => 1],
                    ['key' => 'standard', 'name' => 'Standard', 'number' => 5],
                    ['key' => 'dangerous', 'name' => 'Dangerous', 'number' => 8],
                    ['key' => 'deadly', 'name' => 'Deadly', 'number' => 13],
                ],
                'numbers' => ['maximum' => ['weak' => 5, 'standard' => 8, 'dangerous' => 13]],
            ],
            [
                'key' => 'character',
                'name' => 'Numbers of a character',
                'method' => 'creation',
                'numbers' => [
                    'attribute-scores' => [4, 3, 2, 1],
                    'hit-points-base' => 4,
                    'slots' => 10,
                    'advancement' => ['hit-points' => 2, 'attribute' => 1],
                ],
            ],
        ],
    ),
    // The page of the second edition gives no number of its own.
    'breathless' => new ImportProfile(
        'breathless',
        'Breathless',
        [Licence::Orc],
        '2e',
        terms: [
            $terms('skills', 'skill'),
            $terms('positions', 'position'),
            $terms('weapons', 'weapon'),
            $terms('long-range-weapons', 'long-range-weapon'),
            $terms('occupations', 'occupation'),
            $terms('locations', 'location'),
        ],
        dice: [
            'rating-d4' => '1d4',
            'rating-d6' => '1d6',
            'rating-d8' => '1d8',
            'rating-d10' => '1d10',
            'rating-d12' => '1d12',
            'grit' => '1d12',
        ],
        diceNames: [
            'rating-d4' => 'Rating d4',
            'rating-d6' => 'Rating d6',
            'rating-d8' => 'Rating d8',
            'rating-d10' => 'Rating d10',
            'rating-d12' => 'Rating d12',
            'grit' => 'Grit',
        ],
        difficulties: [
            [
                'key' => 'check',
                'name' => 'Results of a Check',
                'method' => 'highest-die',
                'bands' => [
                    ['key' => 'failure', 'name' => 'Failure', 'number' => 1],
                    ['key' => 'reduced', 'name' => 'Reduced effect', 'number' => 3],
                    ['key' => 'success', 'name' => 'Success', 'number' => 5],
                ],
            ],
            [
                'key' => 'luck',
                'name' => 'Results of a test of luck',
                'method' => 'highest-die',
                'bands' => [
                    ['key' => 'trouble', 'name' => 'Trouble', 'number' => 1],
                    ['key' => 'twist', 'name' => 'Twist', 'number' => 3],
                    ['key' => 'fortune', 'name' => 'Fortune', 'number' => 5],
                ],
            ],
            [
                'key' => 'loot',
                'name' => 'Results of a Loot Check',
                'method' => 'highest-die',
                'bands' => [
                    ['key' => 'nothing', 'name' => 'Nothing, and a Consequence', 'number' => 1],
                    ['key' => 'lower', 'name' => 'A lesser Item', 'number' => 3],
                    ['key' => 'item', 'name' => 'An Item', 'number' => 5],
                ],
            ],
            [
                'key' => 'item',
                'name' => 'Results of the use of an Item',
                'method' => 'highest-die',
                'bands' => [
                    ['key' => 'steps-down', 'name' => 'Steps down', 'number' => 1],
                    ['key' => 'stressed', 'name' => 'Stressed', 'number' => 3],
                    ['key' => 'unchanged', 'name' => 'Unchanged', 'number' => 5],
                ],
            ],
            [
                'key' => 'ratings',
                'name' => 'Die ratings',
                'method' => 'die-ladder',
                'numbers' => [
                    'ladder' => [4, 6, 8, 10, 12],
                    'starting-skills' => [10, 8, 6, 4, 4, 4],
                    'starting-loot' => 12,
                    'starting-item' => 10,
                ],
            ],
            [
                'key' => 'harm',
                'name' => 'Harm',
                'method' => 'harm',
                'numbers' => [
                    'vulnerable' => 5,
                    'consequence' => ['minimum' => 1, 'maximum' => 3],
                    'safe-rest' => ['minimum' => 1, 'maximum' => 3],
                ],
            ],
        ],
    ),
];
