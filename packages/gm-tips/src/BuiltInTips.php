<?php

declare(strict_types=1);

namespace Tilttek\GmTips;

/**
 * The tips the library ships, in English and in French. Each is written in its own words; a tip that draws on a known
 * work cites it, with a link to where the work is published.
 */
final class BuiltInTips
{
    public static function english(): TipBook
    {
        return self::book('en');
    }

    public static function french(): TipBook
    {
        return self::book('fr');
    }

    /**
     * The French tips for a French locale (`fr`, `fr_CA`, `fr-BE`), the English ones for any other.
     */
    public static function forLocale(string $locale): TipBook
    {
        return 1 === preg_match('/\Afr(?:[_-]|\z)/i', $locale) ? self::french() : self::english();
    }

    /**
     * @param 'en'|'fr' $language
     */
    private static function book(string $language): TipBook
    {
        $tips = [];

        foreach (self::definitions() as $id => $definition) {
            [$title, $advice] = $definition[$language];
            $sources = array_map(static fn (array $source): Source => new Source(...$source), $definition['sources'] ?? []);
            $tips[] = new Tip($id, $title, $advice, $definition['tags'], $definition['moments'] ?? [], $sources);
        }

        return TipBook::of(...$tips);
    }

    /**
     * Both languages side by side, so that a change to one is seen beside the other.
     *
     * @return array<string, array{tags: list<string>, moments?: list<Moment>, sources?: list<array{string, string, string}>, en: array{string, string}, fr: array{string, string}}>
     */
    private static function definitions(): array
    {
        return [
            'ask-the-quiet-player' => [
                'tags' => [Tag::QUIET_PLAYER],
                'moments' => [Moment::Opening, Moment::Play],
                'en' => ['Turn to the quiet player', 'Name their character and ask a concrete question: what they notice, what they feel, what they do. Leave a few seconds of silence before moving on. If an open question freezes them, offer two choices.'],
                'fr' => ['Se tourner vers le joueur discret', "Nommez son personnage et posez une question concrète : ce qu'il remarque, ce qu'il ressent, ce qu'il fait. Laissez quelques secondes de silence avant de passer à autre chose. Si la question ouverte le fige, proposez deux choix."],
            ],
            'hook-for-the-quiet-player' => [
                'tags' => [Tag::QUIET_PLAYER],
                'moments' => [Moment::Preparation],
                'en' => ['Prepare a hook for the quiet player', "Tie a secret, a person or a place of the next session to the quiet player's character, so that the story comes to them instead of waiting for them to step forward."],
                'fr' => ['Préparer une accroche pour le joueur discret', "Liez un secret, une personne ou un lieu de la prochaine séance au personnage du joueur discret : l'histoire vient à lui au lieu d'attendre qu'il s'avance."],
            ],
            'pass-the-spotlight' => [
                'tags' => [Tag::DOMINANT_PLAYER],
                'moments' => [Moment::Play],
                'en' => ['Pass the spotlight on', 'Acknowledge what the player just did, then turn to another one by name: "Meanwhile, what is your character doing?" If it happens every session, talk with them at the break, as a request for help with the table rather than a reproach.'],
                'fr' => ['Passer la vedette', 'Saluez ce que le joueur vient de faire, puis tournez-vous vers un autre en le nommant : « Pendant ce temps, que fait ton personnage ? » Si cela revient à chaque séance, parlez-lui à la pause, pour lui demander son aide avec la table plutôt que pour lui faire un reproche.'],
            ],
            'end-the-decided-fight' => [
                'tags' => [Tag::DRAGGING_FIGHT],
                'moments' => [Moment::Play],
                'en' => ['End the fight once it is decided', 'When the outcome is no longer in doubt, let the last enemies flee, surrender or fall in one description. The hit points left do not matter once nobody at the table expects a surprise.'],
                'fr' => ['Finir le combat une fois joué', "Quand l'issue ne fait plus de doute, laissez les derniers ennemis fuir, se rendre ou tomber en une seule description. Les points de vie qui restent ne comptent plus quand personne à la table n'attend de surprise."],
            ],
            'change-the-stakes' => [
                'tags' => [Tag::DRAGGING_FIGHT, Tag::LOW_ENERGY],
                'moments' => [Moment::Play],
                'en' => ['Change what the fight is about', 'Add a goal in the middle of the fight: the bridge catches fire, a hostage runs, reinforcements are a round away. A new choice wakes the table up better than more of the same enemies.'],
                'fr' => ["Changer l'enjeu du combat", "Ajoutez un but au milieu du combat : le pont prend feu, un otage s'enfuit, des renforts arrivent au prochain tour. Un nouveau choix réveille la table mieux que d'autres ennemis pareils."],
            ],
            'prepare-situations' => [
                'tags' => [Tag::OFF_SCRIPT],
                'moments' => [Moment::Preparation, Moment::Play],
                'sources' => [["Don't Prep Plots (The Alexandrian)", 'Justin Alexander', 'https://thealexandrian.net/wordpress/4147/roleplaying-games/dont-prep-plots']],
                'en' => ['Prepare situations, not plots', 'Prepare who wants what, and what happens if nobody steps in, rather than a sequence of scenes. When the players leave the planned road, the people and the places still work wherever they go.'],
                'fr' => ['Préparer des situations, pas une intrigue', "Préparez qui veut quoi, et ce qui arrive si personne n'intervient, plutôt qu'une suite de scènes. Quand les joueurs quittent la route prévue, les personnes et les lieux fonctionnent encore où qu'ils aillent."],
            ],
            'yes-with-a-cost' => [
                'tags' => [Tag::OFF_SCRIPT],
                'moments' => [Moment::Play],
                'en' => ['Say yes, and add a cost', 'When the players try something you did not plan, let it work, then add a price: time lost, noise made, a debt owed. The story keeps their idea, and the world pushes back.'],
                'fr' => ['Dire oui, avec un prix', "Quand les joueurs tentent ce que vous n'aviez pas prévu, laissez-le réussir, puis ajoutez un prix : du temps perdu, du bruit, une dette. L'histoire garde leur idée, et le monde réagit."],
            ],
            'let-the-dice-answer' => [
                'tags' => [Tag::OFF_SCRIPT, Tag::SHORT_ON_PREP],
                'moments' => [Moment::Play],
                'sources' => [['Mythic Game Master Emulator', 'Tana Pigeon', 'https://wordmillgames.com/page/mythic-gme.html']],
                'en' => ['Let the dice answer', 'When the players ask something you did not prepare, decide which answer is likely, then roll: high for yes, low for no, in between for "yes, but". Note the answer, so that it stays true.'],
                'fr' => ['Laisser les dés répondre', "Quand les joueurs demandent ce que vous n'aviez pas préparé, décidez quelle réponse est probable, puis lancez : haut pour oui, bas pour non, entre les deux pour « oui, mais ». Notez la réponse, pour qu'elle reste vraie."],
            ],
            'three-clues' => [
                'tags' => [Tag::STALLED_INVESTIGATION],
                'moments' => [Moment::Preparation, Moment::Play],
                'sources' => [['The Three Clue Rule (The Alexandrian)', 'Justin Alexander', 'https://thealexandrian.net/wordpress/1118/roleplaying-games/three-clue-rule']],
                'en' => ['Plant three clues for each conclusion', 'For each conclusion the players must reach, prepare at least three clues, in different places. When they are stuck at the table, let a clue come to them: a witness steps forward, the culprit strikes again.'],
                'fr' => ['Trois indices par conclusion', 'Pour chaque conclusion que les joueurs doivent atteindre, préparez au moins trois indices, à des endroits différents. Quand ils sont bloqués à la table, faites venir un indice à eux : un témoin se présente, le coupable frappe encore.'],
            ],
            'take-a-break' => [
                'tags' => [Tag::LOW_ENERGY],
                'moments' => [Moment::Play],
                'en' => ['Call a short break', 'Ten minutes of break, water and something to eat help more than pushing on. If the energy does not come back, end early on a cliffhanger rather than drag the scene.'],
                'fr' => ['Prendre une courte pause', "Dix minutes de pause, de l'eau et quelque chose à manger aident plus que de continuer. Si l'énergie ne revient pas, finissez tôt sur un suspense plutôt que d'étirer la scène."],
            ],
            'rule-now-check-later' => [
                'tags' => [Tag::RULES_DISPUTE],
                'moments' => [Moment::Play],
                'en' => ['Rule now, check later', 'Make a ruling on the spot that seems fair to everyone, note it, and look the rule up after the session. Tell the table at the next session which ruling stays.'],
                'fr' => ['Trancher maintenant, vérifier après', "Tranchez sur le moment d'une façon qui semble juste à tous, notez-le, et cherchez la règle après la séance. Dites à la table, à la séance suivante, quelle décision reste."],
            ],
            'cut-to-the-scene-that-matters' => [
                'tags' => [Tag::RUNNING_LATE],
                'moments' => [Moment::Play, Moment::Closing],
                'en' => ['Cut to the scene that matters', 'Sum up the travel and the shopping in a sentence, and frame the scene that matters most tonight. Better to end on a strong scene than to stop in the middle of a corridor.'],
                'fr' => ['Aller à la scène qui compte', "Résumez le voyage et les achats en une phrase, et ouvrez la scène qui compte le plus ce soir. Mieux vaut finir sur une scène forte que s'arrêter au milieu d'un couloir."],
            ],
            'one-rule-at-a-time' => [
                'tags' => [Tag::NEW_PLAYER],
                'moments' => [Moment::Opening, Moment::Play],
                'en' => ['Teach one rule at a time', 'Explain only the rule the new player needs right now, when they need it. Give them the first clear choice of the scene, and seat them beside a player who will help.'],
                'fr' => ['Une règle à la fois', "N'expliquez que la règle dont le nouveau joueur a besoin maintenant, au moment où il en a besoin. Donnez-lui le premier choix clair de la scène, et assoyez-le à côté d'un joueur qui l'aidera."],
            ],
            'pause-and-check-in' => [
                'tags' => [Tag::DISCOMFORT],
                'sources' => [
                    ['X-Card', 'John Stavropoulos', 'https://docs.google.com/document/d/1SB0jsx34bWHZWbnNIVVuMjhDkrdFGo1_hSC2BWPlI3A/edit'],
                    ['TTRPG Safety Toolkit', 'Kienna Shaw and Lauren Bryant-Monk', 'https://ttrpgsafetytoolkit.com/'],
                ],
                'en' => ['Pause and check in', 'When a player seems uncomfortable, pause the game. Use the safety tools the table agreed on, check in privately, and change the content without asking anyone to justify themselves.'],
                'fr' => ['Faire une pause et prendre des nouvelles', "Quand un joueur semble mal à l'aise, mettez le jeu en pause. Servez-vous des outils de sécurité dont la table a convenu, prenez de ses nouvelles en privé, et changez le contenu sans demander à quiconque de se justifier."],
            ],
            'plan-for-absences' => [
                'tags' => [Tag::MISSING_PLAYER],
                'moments' => [Moment::Preparation, Moment::Opening],
                'en' => ['Decide how an absent character is played', "Agree with the table, before it happens, on what becomes of an absent player's character: in the background, played by the group, or away for a reason of the story. Say it at the opening of the session."],
                'fr' => ["Décider du sort d'un personnage absent", "Convenez avec la table, avant que cela arrive, de ce que devient le personnage d'un joueur absent : en retrait, joué par le groupe, ou parti pour une raison de l'histoire. Dites-le à l'ouverture de la séance."],
            ],
            'prepare-less-but-right' => [
                'tags' => [Tag::SHORT_ON_PREP],
                'moments' => [Moment::Preparation],
                'sources' => [['Return of the Lazy Dungeon Master', 'Michael E. Shea', 'https://slyflourish.com/returnofthelazydm/']],
                'en' => ['Prepare less, but the right things', 'With little time, prepare a strong start, a few secrets the players can discover, and the places and people they are likely to meet. The rest grows at the table.'],
                'fr' => ["Préparer moins, mais l'essentiel", "Avec peu de temps, préparez un début fort, quelques secrets que les joueurs peuvent découvrir, et les lieux et les personnes qu'ils rencontreront sans doute. Le reste pousse à la table."],
            ],
            'ask-for-highlights' => [
                'tags' => [Tag::WRAP_UP],
                'moments' => [Moment::Closing, Moment::Afterwards],
                'en' => ['Ask for the highlights', 'Before everyone leaves, ask each player for a moment they liked and for what they look forward to. Note the answers: they are the best preparation notes for the next session.'],
                'fr' => ['Demander les moments forts', "Avant que tout le monde parte, demandez à chaque joueur un moment qu'il a aimé et ce qu'il a hâte de voir. Notez les réponses : ce sont les meilleures notes de préparation pour la séance suivante."],
            ],
        ];
    }
}
